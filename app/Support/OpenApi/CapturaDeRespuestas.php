<?php

namespace App\Support\OpenApi;

use App\Support\ApiSpec;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Chat\CreateResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Ejecuta cada endpoint de la API EN PROCESO contra la base local y guarda la respuesta real de cada uno.
 *
 * Por qué así: un ejemplo escrito a mano de «cómo es la respuesta» envejece en cuanto un controlador cambia un campo.
 * Aquí el ejemplo ES la respuesta del código actual, así que si cambia, se vuelve a capturar y listo.
 *
 * Seguridad (la base debe ser local y desechable):
 *  - cada llamada va dentro de una transacción que SE REVIERTE: no deja filas, tokens ni notificaciones;
 *  - el comando que la usa se niega a correr contra un host que no sea local;
 *  - correo y difusión en `log`, caché en memoria, cola simulada y OpenAI simulado (no se gasta ni una llamada real);
 *  - de una respuesta 5xx NO se guarda el cuerpo: con `APP_DEBUG` incluiría rutas de archivos y trazas.
 *
 * Por endpoint se intenta capturar: la respuesta correcta, un 401 (sin token), un 403 (rol que no debe entrar),
 * un 404 (identificador inexistente) y un 422 (cuerpo vacío). Lo que el servidor no devuelve, no se inventa.
 *
 * Los endpoints que dependen de estado (examen en borrador, intento abierto, sesión del tutor…) tienen un «escenario»:
 * las filas de partida se crean DENTRO de la misma transacción, así que tampoco dejan rastro.
 */
final class CapturaDeRespuestas
{
    private const NIL = '00000000-0000-4000-8000-000000000000';

    /** @var array<string,string> rol → token */
    private array $tokens = [];

    /** @var array<string,array<string,mixed>> rol → datos del usuario */
    private array $actores = [];

    /** @var array<string,mixed> identificadores de la base para rellenar `{param}` y los cuerpos de ejemplo */
    private array $ids = [];

    /** @var array<int,string> */
    public array $avisos = [];

    private ?string $ultimoError = null;

    /**
     * @param  callable(string):void|null  $progreso
     * @return array<string,array<string,array<string,mixed>>>  «METODO uri» → código → captura
     */
    public function ejecutar(?callable $progreso = null): array
    {
        $this->prepararEntorno();
        $this->prepararActores();
        $this->descubrirIds();

        $resultado = [];

        foreach ($this->rutas() as $ruta) {
            $uri = $ruta->uri();
            $metodo = strtoupper(ApiSpec::pickMethod(implode('|', $ruta->methods())));
            $clave = "{$metodo} {$uri}";
            $roles = $this->rolesDe($ruta);
            $esc = $this->escenario($clave) ?? [];
            $actor = $esc['actor'] ?? $this->actorPara($roles);
            $cuerpo = $this->cuerpoPara($metodo, $uri);
            $publica = in_array($uri, ApiSpec::publicUris(), true);
            $token = $publica ? null : ($this->tokens[$actor] ?? null);

            $progreso && $progreso($clave);

            // 1) respuesta correcta
            $this->ultimoError = null;
            $c = $this->llamar($metodo, $uri, $actor, $cuerpo, $token, $esc);
            $c && $resultado[$clave][(string) $c['status']] = $c + ['actor' => $publica ? 'sin sesión' : $actor];
            $this->ultimoError && $this->avisos[] = "{$clave}: {$this->ultimoError}";

            // 2) 401 — sin token
            if (! $publica) {
                $c = $this->llamar($metodo, $uri, $actor, $cuerpo, null);
                $c && $resultado[$clave][(string) $c['status']] ??= $c + ['actor' => 'sin sesión'];
            }

            // 3) 403 — un rol que la ruta no admite
            if ($roles !== [] && ($otro = $this->rolNoAdmitido($roles))) {
                $c = $this->llamar($metodo, $uri, $otro, $cuerpo, $this->tokens[$otro]);
                $c && $resultado[$clave][(string) $c['status']] ??= $c + ['actor' => $otro];
            }

            // 4) 404 — identificadores que no existen
            if (str_contains($uri, '{')) {
                $c = $this->llamar($metodo, $uri, $actor, $cuerpo, $token, ['nil' => true]);
                $c && $resultado[$clave][(string) $c['status']] ??= $c + ['actor' => $actor];
            }

            // 5) 422 — cuerpo vacío
            if (in_array($metodo, ['POST', 'PUT', 'PATCH'], true)) {
                $c = $this->llamar($metodo, $uri, $actor, [], $token);
                $c && $resultado[$clave][(string) $c['status']] ??= $c + ['actor' => $actor];
            }
        }

        ksort($resultado);

        return $resultado;
    }

    // ───────────────────────────── entorno ─────────────────────────────

    private function prepararEntorno(): void
    {
        config([
            'cache.default'        => 'array',
            'mail.default'         => 'log',
            'broadcasting.default' => 'log',
        ]);

        // La cola no se ejecuta: en producción la procesa un worker con su propio contexto de tenant, y aquí un trabajo
        // síncrono no lo tiene. Lo que se documenta es la respuesta de la API, no lo que haga el worker después.
        Queue::fake();
        Cache::clear();
    }

    private function prepararActores(): void
    {
        $this->actores = [
            'admin'      => $this->usuario('user_type', 'admin'),
            'teacher'    => $this->usuario('email', 'rodrigo.pineda@nuevaesperanza.ed.cr') ?: $this->usuario('user_type', 'teacher'),
            'student'    => $this->usuario('email', 'ariana.solis@nuevaesperanza.ed.cr') ?: $this->usuario('user_type', 'student'),
            'superadmin' => $this->usuario('user_type', 'superadmin'),
        ];

        foreach ($this->actores as $rol => $u) {
            if (! $u) {
                $this->avisos[] = "No hay un usuario «{$rol}» en la base: sus endpoints quedan sin capturar.";
                continue;
            }
            $modelo = \App\Models\Admin\User::withoutGlobalScopes()->find($u['id']);
            $this->tokens[$rol] = $modelo->createToken('openapi-captura')->plainTextToken;
        }
    }

    /** @return array<string,mixed>|null */
    private function usuario(string $columna, string $valor): ?array
    {
        $fila = DB::table('users')->where($columna, $valor)->orderBy('created_at')->first();

        return $fila ? (array) $fila : null;
    }

    private function descubrirIds(): void
    {
        $admin = $this->actores['admin'];
        $docente = $this->actores['teacher'];
        $alumno = $this->actores['student'];
        $centro = $admin['institution_id'] ?? null;

        $uno = fn (string $sql, array $b = []) => DB::selectOne($sql, $b)?->id ?? null;

        $examen = $uno('select e.id from exams e join exam_attempts a on a.exam_id = e.id where e.institution_id = ? and e.created_by_teacher_id = ? and a.submitted_at is not null group by e.id order by count(*) desc limit 1', [$centro, $docente['id'] ?? null])
            ?? $uno('select e.id from exams e join exam_attempts a on a.exam_id = e.id where e.institution_id = ? group by e.id order by count(*) desc limit 1', [$centro])
            ?? $uno('select id from exams where institution_id = ? limit 1', [$centro]);

        $this->ids = [
            'institution_id'    => $centro,
            'exam_id'           => $examen,
            'exam'              => $examen,
            'question'          => $uno('select id from questions where exam_id = ? order by order_index limit 1', [$examen]),
            'group'             => $uno('select id from groups where institution_id = ? order by name limit 1', [$centro]),
            'group_2'           => $uno('select id from groups where institution_id = ? order by name desc limit 1', [$centro]),
            'subject'           => $uno('select id from subjects where institution_id = ? order by name limit 1', [$centro]),
            'subject_2'         => $uno('select id from subjects where institution_id = ? order by name desc limit 1', [$centro]),
            'study_resource'    => $uno('select id from study_resources where institution_id = ? limit 1', [$centro]),
            'calendar_event'    => $uno('select id from calendar_events where institution_id = ? limit 1', [$centro]),
            'teacherAssignment' => $uno('select id from teacher_assignments where institution_id = ? limit 1', [$centro]),
            'studentAnswer'     => $uno('select sa.id from student_answers sa where sa.institution_id = ? limit 1', [$centro]),
            'student_user_id'   => $alumno['id'] ?? null,
            'student_2'         => $uno("select u.id from users u where u.institution_id = ? and u.user_type = 'student' and u.id <> ? order by u.created_at desc limit 1", [$centro, $alumno['id'] ?? null]),
            'teacherUserId'     => $docente['id'] ?? null,
            'teacher_sin_aulas' => $uno("select u.id from users u where u.institution_id = ? and u.user_type = 'teacher' and not exists (select 1 from teacher_assignments t where t.teacher_user_id = u.id) limit 1", [$centro]),
            'user'              => $uno("select id from users where institution_id = ? and user_type = 'teacher' and id <> ? order by created_at limit 1", [$centro, $docente['id'] ?? null]) ?? ($docente['id'] ?? null),
            'institution'       => $centro,
            'institutionAdmin'  => $admin['id'] ?? null,
            'import_id'         => self::NIL,
        ];
    }

    // ───────────────────────────── rutas, roles, cuerpos ─────────────────────────────

    /** @return array<int,RouteInstance> */
    private function rutas(): array
    {
        $rutas = array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RouteInstance $r) => str_starts_with($r->uri(), 'api/') && ! in_array($r->uri(), ApiSpec::skippedUris(), true)
        );
        usort($rutas, fn ($a, $b) => strcmp($a->uri(), $b->uri()));

        return array_values($rutas);
    }

    /** @return array<int,string> */
    private function rolesDe(RouteInstance $ruta): array
    {
        foreach ($ruta->gatherMiddleware() as $m) {
            if (is_string($m) && preg_match('/(?:^role|RequireRole):(.+)$/', $m, $c)) {
                return array_map('trim', explode(',', $c[1]));
            }
        }

        return [];
    }

    /** @param array<int,string> $roles */
    private function actorPara(array $roles): string
    {
        foreach (['admin', 'teacher', 'student', 'superadmin'] as $preferido) {
            if ($roles === [] ? $preferido === 'admin' : in_array($preferido, $roles, true)) {
                return $preferido;
            }
        }

        return $roles[0] ?? 'admin';
    }

    /** @param array<int,string> $roles */
    private function rolNoAdmitido(array $roles): ?string
    {
        foreach (['student', 'teacher', 'admin', 'superadmin'] as $r) {
            if (! in_array($r, $roles, true) && isset($this->tokens[$r])) {
                return $r;
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    private function cuerpoPara(string $metodo, string $uri): ?array
    {
        if (! in_array($metodo, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return null;
        }

        $ejemplo = ApiSpec::exampleBodies()["{$metodo} {$uri}"] ?? [];
        unset($ejemplo['_comment']);

        return $this->resolverCuerpo($ejemplo);
    }

    /** @param array<string,mixed> $cuerpo */
    private function resolverCuerpo(array $cuerpo): array
    {
        $alias = [
            'admin_email'      => $this->actores['admin']['email'] ?? '',
            'admin_password'   => 'Taller2026',
            'teacher_email'    => $this->actores['teacher']['email'] ?? '',
            'teacher_password' => 'Taller2026',
            'student_email'    => $this->actores['student']['email'] ?? '',
            'student_password' => 'Taller2026',
        ];

        foreach ($cuerpo as $k => $v) {
            if (is_array($v)) {
                $cuerpo[$k] = $this->resolverCuerpo($v);
            } elseif (is_string($v)) {
                $cuerpo[$k] = preg_replace_callback('/\{\{(\w+)\}\}/', function ($m) use ($alias) {
                    return $alias[$m[1]] ?? ($this->ids[$m[1]] ?? ($this->ids[preg_replace('/_id$/', '', $m[1])] ?? $m[0]));
                }, $v);
            }
        }

        return $cuerpo;
    }

    /**
     * @param  array<string,mixed>  $extra  identificadores creados por el escenario (mandan sobre los de la base)
     */
    private function rellenar(string $uri, string $actor, array $extra = [], bool $nil = false): string
    {
        if ($nil) {
            return (string) preg_replace('/\{\w+\??\}/', self::NIL, $uri);
        }

        $ids = $extra + $this->ids;
        $ids['attempt'] ??= DB::selectOne(
            $actor === 'student'
                ? 'select id from exam_attempts where exam_id = ? and student_user_id = ? order by submitted_at desc nulls last limit 1'
                : 'select id from exam_attempts where exam_id = ? order by submitted_at desc nulls last limit 1',
            $actor === 'student' ? [$ids['exam'], $this->actores['student']['id'] ?? null] : [$ids['exam']]
        )?->id;

        $ids['aiRecommendation'] ??= DB::selectOne('select id from ai_recommendations limit 1')?->id;
        $ids['sessionId'] ??= DB::selectOne('select id from ai_chat_sessions limit 1')?->id;
        $ids['id'] ??= DB::selectOne('select id from notifications where notifiable_id = ? limit 1', [$this->actores['student']['id'] ?? null])?->id;

        return (string) preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $ids[$m[1]] ?? self::NIL, $uri);
    }

    // ───────────────────────────── ejecución ─────────────────────────────

    /**
     * @param  array<string,mixed>|null  $cuerpo
     * @param  array<string,mixed>  $esc  escenario: preparar, cuerpo, consulta, archivos, ia, nil
     * @return array<string,mixed>|null
     */
    private function llamar(string $metodo, string $plantilla, string $actor, ?array $cuerpo, ?string $token, array $esc = []): ?array
    {
        Cache::clear();
        Auth::forgetGuards();
        app()->forgetInstance('tenant_id');

        DB::beginTransaction();
        try {
            $extra = isset($esc['preparar']) ? (array) ($esc['preparar'])() : [];
            $uri = $this->rellenar($plantilla, $actor, $extra, (bool) ($esc['nil'] ?? false));

            if (isset($esc['cuerpo'])) {
                $cuerpo = is_callable($esc['cuerpo']) ? ($esc['cuerpo'])($extra + $this->ids) : $esc['cuerpo'];
            }

            $previa = [];
            foreach ($esc['config'] ?? [] as $clave => $valor) {
                $previa[$clave] = config($clave);
                config([$clave => $valor]);
            }

            // Los canales se registran al arrancar en el difusor que había entonces (`log`); al cambiar a Reverb hay que
            // volver a registrarlos en él, o toda suscripción se rechaza por «canal desconocido».
            if (! empty($esc['canales'])) {
                require base_path('routes/channels.php');
            }

            if (! empty($esc['ia'])) {
                $this->simularOpenAi((string) $esc['ia']);
            }

            $server = ['HTTP_ACCEPT' => 'application/json'];
            $json = null;

            if ($token) {
                $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
            }

            $archivos = [];
            foreach ($esc['archivos'] ?? [] as $campo => $contenido) {
                $ruta = tempnam(sys_get_temp_dir(), 'oa');
                file_put_contents($ruta, $contenido['contenido']);
                $archivos[$campo] = new UploadedFile($ruta, $contenido['nombre'], $contenido['mime'], null, true);
            }

            if ($archivos === [] && $cuerpo !== null && $metodo !== 'GET') {
                $json = json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
                $server['CONTENT_TYPE'] = 'application/json';
            }

            $parametros = $archivos !== [] ? ($cuerpo ?? []) : ($esc['consulta'] ?? []);
            $peticion = Request::create('/' . ltrim($uri, '/'), $metodo, $parametros, [], $archivos, $server, $json);

            /** @var Response $respuesta */
            $respuesta = app(HttpKernel::class)->handle($peticion);
        } catch (Throwable $e) {
            $this->ultimoError = get_class($e) . ': ' . mb_substr($e->getMessage(), 0, 200);

            return null;
        } finally {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            foreach ($previa ?? [] as $clave => $valor) {
                config([$clave => $valor]);
            }
            Auth::forgetGuards();
            app()->forgetInstance('tenant_id');
        }

        $captura = $this->aCaptura($respuesta);

        // De la llamada correcta se guarda también lo que se envió: es el ejemplo de petición que se sabe que funciona.
        if ($captura['status'] >= 200 && $captura['status'] < 300) {
            if ($json !== null) {
                $captura['peticion'] = self::reducir(json_decode($json, true));
            } elseif (($esc['consulta'] ?? []) !== []) {
                $captura['consulta'] = $esc['consulta'];
            }
        }

        return $captura;
    }

    /** OpenAI simulado: una respuesta de chat con el texto indicado, repetida las veces que haga falta. */
    private function simularOpenAi(string $texto): void
    {
        $respuesta = fn () => CreateResponse::fake(['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $texto], 'finish_reason' => 'stop']]]);

        OpenAI::fake(array_map($respuesta, range(1, 8)));
    }

    /** @return array<string,mixed> */
    private function aCaptura(Response $r): array
    {
        $tipo = (string) $r->headers->get('Content-Type', '');
        $contenido = (string) $r->getContent();

        $captura = ['status' => $r->getStatusCode(), 'content_type' => strtok($tipo, ';') ?: ''];

        // Un 5xx con APP_DEBUG trae rutas de archivos y trazas: no se guarda (y no sirve de ejemplo).
        if ($r->getStatusCode() >= 500) {
            return $captura;
        }

        if (str_contains($tipo, 'json')) {
            $captura['body'] = self::reducir(json_decode($contenido, true));
        } elseif (str_starts_with($tipo, 'text/') && $contenido !== '') {
            $captura['text'] = mb_substr($contenido, 0, 400);
        }

        return $captura;
    }

    /**
     * Deja el ejemplo legible: listas de 2 elementos como máximo, textos largos recortados y ningún token real.
     */
    public static function reducir(mixed $v, ?string $clave = null): mixed
    {
        if (is_array($v)) {
            if (array_is_list($v)) {
                return array_map(fn ($x) => self::reducir($x), array_slice($v, 0, 2));
            }

            $salida = [];
            foreach ($v as $k => $x) {
                $salida[$k] = self::reducir($x, (string) $k);
            }

            return $salida;
        }

        if (is_string($v)) {
            if ($clave !== null && in_array($clave, ['token', 'plain_text_token', 'access_token'], true)) {
                return '<token>';
            }

            // La firma del canal privado depende del secreto de Reverb: se muestra su forma, no un valor.
            if ($clave === 'auth' && preg_match('/^[^:]+:[0-9a-f]{64}$/', $v)) {
                return '<app_key>:<firma>';
            }

            return mb_strlen($v) > 240 ? mb_substr($v, 0, 240) . '…' : $v;
        }

        return $v;
    }

    // ───────────────────────────── escenarios ─────────────────────────────

    /**
     * Datos de partida para los endpoints que dependen de estado. `preparar` corre DENTRO de la transacción de la llamada
     * (se revierte con ella) y devuelve los identificadores nuevos.
     *
     * @return array<string,mixed>|null
     */
    private function escenario(string $clave): ?array
    {
        $i = $this->ids;
        $alumno = $this->actores['student']['id'] ?? null;
        $docente = $this->actores['teacher']['id'] ?? null;

        $borrador = fn () => ['exam' => $this->clonarExamen($i['exam'], ['status' => 'draft', 'available_from' => now()->addDay(), 'available_until' => now()->addDays(30)])];
        $intento = fn (bool $pausado = false) => fn () => ['attempt' => $this->abrirIntento($i['exam'], $alumno, $pausado)];

        return match ($clave) {
            // Examen en borrador: se puede editar, publicar y borrar. El real tiene intentos y ya está activo.
            'PUT api/exams/{exam}', 'PATCH api/exams/{exam}', 'DELETE api/exams/{exam}' => ['preparar' => $borrador],
            'PATCH api/exams/{exam}/status' => ['preparar' => $borrador, 'cuerpo' => ['status' => 'published']],
            'DELETE api/questions/{question}' => ['preparar' => function () use ($i) {
                $nuevo = $this->clonarExamen($i['exam'], ['status' => 'draft']);

                return ['exam' => $nuevo, 'question' => DB::selectOne('select id from questions where exam_id = ? limit 1', [$nuevo])->id];
            }],

            // Intento abierto del alumno.
            'POST api/exams/{exam}/attempts/{attempt}/submit' => ['preparar' => $intento(), 'cuerpo' => fn ($x) => ['answers' => [['question_id' => $x['question'], 'selected_option_ids' => [(int) DB::selectOne('select id from question_options where question_id = ? limit 1', [$x['question']])->id]]]]],
            'PATCH api/exams/{exam}/attempts/{attempt}/pause' => ['preparar' => $intento()],
            'PATCH api/exams/{exam}/attempts/{attempt}/resume' => ['preparar' => $intento(true)],
            'PUT api/exams/{exam}/attempts/{attempt}/draft' => ['preparar' => $intento(), 'cuerpo' => fn ($x) => ['answers' => [['question_id' => $x['question'], 'selected_option_ids' => [(int) DB::selectOne('select id from question_options where question_id = ? limit 1', [$x['question']])->id]]]]],

            // Revisión manual de una respuesta corta.
            'PATCH api/student-answers/{studentAnswer}/review' => ['preparar' => fn () => ['studentAnswer' => $this->respuestaCortaPorRevisar($i['exam'])], 'cuerpo' => ['is_correct' => true, 'explanation' => 'Cumple lo que pedía la pregunta.']],

            // IA, con OpenAI simulado.
            'GET api/ai-recommendations/{aiRecommendation}' => ['actor' => 'admin', 'preparar' => fn () => ['aiRecommendation' => $this->recomendacion($i['exam'], $alumno)]],
            'GET api/ai/tutor/sessions/{sessionId}', 'PATCH api/ai/tutor/sessions/{sessionId}/end' => ['actor' => 'student', 'preparar' => fn () => ['sessionId' => $this->sesionDelTutor($i['exam'], $alumno)]],
            'POST api/ai/generate' => ['ia' => 'Repasa las fracciones equivalentes con ejemplos del día a día.', 'cuerpo' => ['student_user_id' => $alumno, 'subject_id' => $i['subject'], 'type' => 'action', 'prompt' => 'Genera una recomendación breve de estudio.']],
            'POST api/ai/plan' => ['ia' => 'Plan de refuerzo: 1) repasar fracciones; 2) practicar decimales.', 'cuerpo' => ['student_user_id' => $alumno, 'exam_id' => $i['exam']]],
            'POST api/ai/teacher/chat' => ['ia' => 'La pregunta más fallada fue la de decimales; conviene reforzarla con material concreto.', 'cuerpo' => ['message' => '¿Qué debería reforzar con mi clase?']],

            // Canal privado del alumno (Reverb con claves de prueba, solo durante esta llamada).
            'POST api/broadcasting/auth' => ['actor' => 'student', 'canales' => true, 'config' => [
                'broadcasting.default' => 'reverb',
                'broadcasting.connections.reverb.key' => 'clave-de-prueba',
                'broadcasting.connections.reverb.secret' => 'secreto-de-prueba',
                'broadcasting.connections.reverb.app_id' => 'neoeducore',
            ], 'cuerpo' => ['socket_id' => '1234.5678', 'channel_name' => 'private-alumno.' . $alumno]],

            // Notificaciones y cargas masivas.
            'PATCH api/notifications/{id}/read' => ['actor' => 'student', 'preparar' => fn () => ['id' => $this->notificacion($alumno, 'exam_available', ['exam_id' => $i['exam'], 'title' => 'Nuevo examen disponible'])]],
            'GET api/students/bulk-upload/{import_id}' => ['preparar' => fn () => ['import_id' => $this->notificacion($this->actores['admin']['id'], \App\Notifications\CargaMasivaEstudiantes::TIPO, ['estado' => 'terminada', 'creados' => 2, 'errores' => []])]],
            'GET api/users/bulk-upload/template' => ['consulta' => ['role' => 'teacher']],
            'POST api/users/bulk-upload' => ['cuerpo' => ['role' => 'teacher'], 'archivos' => ['file' => ['nombre' => 'docentes.csv', 'mime' => 'text/csv', 'contenido' => "full_name;email\nDocente Nuevo;docente.nuevo@nuevaesperanza.ed.cr\n"]]],
            'POST api/students/bulk-upload' => ['archivos' => ['file' => ['nombre' => 'estudiantes.csv', 'mime' => 'text/csv', 'contenido' => "nombre;correo;aula\nEstudiante Nuevo;estudiante.nuevo@nuevaesperanza.ed.cr;4-A\n"]]],

            // Contraseñas.
            'POST api/password/change' => ['cuerpo' => ['current_password' => 'Taller2026', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123']],
            'POST api/password/verify' => ['preparar' => fn () => $this->tokenDeRecuperacion(), 'cuerpo' => ['email' => $this->actores['admin']['email'], 'token' => 'token-de-prueba']],
            'POST api/password/reset' => ['preparar' => fn () => $this->tokenDeRecuperacion(), 'cuerpo' => ['email' => $this->actores['admin']['email'], 'token' => 'token-de-prueba', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123']],
            'POST api/register' => ['cuerpo' => ['full_name' => 'Estudiante Nuevo', 'email' => 'nuevo.estudiante@nuevaesperanza.ed.cr', 'user_type' => 'student', 'group_id' => $i['group'], 'birth_date' => '2016-05-14', 'parent_name' => 'Madre de Estudiante', 'parent_email' => 'madre@example.com']],

            // Grupos, matrícula y operaciones masivas.
            'POST api/groups' => ['cuerpo' => ['name' => '4-C 2026', 'grade' => 4, 'section' => 'C', 'year' => 2026]],
            'POST api/groups/{group}/students' => ['cuerpo' => ['student_user_ids' => [$i['student_2']]], 'preparar' => fn () => ['group' => $i['group_2']]],
            'DELETE api/groups/{group}/students' => ['cuerpo' => ['student_user_ids' => [$alumno]], 'preparar' => fn () => ['group' => $i['group']]],
            'POST api/bulk/reassign-group' => ['cuerpo' => ['student_user_ids' => [$i['student_2']], 'to_group_id' => $i['group']]],
            'POST api/bulk/reassign-subjects' => ['cuerpo' => ['student_user_ids' => [$alumno], 'subject_ids' => [$i['subject_2']], 'mode' => 'add']],
            'POST api/bulk/reset-progress' => ['cuerpo' => ['student_user_ids' => [$alumno]]],
            'POST api/students/{student_user_id}/subjects' => ['preparar' => function () use ($i) {
                $nueva = (string) Str::uuid();
                $this->clonarFila('subjects', (array) DB::table('subjects')->where('id', $i['subject'])->first(), ['id' => $nueva, 'name' => 'Música']);

                return ['subject_nueva' => $nueva];
            }, 'cuerpo' => fn ($x) => ['subject_id' => $x['subject_nueva']]],

            // Asignaciones docentes.
            'POST api/teacher-assignments' => ['cuerpo' => ['teacher_user_id' => $i['teacher_sin_aulas'] ?? $docente, 'group_ids' => [$i['group']], 'subject_ids' => [$i['subject']]]],
            'DELETE api/teacher-assignments/{teacherAssignment}' => ['preparar' => fn () => ['teacherAssignment' => $this->asignacionLibre($i)]],
            'DELETE api/teacher-assignments/bulk' => ['preparar' => function () use ($i) {
                $this->asignacionLibre($i);

                return [];
            }, 'cuerpo' => ['teacher_user_id' => $i['teacher_sin_aulas'] ?? $docente]],

            // Instituciones (superadmin).
            'POST api/institutions' => ['cuerpo' => ['code' => 'ESC-EJEMPLO', 'name' => 'Escuela de Ejemplo', 'address' => 'Heredia, Costa Rica', 'phone' => '2260-0000', 'email' => 'info@escuela-ejemplo.ed.cr']],
            'POST api/institutions/{institution}/admins' => ['cuerpo' => ['full_name' => 'Director de Ejemplo', 'email' => 'director@escuela-ejemplo.ed.cr']],
            'PATCH api/institution-admins/{institutionAdmin}/status' => ['cuerpo' => ['status' => 'inactive']],
            'DELETE api/institution-admins/{institutionAdmin}' => ['preparar' => function () use ($i) {
                $this->clonarFila('users', (array) DB::table('users')->where('id', $i['institutionAdmin'])->first(), ['id' => (string) Str::uuid(), 'email' => 'otro.admin@nuevaesperanza.ed.cr']);

                return [];
            }],

            default => null,
        };
    }

    // ───────────────────────────── filas de partida (dentro de la transacción) ─────────────────────────────

    /** @param array<string,mixed> $cambios */
    private function clonarFila(string $tabla, array $fila, array $cambios = []): array
    {
        unset($fila["topic_normalized"]); // columna generada por PostgreSQL
        $fila = $cambios + $fila;
        DB::table($tabla)->insert($fila);

        return $fila;
    }

    /** Copia un examen con sus preguntas, opciones y aulas destino. */
    private function clonarExamen(string $examenId, array $cambios): string
    {
        $nuevo = (string) Str::uuid();
        $fila = (array) DB::table('exams')->where('id', $examenId)->first();
        $this->clonarFila('exams', $fila, ['id' => $nuevo, 'title' => 'Examen de ejemplo (borrador)'] + $cambios);

        foreach (DB::table('exam_targets')->where('exam_id', $examenId)->get() as $t) {
            $t = (array) $t;
            $this->clonarFila('exam_targets', $t, ['id' => (string) Str::uuid(), 'exam_id' => $nuevo]);
        }

        foreach (DB::table('questions')->where('exam_id', $examenId)->get() as $q) {
            $q = (array) $q;
            $qid = (string) Str::uuid();
            $this->clonarFila('questions', $q, ['id' => $qid, 'exam_id' => $nuevo]);

            foreach (DB::table('question_options')->where('question_id', $q['id'])->get() as $o) {
                $o = (array) $o;
                unset($o['id']);
                $this->clonarFila('question_options', $o, ['question_id' => $qid]);
            }
        }

        return $nuevo;
    }

    private function abrirIntento(string $examenId, ?string $alumnoId, bool $pausado): string
    {
        DB::table('exams')->where('id', $examenId)->update(['status' => 'active', 'max_attempts' => 20, 'available_from' => now()->subDay(), 'available_until' => now()->addMonth()]);
        $base = (array) DB::table('exam_attempts')->where('exam_id', $examenId)->where('student_user_id', $alumnoId)->orderBy('attempt_number')->first();
        $id = (string) Str::uuid();

        $this->clonarFila('exam_attempts', $base, [
            'id'                => $id,
            'attempt_number'    => (int) DB::table('exam_attempts')->where('exam_id', $examenId)->where('student_user_id', $alumnoId)->max('attempt_number') + 1,
            'started_at'        => now()->subMinutes(5),
            'submitted_at'      => null,
            'score'             => 0,
            'grade_status'      => 'pending',
            'paused_at'         => $pausado ? now()->subMinutes(2) : null,
            'total_paused_seconds' => 0,
            'ai_recommendations_status' => null,
            'draft_answers'     => null,
            'draft_saved_at'    => null,
        ]);

        return $id;
    }

    /** Una respuesta corta pendiente de revisión: se crea la pregunta y la respuesta sobre un intento ya entregado. */
    private function respuestaCortaPorRevisar(string $examenId): string
    {
        $intento = (array) DB::table('exam_attempts')->where('exam_id', $examenId)->whereNotNull('submitted_at')->first();
        $pregunta = (array) DB::table('questions')->where('exam_id', $examenId)->first();
        $qid = (string) Str::uuid();

        $this->clonarFila('questions', $pregunta, ['id' => $qid, 'question_type' => 'short_answer', 'question_text' => '¿Cuánto es la mitad de un cuarto?', 'correct_answer_text' => 'un octavo', 'points' => 2]);

        $respuesta = (array) DB::table('student_answers')->where('attempt_id', $intento['id'])->first();
        $id = (string) Str::uuid();
        $this->clonarFila('student_answers', $respuesta, ['id' => $id, 'question_id' => $qid, 'answer_text' => '1/8', 'is_correct' => false, 'points_awarded' => 0, 'review_status' => 'needs_review']);

        return $id;
    }

    private function recomendacion(string $examenId, ?string $alumnoId): string
    {
        $id = (string) Str::uuid();
        $materia = DB::table('exams')->where('id', $examenId)->value('subject_id');

        DB::table('ai_recommendations')->insert([
            'id' => $id, 'institution_id' => $this->actores['admin']['institution_id'], 'student_user_id' => $alumnoId, 'subject_id' => $materia,
            'exam_id' => $examenId, 'recommendation_type' => 'weakness', 'recommendation_text' => 'Repasa la comparación de decimales con ejemplos de dinero.',
            'generated_at' => now(), 'created_at' => now(), 'updated_at' => now(), 'audience' => 'student',
        ]);

        return $id;
    }

    private function sesionDelTutor(string $examenId, ?string $alumnoId): string
    {
        $id = (string) Str::uuid();

        DB::table('ai_chat_sessions')->insert([
            'id' => $id, 'institution_id' => $this->actores['admin']['institution_id'], 'student_user_id' => $alumnoId,
            'subject_id' => DB::table('exams')->where('id', $examenId)->value('subject_id'), 'exam_id' => $examenId,
            'messages' => json_encode([
                ['role' => 'user', 'content' => '¿Cómo comparo 0,5 y 0,25?', 'created_at' => now()->toISOString()],
                ['role' => 'assistant', 'content' => 'Piensa en dinero: 0,5 es media moneda y 0,25 es un cuarto. ¿Cuál es mayor?', 'created_at' => now()->toISOString()],
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    /** @param array<string,mixed> $data */
    private function notificacion(?string $usuarioId, string $tipo, array $data): string
    {
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id, 'type' => $tipo, 'notifiable_type' => (new \App\Models\Admin\User())->getMorphClass(), 'notifiable_id' => $usuarioId,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    /** @return array<string,mixed> */
    private function tokenDeRecuperacion(): array
    {
        DB::table('password_reset_tokens')->where('email', $this->actores['admin']['email'])->delete();
        DB::table('password_reset_tokens')->insert(['email' => $this->actores['admin']['email'], 'token' => Hash::make('token-de-prueba'), 'created_at' => now()]);

        return [];
    }

    /** Asignación de un docente que no tiene exámenes en ese grupo y materia, para poder retirarla. */
    private function asignacionLibre(array $i): string
    {
        $id = (string) Str::uuid();
        DB::table('teacher_assignments')->insert([
            'id' => $id, 'institution_id' => $i['institution_id'], 'teacher_user_id' => $i['teacher_sin_aulas'] ?? $this->actores['teacher']['id'],
            'group_id' => $i['group'], 'subject_id' => $i['subject'], 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }
}
