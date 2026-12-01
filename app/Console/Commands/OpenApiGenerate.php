<?php

namespace App\Console\Commands;

use App\Support\ApiSpec;
use App\Support\OpenApi\EsquemaDeEjemplo;
use App\Support\OpenApi\EsquemaDeValidacion;
use Illuminate\Console\Command;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Facades\Route;

/**
 * Genera `storage/api-docs/api-docs.json` a partir de las rutas REALES.
 *
 * Por qué no se anota a mano: `l5-swagger:generate` solo recoge lo que esté
 * escrito en atributos `#[OA\...]`, y con 103 endpoints eso significaba más de
 * dos mil líneas de atributos dentro de los controladores que además se
 * desincronizan en cuanto alguien toca una ruta. Aquí se invierte el flujo: la
 * ruta es la fuente de verdad y el documento se deriva de ella, igual que la
 * colección de Postman. Los metadatos que no se pueden deducir de una ruta
 * —módulo, cuerpo de ejemplo, si es pública— viven en `ApiSpec`, compartidos
 * por ambos generadores.
 *
 * Lo que SÍ se deduce automáticamente de cada ruta:
 *   - método, path y parámetros de ruta
 *   - si exige autenticación (middleware `auth:sanctum`)
 *   - qué roles la pueden usar (middleware `RequireRole:...`)
 *   - los códigos de respuesta que se derivan de lo anterior
 *
 * Cuerpo de las peticiones: los CAMPOS (tipo, obligatorio, límites, valores permitidos) se leen de las reglas de
 * validación reales de cada acción (`EsquemaDeValidacion`); el ejemplo es la petición que funcionó al capturar.
 *
 * Respuestas: el ejemplo de cada código (200/201, 401, 403, 404, 422…) es la respuesta REAL que dio el endpoint al
 * ejecutarlo contra una base local (`php artisan openapi:capturar` → `resources/openapi/respuestas.json`), y el esquema se
 * deduce de ese ejemplo (`EsquemaDeEjemplo`). Si el archivo no existe, el documento se genera igual, sin ejemplos.
 */
class OpenApiGenerate extends Command
{
    protected $signature = 'openapi:generate {--path= : Ruta de salida alternativa}';

    protected $description = 'Genera el api-docs.json de OpenAPI desde las rutas reales de la API';

    /** @var array<string,array<string,array<string,mixed>>> «METODO uri» → código → captura */
    private array $capturas = [];

    private const DESCRIPCION_ESTADO = [
        '200' => 'Operación correcta',
        '201' => 'Creado',
        '202' => 'Aceptado: se procesa en segundo plano',
        '204' => 'Sin contenido',
        '400' => 'Petición rechazada por una regla de negocio',
        '401' => 'No autenticado: falta el token o ha caducado',
        '403' => 'El rol del usuario no tiene permiso, o el recurso es de otro docente',
        '404' => 'No encontrado, o fuera de la institución del usuario',
        '409' => 'Conflicto con el estado actual del recurso',
        '422' => 'Error de validación',
        '429' => 'Demasiadas peticiones',
    ];

    public function handle(): int
    {
        $archivoCapturas = resource_path('openapi/respuestas.json');
        $this->capturas = is_file($archivoCapturas) ? (json_decode((string) file_get_contents($archivoCapturas), true) ?: []) : [];
        $paths = [];
        $tags  = [];
        $total = 0;

        foreach ($this->apiRoutes() as $route) {
            $uri    = $route->uri();
            $method = strtolower(ApiSpec::pickMethod(implode('|', $route->methods())));
            $tag    = ApiSpec::folderFor($uri);

            $tags[$tag] ??= true;
            $paths['/' . $uri][$method] = $this->operation($route, $uri, $method, $tag);
            $total++;
        }

        ksort($paths);

        $spec = [
            'openapi' => '3.0.0',
            'info' => [
                'title'       => 'NeoEduCore API',
                'version'     => '1.0.0',
                'description' => $this->descripcion(),
            ],
            'servers' => [
                ['url' => rtrim(config('app.url', 'http://localhost:8000'), '/'), 'description' => 'Servidor'],
            ],
            'tags' => array_map(
                fn (string $n) => ['name' => $n],
                $this->ordenados(array_keys($tags))
            ),
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    // Sanctum emite tokens OPACOS contra `personal_access_tokens`,
                    // no JWT. Ver docs/ANALISIS_MODELO_DATOS_TFG.md §9.1 nº 4.
                    'sanctum' => [
                        'type'        => 'http',
                        'scheme'      => 'bearer',
                        'description' => 'Token opaco de Laravel Sanctum. Se obtiene en `POST /api/auth/login` '
                            . 'y se envía como `Authorization: Bearer <token>`.',
                    ],
                ],
            ],
        ];

        $salida = $this->option('path') ?: storage_path('api-docs/api-docs.json');

        if (! is_dir(dirname($salida))) {
            mkdir(dirname($salida), 0755, true);
        }

        file_put_contents(
            $salida,
            json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
        );

        $this->info("OK: {$total} endpoints documentados en " . count($tags) . ' módulos.');
        $this->line("Archivo: {$salida}");

        return self::SUCCESS;
    }

    /** @return array<int,RouteInstance> */
    private function apiRoutes(): array
    {
        $saltar = ApiSpec::skippedUris();

        $rutas = array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RouteInstance $r) => str_starts_with($r->uri(), 'api/') && ! in_array($r->uri(), $saltar, true)
        );

        usort($rutas, fn (RouteInstance $a, RouteInstance $b) => strcmp($a->uri(), $b->uri()));

        return array_values($rutas);
    }

    /** @return array<string,mixed> */
    private function operation(RouteInstance $route, string $uri, string $method, string $tag): array
    {
        $roles     = $this->roles($route);
        $protegida = ! in_array($uri, ApiSpec::publicUris(), true) && $this->requiereAuth($route);

        $op = [
            'tags'        => [$tag],
            'summary'     => $this->resumen($route),
            'description' => $this->descripcionOperacion($route, $roles),
            'operationId' => $this->operationId($method, $uri),
        ];

        $reglas = EsquemaDeValidacion::desdeAccion($route->getActionName());
        $params = $this->parametros($uri);

        // GET y DELETE no llevan cuerpo: sus campos validados viajan en la query.
        if ($reglas !== null && in_array($method, ['get', 'delete'], true)) {
            foreach ($reglas['properties'] as $nombre => $esquema) {
                $params[] = [
                    'name'        => $nombre,
                    'in'          => 'query',
                    'required'    => in_array($nombre, $reglas['required'] ?? [], true),
                    'description' => $esquema['description'] ?? '',
                    'schema'      => array_diff_key($esquema, ['description' => 1, 'x-reglas' => 1]),
                ];
            }
        }

        if ($params !== []) {
            $op['parameters'] = $params;
        }

        if ($body = $this->cuerpo($method, $uri, $reglas, $this->capturas["{$this->metodoMayus($method)} {$uri}"] ?? [])) {
            $op['requestBody'] = $body;
        }

        $op['responses'] = $this->respuestas($method, $uri, $protegida, $roles !== [], $this->capturas["{$this->metodoMayus($method)} {$uri}"] ?? []);

        if ($protegida) {
            $op['security'] = [['sanctum' => []]];
        }

        return $op;
    }

    /**
     * Roles exigidos por el middleware de rol, si lo hay.
     *
     * `gatherMiddleware()` devuelve el **alias** tal como se registró
     * (`role:admin,teacher`), no la clase; `route:list --json` en cambio la
     * resuelve a `App\Http\Middleware\RequireRole:...`. Se aceptan las dos
     * formas para que esto no dependa de por dónde se lean las rutas.
     */
    private function roles(RouteInstance $route): array
    {
        foreach ($route->gatherMiddleware() as $m) {
            if (is_string($m) && preg_match('/(?:^role|RequireRole):(.+)$/', $m, $coincide)) {
                return array_map('trim', explode(',', $coincide[1]));
            }
        }

        return [];
    }

    private function requiereAuth(RouteInstance $route): bool
    {
        foreach ($route->gatherMiddleware() as $m) {
            if (is_string($m) && (str_contains($m, 'Authenticate:sanctum') || str_starts_with($m, 'auth:'))) {
                return true;
            }
        }

        return false;
    }

    /** Resumen legible a partir de `Controlador@metodo`. */
    private function resumen(RouteInstance $route): string
    {
        // Resumen escrito a mano en español (`resources/openapi/resumenes.php`); `OpenApiResumenesTest` exige que no falte ninguno.
        static $resumenes = null;
        $resumenes ??= require resource_path('openapi/resumenes.php');
        $clave = strtoupper(ApiSpec::pickMethod(implode('|', $route->methods()))) . ' ' . $route->uri();

        if (isset($resumenes[$clave])) {
            return $resumenes[$clave];
        }

        $accion = $route->getActionName();

        if (! str_contains($accion, '@')) {
            return 'Closure';
        }

        [$clase, $metodo] = explode('@', $accion);
        $clase = class_basename($clase);

        // examSummary -> "Exam summary"
        $legible = ucfirst(strtolower(trim(preg_replace('/(?<!^)[A-Z]/', ' $0', $metodo))));

        return "{$legible} ({$clase})";
    }

    private function descripcionOperacion(RouteInstance $route, array $roles): string
    {
        $partes = ['Controlador: `' . $route->getActionName() . '`.'];

        if ($roles !== []) {
            $partes[] = '**Roles permitidos:** ' . implode(', ', $roles) . '.';
        }

        foreach ($route->gatherMiddleware() as $m) {
            if (is_string($m) && str_starts_with($m, 'throttle:')) {
                $partes[] = 'Limitado por `' . $m . '`.';
            }
        }

        return implode(' ', $partes);
    }

    private function operationId(string $method, string $uri): string
    {
        return $method . '_' . preg_replace('/[^a-zA-Z0-9]+/', '_', trim($uri, '/'));
    }

    /** @return array<int,array<string,mixed>> */
    private function parametros(string $uri): array
    {
        preg_match_all('/\{(.+?)\??\}/', $uri, $coincidencias);

        $nombres = ApiSpec::paramNames();

        return array_map(fn (string $p) => [
            'name'        => $p,
            'in'          => 'path',
            'required'    => true,
            'description' => $nombres[$p] ?? $p,
            'schema'      => ['type' => 'string', 'format' => 'uuid'],
        ], $coincidencias[1]);
    }

    /** @return array<string,mixed>|null */
    private function cuerpo(string $method, string $uri, ?array $reglas, array $capturas): ?array
    {
        if (! in_array($method, ['post', 'put', 'patch'], true)) {
            return null;
        }

        $exito = $this->capturaExitosa($capturas);

        // La carga masiva sube un fichero, no JSON.
        if (in_array($uri, ['api/students/bulk-upload', 'api/users/bulk-upload'], true)) {
            $propiedades = ['file' => [
                'type'        => 'string',
                'format'      => 'binary',
                'description' => 'CSV o XLSX. Máximo 5 MB y 5.000 filas.',
            ]];

            foreach ($reglas['properties'] ?? [] as $nombre => $esquema) {
                if ($nombre !== 'file') {
                    $propiedades[$nombre] = $esquema;
                }
            }

            return [
                'required' => true,
                'content'  => ['multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => $propiedades, 'required' => ['file']]]],
            ];
        }

        $ejemplo = $exito['peticion'] ?? ApiSpec::exampleBodies()[strtoupper($method) . ' ' . $uri] ?? null;
        if (is_array($ejemplo)) {
            unset($ejemplo['_comment']);
            $ejemplo = $this->resolverPlaceholders($ejemplo);
        }

        if ($reglas === null && ($ejemplo === null || $ejemplo === [])) {
            return null;
        }

        $esquema = $reglas ?? EsquemaDeEjemplo::desde($ejemplo);

        $contenido = ['schema' => $this->limpiarEsquema($esquema)];
        if ($ejemplo !== null && $ejemplo !== []) {
            $contenido['example'] = $ejemplo;
        }

        return ['required' => ($reglas['required'] ?? []) !== [] || $reglas === null, 'content' => ['application/json' => $contenido]];
    }

    /** Quita las anotaciones internas (`x-reglas`) para que el documento sea limpio; la regla ya está en tipo y límites. */
    private function limpiarEsquema(array $e): array
    {
        unset($e['x-reglas'], $e['x-confirmed']);

        if (isset($e['properties'])) {
            $e['properties'] = array_map(fn ($p) => is_array($p) ? $this->limpiarEsquema($p) : $p, $e['properties']);
        }

        if (isset($e['items']) && is_array($e['items'])) {
            $e['items'] = $this->limpiarEsquema($e['items']);
        }

        return $e;
    }

    /** @param array<string,array<string,mixed>> $capturas @return array<string,mixed>|null */
    private function capturaExitosa(array $capturas): ?array
    {
        foreach ($capturas as $codigo => $c) {
            if ((int) $codigo >= 200 && (int) $codigo < 300) {
                return $c;
            }
        }

        return null;
    }

    private function metodoMayus(string $method): string
    {
        return strtoupper($method);
    }

    /**
     * Los cuerpos de ejemplo vienen de la colección de Postman y llevan sus
     * variables `{{...}}`, que ahí las resuelve el runner. En Swagger no
     * significan nada y encima invitan a pegarlas tal cual, así que se
     * sustituyen por valores literales plausibles.
     *
     * @param  array<string,mixed>  $ejemplo
     * @return array<string,mixed>
     */
    private function resolverPlaceholders(array $ejemplo): array
    {
        static $valores = [
            'admin_email'      => 'admin@neoeducore.edu.co',
            'admin_password'   => 'password123',
            'teacher_email'    => 'profesor1@neoeducore.edu.co',
            'student_email'    => 'estudiante1@neoeducore.edu.co',
            'reset_token'      => '<token recibido por correo>',
            'institution_id'   => '00000000-0000-4000-8000-000000000001',
        ];

        foreach ($ejemplo as $clave => $valor) {
            if (is_array($valor)) {
                $ejemplo[$clave] = $this->resolverPlaceholders($valor);
                continue;
            }

            if (is_string($valor)) {
                $ejemplo[$clave] = preg_replace_callback(
                    '/\{\{(\w+)\}\}/',
                    fn (array $m) => $valores[$m[1]] ?? ('<' . $m[1] . '>'),
                    $valor
                );
            }
        }

        return $ejemplo;
    }

    /**
     * @param  array<string,array<string,mixed>>  $capturas  respuestas reales capturadas, por código
     * @return array<string,mixed>
     */
    private function respuestas(string $method, string $uri, bool $protegida, bool $porRol, array $capturas = []): array
    {
        $r = [
            $method === 'post' && ! str_contains($uri, 'login') ? '201' : '200' => [
                'description' => 'Operación correcta',
            ],
        ];

        if ($protegida) {
            $r['401'] = ['description' => self::DESCRIPCION_ESTADO['401']];
        }

        if ($porRol) {
            $r['403'] = ['description' => self::DESCRIPCION_ESTADO['403']];
        }

        if (str_contains($uri, '{')) {
            $r['404'] = ['description' => self::DESCRIPCION_ESTADO['404']];
        }

        if (in_array($method, ['post', 'put', 'patch'], true)) {
            $r['422'] = ['description' => self::DESCRIPCION_ESTADO['422']];
        }

        // Lo que el servidor devolvió de verdad manda sobre lo deducido de la ruta.
        $exito = $this->capturaExitosa($capturas);
        if ($exito) {
            foreach (['200', '201'] as $porDefecto) {
                if ((string) $exito['status'] !== $porDefecto) {
                    unset($r[$porDefecto]);
                }
            }
        }

        foreach ($capturas as $codigo => $c) {
            $descripcion = self::DESCRIPCION_ESTADO[$codigo] ?? ('Respuesta ' . $codigo);

            if ((int) $codigo >= 200 && (int) $codigo < 300 && isset($c['actor']) && $c['actor'] !== 'sin sesión') {
                $descripcion .= '. Ejemplo obtenido con el rol `' . $c['actor'] . '`';
            }

            $respuesta = ['description' => $descripcion];

            if (array_key_exists('body', $c) && $c['body'] !== null) {
                $respuesta['content'] = ['application/json' => [
                    'schema'  => EsquemaDeEjemplo::desde($c['body']),
                    'example' => $c['body'],
                ]];
            } elseif (! empty($c['content_type']) && (int) $codigo < 300) {
                $respuesta['content'] = [$c['content_type'] => isset($c['text'])
                    ? ['schema' => ['type' => 'string'], 'example' => $c['text']]
                    : ['schema' => ['type' => 'string', 'format' => 'binary']]];
            }

            $r[(string) $codigo] = $respuesta;
        }

        ksort($r);

        return $r;
    }

    /** @param array<int,string> $nombres */
    private function ordenados(array $nombres): array
    {
        sort($nombres);

        return $nombres;
    }

    private function descripcion(): string
    {
        return "API REST del backend NeoEduCore.\n\n"
            . "**Este documento se genera con `php artisan openapi:generate`**, leyendo las rutas reales "
            . "de la aplicación, así que no se desincroniza al añadir o quitar endpoints. No se edita a mano.\n\n"
            . "Autenticación: token opaco de Laravel Sanctum (no JWT). Multi-tenant: cada petición queda "
            . "acotada a la institución del usuario autenticado.\n\n"
            . "Los cuerpos de ejemplo salen de `App\\Support\\ApiSpec`, compartidos con la colección de Postman.";
    }
}
