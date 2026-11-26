<?php

namespace Database\Seeders;

use App\Enums\UserType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Aula de laboratorio del «Protocolo de pruebas de usuario — Objetivo específico 6».
 *
 * Crea una institución aparte (LAB-6A) con el aula 6.º A, dos docentes (Español y
 * Estudios Sociales), diez estudiantes ficticios y las dos pruebas diagnósticas de
 * sexto grado (20 preguntas originales + 3 sugeridas por el protocolo = 26 puntos),
 * con cada estudiante ya habiendo presentado ambas según su perfil (alto, medio, bajo).
 *
 * **No borra nada**: es una institución más. Si LAB-6A ya existe, no siembra otra vez.
 *
 * Qué queda sin calificar a propósito, porque es lo que el docente hace en la sesión
 * (tarea 5 del protocolo): la pregunta de desarrollo (23) de cada intento y las
 * respuestas cortas que no coinciden con la esperada, tal como las deja el sistema real
 * (`ExamGradingService`). Los intentos quedan en `pending`.
 *
 * Tampoco se siembran recomendaciones de IA: `ai_recommendations_status` queda en null
 * para que se generen de verdad al abrir los resultados (hace falta el worker y la clave
 * de OpenAI). Así se puede comprobar cuáles caen en el respaldo de plantilla.
 *
 * Reproducible: respuestas y notas salen de listas fijas, no de `fake()`.
 * La hoja de claves está en docs/LABORATORIO_PRUEBAS_USUARIO.md.
 *
 *     php artisan db:seed --class=LaboratorioPruebasUsuarioSeeder
 */
class LaboratorioPruebasUsuarioSeeder extends Seeder
{
    public const CLAVE = 'Laboratorio2026';

    private const DOMINIO = 'laboratorio.ed.cr';

    /** [nombre, estilo de aprendizaje, perfil] */
    private const ESTUDIANTES = [
        ['Valentina Araya Mora',      'visual',   'alto'],
        ['Mateo Chacón Brenes',       'auditivo', 'alto'],
        ['Sofía Quesada Leiva',       'lector',   'alto'],
        ['Emmanuel Salazar Rojas',    'visual',   'medio'],
        ['Daniela Cordero Víquez',    'lector',   'medio'],
        ['Josué Alfaro Camacho',      'auditivo', 'medio'],
        ['Camila Barrantes Solís',    'visual',   'medio'],
        ['Kevin Murillo Badilla',     'auditivo', 'bajo'],
        ['Fiorella Jiménez Ugalde',   'lector',   'bajo'],
        ['Anthony Mena Calderón',     'visual',   'bajo'],
    ];

    /**
     * Guion de respuestas por estudiante (mismo orden que ESTUDIANTES).
     * `fallos`: números de las preguntas 1–20 que contesta mal.
     * `cortas`: respuestas a las preguntas 21 y 22. `desarrollo`: respuesta a la 23.
     */
    private const GUION_ESPANOL = [
        ['fallos' => [], 'cortas' => ['heredia', 'Onomatopeya'],
            'desarrollo' => 'La idea principal es que en la huerta de la escuela los estudiantes siembran y aprenden. Una idea complementaria es que comparten la cosecha con sus familias.'],
        ['fallos' => [8], 'cortas' => ['Heredia', 'onomatopeya'],
            'desarrollo' => 'La idea principal del texto es que la huerta escolar sirve para que los estudiantes siembren y aprendan. Además, ellos aprenden a cuidar las plantas.'],
        ['fallos' => [5, 12, 19], 'cortas' => ['Heredia', 'Onomatopeya.'],
            'desarrollo' => 'La idea principal es que la huerta de la escuela ayuda a los niños a sembrar y aprender. Una idea complementaria es que siembran hortalizas.'],
        // Medio: errores en figuras literarias e idea principal.
        ['fallos' => [1, 3, 5, 7, 9, 11], 'cortas' => ['Heredia', 'Hipérbole'],
            'desarrollo' => 'La huerta es para sembrar y aprender. Siembran hortalizas'],
        ['fallos' => [2, 4, 6, 8, 10, 12, 13, 15], 'cortas' => ['Cartago', 'Onomatopeya'],
            'desarrollo' => 'Los estudiantes siembran hortalizas en la huerta de la escuela. Comparten la cosecha.'],
        // Medio: errores en actitudes y valores y en sustantivos.
        ['fallos' => [3, 9, 14, 15, 16, 17, 18, 19, 20], 'cortas' => ['Heredia', 'Onomatopeyas'],
            'desarrollo' => 'La idea principal es que los estudiantes aprenden a cuidar plantas en la huerta de la escuela. Complementaria: comparten la cosecha.'],
        // Medio: errores en figuras literarias y en sustantivos.
        ['fallos' => [1, 4, 7, 17, 19], 'cortas' => ['Heredia', 'onomatopeya'],
            'desarrollo' => 'La idea principal es la huerta de la escuela y la complementaria es que comparten la cosecha con las familias'],
        // Bajo: errores concentrados en figuras literarias e idea principal.
        ['fallos' => [1, 2, 3, 4, 5, 6, 9, 10, 11, 15, 18], 'cortas' => ['Puntarenas', 'Metáfora'],
            'desarrollo' => 'No sé, algo de plantas'],
        ['fallos' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 14, 19], 'cortas' => ['', 'Símil'],
            'desarrollo' => 'Comparten la cosecha con sus familias.'],
        ['fallos' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 16, 20], 'cortas' => ['prima', ''],
            'desarrollo' => 'La escuela es grande y tiene plantas.'],
    ];

    private const GUION_SOCIALES = [
        ['fallos' => [4], 'cortas' => ['7', 'Alajuela'],
            'desarrollo' => 'Las Garantías Sociales protegieron los derechos de las personas trabajadoras. Por ejemplo, establecieron el salario mínimo y la jornada de trabajo, y así tuvieron una vida más justa.'],
        ['fallos' => [], 'cortas' => ['7', 'Alajuela'],
            'desarrollo' => 'Las Garantías Sociales ayudaron a las personas trabajadoras porque protegieron sus derechos. Un ejemplo es el seguro social, que les daba atención cuando se enfermaban.'],
        ['fallos' => [9, 18], 'cortas' => ['7', 'alajuela'],
            'desarrollo' => 'Ayudaron a los trabajadores a tener derechos. Un ejemplo es la jornada de trabajo de ocho horas, que evitó que trabajaran demasiado.'],
        // Medio: errores en Independencia y Campaña Nacional.
        ['fallos' => [6, 8, 9, 12, 13, 14], 'cortas' => ['7', 'Guanacaste'],
            'desarrollo' => 'Protegieron a los trabajadores. Por ejemplo el salario mínimo'],
        ['fallos' => [2, 7, 8, 10, 11, 13, 15, 16], 'cortas' => ['8', 'Alajuela'],
            'desarrollo' => 'Dieron derechos a la gente. Ejemplo: el seguro'],
        // Medio: errores en geografía y en reformas de 1940.
        ['fallos' => [1, 2, 3, 4, 5, 10, 17, 18, 19], 'cortas' => ['7', 'Alajuela'],
            'desarrollo' => 'Las Garantías Sociales fueron leyes de 1943 que ayudaron a que los trabajadores tuvieran derechos como el salario mínimo.'],
        ['fallos' => [6, 9, 12, 14, 16], 'cortas' => ['7', 'Heredia'],
            'desarrollo' => 'Ayudaron a las personas porque fueron buenas para todos.'],
        // Bajo: errores en Independencia y Campaña Nacional.
        ['fallos' => [2, 6, 7, 8, 9, 10, 11, 12, 13, 14, 18], 'cortas' => ['6', 'Guanacaste'],
            'desarrollo' => 'No me acuerdo'],
        ['fallos' => [3, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 19], 'cortas' => ['', 'Cartago'],
            'desarrollo' => 'Fue algo de la guerra con los filibusteros.'],
        ['fallos' => [1, 4, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 20], 'cortas' => ['5', ''],
            'desarrollo' => 'Un ejemplo es el salario mínimo.'],
    ];

    private const T_ESP = ['Figuras literarias', 'Idea principal y complementaria', 'Actitudes y valores de los personajes', 'Sustantivos propios y comunes'];
    private const T_SOC = ['Geografía de Costa Rica', 'Independencia, Pacto de Concordia y Anexión del Partido de Nicoya', 'Campaña Nacional de 1856-1857', 'Reformas de la década de 1940 y Constitución de 1949'];

    public function run(): void
    {
        if (DB::table('institutions')->where('code', 'LAB-6A')->exists()) {
            $this->command?->error('La institución de laboratorio (LAB-6A) ya existe: no se siembra otra vez.');

            return;
        }

        $institutionId = (string) Str::uuid();

        DB::transaction(function () use ($institutionId) {
            DB::table('institutions')->insert([
                'id'         => $institutionId,
                'code'       => 'LAB-6A',
                'name'       => 'Institución de laboratorio (pruebas de usuario)',
                'address'    => 'Aula de laboratorio',
                'phone'      => '2000-0000',
                'email'      => 'direccion@' . self::DOMINIO,
                'is_active'  => true,
                'settings'   => json_encode(['timezone' => 'America/Costa_Rica', 'passing_percentage' => 70]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app()->instance('tenant_id', $institutionId);

            $docEsp = $this->usuario($institutionId, 'Docente 1 (Español)', 'docente.espanol', UserType::Teacher);
            $docSoc = $this->usuario($institutionId, 'Docente 2 (Estudios Sociales)', 'docente.sociales', UserType::Teacher);

            $materiaEsp = $this->materia($institutionId, 'Español');
            $materiaSoc = $this->materia($institutionId, 'Estudios Sociales');

            $grupoId = (string) Str::uuid();
            DB::table('groups')->insert([
                'id' => $grupoId, 'institution_id' => $institutionId, 'name' => '6.º A 2026', 'grade' => 6,
                'section' => 'A', 'year' => 2026, 'group_code' => '6A2026', 'student_count' => count(self::ESTUDIANTES),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ([[$docEsp, $materiaEsp], [$docSoc, $materiaSoc]] as [$docente, $materiaId]) {
                DB::table('teacher_assignments')->insert([
                    'id' => (string) Str::uuid(), 'institution_id' => $institutionId, 'teacher_user_id' => $docente['id'],
                    'group_id' => $grupoId, 'subject_id' => $materiaId, 'assigned_at' => now()->subMonths(1),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $alumnos = $this->estudiantes($institutionId, $grupoId, [$materiaEsp, $materiaSoc]);

            $esp = $this->examen($institutionId, $docEsp, $materiaEsp, $grupoId, 'Prueba diagnóstica de Español — Sexto grado', self::preguntasEspanol());
            $soc = $this->examen($institutionId, $docSoc, $materiaSoc, $grupoId, 'Prueba diagnóstica de Estudios Sociales — Sexto grado', self::preguntasSociales());

            $tabla = [];
            foreach ($alumnos as $i => $alumno) {
                $a = $this->intento($institutionId, $esp, $alumno, self::GUION_ESPANOL[$i], $materiaEsp, $i);
                $b = $this->intento($institutionId, $soc, $alumno, self::GUION_SOCIALES[$i], $materiaSoc, $i);
                $tabla[] = [$alumno['nombre'], $alumno['perfil'], "{$a}/26", "{$b}/26"];
            }

            app()->forgetInstance('tenant_id');

            $this->command?->info('Laboratorio 6.º A listo. Contraseña de todas las cuentas: ' . self::CLAVE);
            $this->command?->table(['Docente', 'Correo'], [
                ['Docente 1 (Español)', $docEsp['email']],
                ['Docente 2 (Estudios Sociales)', $docSoc['email']],
            ]);
            $this->command?->table(['Estudiante', 'Perfil', 'Español (auto)', 'Sociales (auto)'], $tabla);
            $this->command?->warn('Las preguntas 23 (desarrollo) y las cortas sin coincidencia quedan por calificar; los intentos, en pending.');
        });
    }

    /* =========================================================
     | Estructura
     ========================================================= */

    private function materia(string $institutionId, string $nombre): string
    {
        $id = (string) Str::uuid();
        DB::table('subjects')->insert([
            'id' => $id, 'institution_id' => $institutionId, 'name' => $nombre,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    /** @return array<int,array{id:string,nombre:string,perfil:string}> */
    private function estudiantes(string $institutionId, string $grupoId, array $materias): array
    {
        $alumnos = [];

        foreach (self::ESTUDIANTES as $i => [$nombre, $estilo, $perfil]) {
            $correo = Str::of($nombre)->lower()->ascii()->explode(' ')->take(2)->implode('.');
            $user   = $this->usuario($institutionId, $nombre, $correo, UserType::Student);

            DB::table('students')->insert([
                'user_id' => $user['id'], 'institution_id' => $institutionId,
                'student_code' => sprintf('LAB-%03d', $i + 1), 'grade' => 6, 'section' => 'A', 'year' => 2026,
                'status' => 'active', 'group_code' => '6A2026', 'enrolled_at' => now()->subMonths(1),
                'learning_style' => $estilo, 'birth_date' => now()->subYears(11)->subDays($i * 17)->toDateString(),
                'exams_completed_count' => 0, 'adecuacion_type' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            DB::table('group_students')->insert([
                'id' => (string) Str::uuid(), 'institution_id' => $institutionId, 'group_id' => $grupoId,
                'student_user_id' => $user['id'], 'joined_at' => now()->subMonths(1),
            ]);

            foreach ($materias as $materiaId) {
                DB::table('student_subjects')->insert([
                    'id' => (string) Str::uuid(), 'institution_id' => $institutionId, 'student_user_id' => $user['id'],
                    'subject_id' => $materiaId, 'enrolled_at' => now()->subMonths(1),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $alumnos[] = ['id' => $user['id'], 'nombre' => $nombre, 'perfil' => $perfil];
        }

        return $alumnos;
    }

    /** @return array{id:string,preguntas:array} */
    private function examen(string $institutionId, array $docente, string $materiaId, string $grupoId, string $titulo, array $banco): array
    {
        $examenId = (string) Str::uuid();

        DB::table('exams')->insert([
            'id' => $examenId, 'institution_id' => $institutionId, 'created_by_teacher_id' => $docente['id'],
            'title' => $titulo, 'subject_id' => $materiaId, 'grade' => 6,
            'instructions' => 'Leé cada pregunta y marcá la opción correcta. Cada respuesta correcta vale un punto.',
            'duration_minutes' => 60, 'status' => 'active', 'max_attempts' => 1,
            'show_results_immediately' => true, 'allow_review_after_submission' => true, 'randomize_questions' => false,
            'available_from' => now()->subDays(3), 'available_until' => \Illuminate\Support\Carbon::create(2026, 12, 4, 23, 59, 59, 'America/Costa_Rica')->utc(),
            'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4),
        ]);

        DB::table('exam_targets')->insert([
            'id' => (string) Str::uuid(), 'institution_id' => $institutionId, 'exam_id' => $examenId, 'group_id' => $grupoId,
        ]);

        $preguntas = [];

        foreach ($banco as $orden => $q) {
            $preguntaId = (string) Str::uuid();

            DB::table('questions')->insert([
                'id' => $preguntaId, 'institution_id' => $institutionId, 'exam_id' => $examenId,
                'question_text' => $q['texto'], 'question_type' => $q['tipo'], 'points' => $q['puntos'],
                'correct_answer_text' => $q['esperada'] ?? null, 'order_index' => $orden + 1, 'topic' => $q['tema'],
                'created_at' => now()->subDays(4), 'updated_at' => now()->subDays(4),
            ]);

            $ids = [];
            foreach ($q['opciones'] ?? [] as $i => $texto) {
                $ids[$i] = DB::table('question_options')->insertGetId([
                    'institution_id' => $institutionId, 'question_id' => $preguntaId, 'option_index' => $i,
                    'option_text' => $texto, 'is_correct' => $i === $q['correcta'],
                ]);
            }

            $preguntas[] = $q + ['id' => $preguntaId, 'ids' => $ids, 'numero' => $orden + 1];
        }

        return ['id' => $examenId, 'preguntas' => $preguntas];
    }

    /**
     * Un intento completo, calificado como lo deja el sistema al entregar.
     *
     * @return float puntaje automático
     */
    private function intento(string $institutionId, array $examen, array $alumno, array $guion, string $materiaId, int $i): float
    {
        $intentoId = (string) Str::uuid();
        $entregado = now()->subDays(2)->addMinutes($i * 9);
        $respuestas = [];
        $opciones = [];
        $score = 0.0;
        $max = 0;
        $pendientes = 0;

        foreach ($examen['preguntas'] as $q) {
            $max += $q['puntos'];
            $n = $q['numero'];
            $texto = null;
            $marcada = null;
            $ok = false;
            $revision = 'auto_graded';
            $snapshot = null;

            if ($q['tipo'] === 'short_answer') {
                $texto = $guion['cortas'][$n - 21];
                $norm = $this->normalizar($texto);
                $ok = $norm !== '' && $norm === $this->normalizar($q['esperada']);
                $revision = $ok || $norm === '' ? 'auto_graded' : 'needs_review';
                $snapshot = ['correct_answer_text' => $q['esperada']];
            } elseif ($q['tipo'] === 'essay') {
                $texto = $guion['desarrollo'];
                $revision = 'needs_review';
            } else {
                $ok = !in_array($n, $guion['fallos'], true);
                $distractores = array_values(array_diff(array_keys($q['opciones']), [$q['correcta']]));
                $marcada = $ok ? $q['correcta'] : $distractores[($i + $n) % count($distractores)];
                $snapshot = ['option_text' => $q['opciones'][$q['correcta']]];
            }

            $puntos = $ok ? $q['puntos'] : 0;
            $score += $puntos;
            $pendientes += $revision === 'needs_review' ? 1 : 0;

            $respuestaId = (string) Str::uuid();
            $respuestas[] = [
                'id' => $respuestaId, 'institution_id' => $institutionId, 'attempt_id' => $intentoId,
                'question_id' => $q['id'], 'answer_text' => $texto, 'is_correct' => $ok, 'points_awarded' => $puntos,
                'correct_answer_snapshot' => $snapshot !== null ? json_encode($snapshot, JSON_UNESCAPED_UNICODE) : null,
                'answered_at' => $entregado, 'review_status' => $revision, 'created_at' => $entregado, 'updated_at' => $entregado,
            ];

            if ($marcada !== null) {
                $opciones[$respuestaId] = $q['ids'][$marcada];
            }
        }

        DB::table('exam_attempts')->insert([
            'id' => $intentoId, 'institution_id' => $institutionId, 'exam_id' => $examen['id'],
            'student_user_id' => $alumno['id'], 'attempt_number' => 1,
            'started_at' => $entregado->copy()->subMinutes(45), 'submitted_at' => $entregado,
            'score' => $score, 'max_score' => $max, 'grade_status' => $pendientes > 0 ? 'pending' : 'completed',
            'total_paused_seconds' => 0, 'ai_recommendations_status' => null,
            'created_at' => $entregado, 'updated_at' => $entregado,
        ]);

        DB::table('student_answers')->insert($respuestas);

        foreach ($opciones as $respuestaId => $opcionId) {
            DB::table('student_answer_options')->insert([
                'institution_id' => $institutionId, 'student_answer_id' => $respuestaId, 'option_id' => $opcionId,
            ]);
        }

        $pct = round($score / $max * 100, 2);

        DB::table('students')->where('user_id', $alumno['id'])->increment('exams_completed_count');
        DB::table('students')->where('user_id', $alumno['id'])->update(['last_activity_at' => $entregado]);

        DB::table('student_progress')->insert([
            'id' => (string) Str::uuid(), 'institution_id' => $institutionId, 'student_user_id' => $alumno['id'],
            'subject_id' => $materiaId, 'mastery_percentage' => $pct, 'updated_at' => $entregado,
        ]);

        return $score;
    }

    /* =========================================================
     | Preguntas (las 20 originales de los PDF + 3 sugeridas por el protocolo)
     ========================================================= */

    private static function mc(string $texto, array $opciones, int $correcta, string $tema): array
    {
        return ['texto' => $texto, 'tipo' => 'multiple_choice', 'puntos' => 1, 'opciones' => $opciones, 'correcta' => $correcta, 'tema' => $tema];
    }

    private static function vf(string $texto, bool $verdadero, string $tema): array
    {
        return ['texto' => $texto, 'tipo' => 'true_false', 'puntos' => 1, 'opciones' => ['Verdadero', 'Falso'], 'correcta' => $verdadero ? 0 : 1, 'tema' => $tema];
    }

    private static function corta(string $texto, string $esperada, string $tema): array
    {
        return ['texto' => $texto, 'tipo' => 'short_answer', 'puntos' => 1, 'esperada' => $esperada, 'tema' => $tema];
    }

    private static function desarrollo(string $texto, string $tema): array
    {
        return ['texto' => $texto, 'tipo' => 'essay', 'puntos' => 4, 'tema' => $tema];
    }

    private static function preguntasEspanol(): array
    {
        [$fig, $idea, $act, $sus] = self::T_ESP;

        return [
            self::mc("Al salir del agua, el perro temblaba como una hoja.\n¿Qué figura literaria aparece en el texto?", ['Hipérbole.', 'Símil.', 'Metáfora.'], 1, $fig),
            self::vf("¡Toc, toc! Al oír los golpes, Daniela dejó el libro y fue a abrir la puerta.\nVerdadero o falso: «¡Toc, toc!» es una onomatopeya.", true, $fig),
            self::mc("Después de caminar bajo el sol, Julián dijo: «¡Me tomaría un río entero!».\n¿Qué figura literaria aparece en lo que dice Julián?", ['Símil.', 'Onomatopeya.', 'Hipérbole.'], 2, $fig),
            self::mc("Desde la colina, las niñas vieron que el río era una cinta plateada entre los árboles.\n¿Qué figura literaria aparece en «el río era una cinta plateada»?", ['Metáfora.', 'Hipérbole.', 'Onomatopeya.'], 0, $fig),
            self::mc("La nueva estudiante entró al salón. Su voz era suave como un susurro.\n¿Cuál expresión contiene un símil?", ['«Entró al salón».', '«Suave como un susurro».', '«La nueva estudiante».'], 1, $fig),
            self::vf("En el silencio de la cocina se oía «tic, tac, tic, tac». Marta miró el reloj y se dio cuenta de que era tarde.\nVerdadero o falso: la expresión «Era tarde» imita un sonido.", false, $fig),
            self::mc("Sofía perdió su cuaderno. Después de buscarlo durante unos minutos, exclamó: «¡Ya lo busqué un millón de veces!».\n¿Cuál expresión contiene una hipérbole?", ['«Lo busqué un millón de veces».', '«Perdió su cuaderno».', '«Durante unos minutos».'], 0, $fig),
            self::mc("Cuando cayó la noche, el cielo era un manto negro sobre el pueblo.\n¿Cuál expresión contiene una metáfora?", ['«Sobre el pueblo».', '«El cielo era un manto negro».', '«Cayó la noche».'], 1, $fig),
            self::mc("El grupo de sexto organizó un intercambio de libros. Cada estudiante llevó uno que ya había leído y escogió otro para llevarse a casa. Así todos pudieron disfrutar de nuevas lecturas.\n¿Cuál es la idea principal?", ['Algunos libros se leyeron en casa.', 'Cada estudiante llevó un libro que ya había leído.', 'El grupo organizó un intercambio para disfrutar de nuevas lecturas.'], 2, $idea),
            self::vf("Las abejas ayudan a que muchas plantas se reproduzcan. Al visitar las flores para buscar néctar, transportan polen de una flor a otra. Gracias a ese proceso, algunas plantas producen frutos y semillas.\nVerdadero o falso: la idea principal del texto es que las abejas visitan flores para buscar néctar.", false, $idea),
            self::mc("Los vecinos recuperaron el parque del barrio. El sábado recogieron la basura, pintaron las bancas y sembraron flores cerca de la entrada. La semana siguiente, las familias volvieron a usar el parque.\n¿Cuál es la idea principal?", ['Las familias regresaron la semana siguiente.', 'Los vecinos recuperaron el parque del barrio.', 'Las flores se sembraron cerca de la entrada.'], 1, $idea),
            self::mc("La biblioteca escolar amplió su horario para que más estudiantes puedan usarla. Ahora abre durante el primer recreo y también permanece abierta los martes al terminar las clases.\n¿Cuál es una idea complementaria?", ['El nuevo horario permite que más estudiantes usen la biblioteca.', 'La biblioteca escolar amplió su horario.', 'La biblioteca abre los martes al terminar las clases.'], 2, $idea),
            self::mc("El grupo preparó una campaña para ahorrar agua. Pegó recordatorios junto a los lavamanos y explicó a otras secciones cómo evitar desperdicios.\n¿Cuál idea complementaria explica una acción de la campaña?", ['El grupo pegó recordatorios junto a los lavamanos.', 'El grupo organizó una campaña para ahorrar agua.', 'El ahorro de agua fue el tema de la campaña.'], 0, $idea),
            self::vf("Durante el recreo, Diego vio que a una compañera se le cayeron los lápices. Se agachó a recogerlos y la acompañó hasta el aula para que pudiera llevar sus materiales.\nVerdadero o falso: Diego actuó con indiferencia porque siguió jugando.", false, $act),
            self::mc("Valeria prometió devolver el libro el viernes. El jueves lo dejó dentro del bolso y al día siguiente lo entregó antes de entrar a clases.\n¿Qué demuestra la forma de actuar de Valeria?", ['Curiosidad, porque quiso conocer otros libros.', 'Generosidad, porque regaló el libro.', 'Responsabilidad, porque cumplió con lo que había prometido.'], 2, $act),
            self::mc("Mateo quería dirigir el juego. Cuando dos compañeros propusieron turnarse, escuchó sus razones y aceptó que cada persona dirigiera una ronda.\n¿Cómo actuó Mateo?", ['Mostró disposición para llegar a un acuerdo.', 'Se mostró indiferente ante las propuestas.', 'Fue inflexible al elegir quién dirigiría el juego.'], 0, $act),
            self::vf("La niña llevó una cometa a la playa de Puntarenas.\nVerdadero o falso: «Puntarenas» es un sustantivo propio.", true, $sus),
            self::vf("Andrés dejó su mochila junto a la puerta cuando llegó a la escuela.\nVerdadero o falso: «Andrés» es un sustantivo común.", false, $sus),
            self::mc("En Liberia, Mariana visitó una biblioteca con su hermano.\n¿Cuál pareja está formada por dos sustantivos propios?", ['Liberia y Mariana.', 'Mariana y biblioteca.', 'Biblioteca y hermano.'], 0, $sus),
            self::mc("La maestra Elena llevó un mapa de Costa Rica para mostrarlo en el aula.\n¿Cuál pareja está formada por dos sustantivos comunes?", ['Elena y mapa.', 'Mapa y aula.', 'Costa Rica y Elena.'], 1, $sus),
            // Sugeridas por el protocolo (§3).
            self::corta('Escribí el sustantivo propio de esta oración: «Mi prima vive en Heredia».', 'Heredia', $sus),
            self::corta('¿Cómo se llama la figura literaria que imita sonidos, como «¡guau!» o «¡pum!»?', 'Onomatopeya', $fig),
            self::desarrollo('Leé el texto: «Muchas escuelas tienen una huerta. En ella, los estudiantes siembran hortalizas, aprenden a cuidar las plantas y comparten la cosecha con sus familias». Escribí con tus palabras la idea principal y una idea complementaria.', $idea),
        ];
    }

    private static function preguntasSociales(): array
    {
        [$geo, $ind, $cam, $ref] = self::T_SOC;

        return [
            self::mc('¿Con cuáles países limita Costa Rica por tierra?', ['Honduras y Panamá.', 'Nicaragua y Honduras.', 'Nicaragua y Panamá.'], 2, $geo),
            self::mc('¿Qué cuerpo de agua se encuentra al oeste de Costa Rica?', ['El océano Pacífico.', 'El mar Caribe.', 'El golfo de México.'], 0, $geo),
            self::mc('Si un grupo viaja de San José a Limón para visitar la costa caribeña, ¿hacia qué punto cardinal se desplaza principalmente?', ['Oeste.', 'Este.', 'Sur.'], 1, $geo),
            self::mc('¿En cuál provincia se ubica el cantón de Liberia?', ['Puntarenas.', 'Alajuela.', 'Guanacaste.'], 2, $geo),
            self::mc('En un mapa, ¿qué elemento permite saber qué representan los colores y símbolos?', ['La leyenda.', 'La escala.', 'La rosa de los vientos.'], 0, $geo),
            self::mc('¿En qué año se firmó el Acta de Independencia de Centroamérica en Guatemala?', ['1824.', '1821.', '1856.'], 1, $ind),
            self::mc('¿De cuál país se independizó Centroamérica en 1821?', ['México.', 'Estados Unidos.', 'España.'], 2, $ind),
            self::mc('¿Por qué la noticia de la independencia tardó en llegar a Costa Rica?', ['Porque los documentos debían trasladarse desde Guatemala con los medios de transporte de la época.', 'Porque las autoridades esperaron hasta la Anexión del Partido de Nicoya para comunicarla.', 'Porque el acta se escribió en Costa Rica y primero se envió a España.'], 0, $ind),
            self::mc('¿Para qué se creó el Pacto de Concordia en 1821?', ['Para incorporar el Partido de Nicoya a Costa Rica.', 'Para organizar el gobierno de Costa Rica después de la independencia.', 'Para establecer las garantías sociales.'], 1, $ind),
            self::mc('¿En cuál fecha se conmemora la Anexión del Partido de Nicoya a Costa Rica?', ['15 de septiembre de 1821.', '11 de abril de 1856.', '25 de julio de 1824.'], 2, $ind),
            self::mc('¿Qué ocurrió con el Partido de Nicoya en el proceso de Anexión?', ['Se incorporó a Costa Rica tras una decisión que contó con el apoyo de vecinos de Nicoya y Santa Cruz.', 'Se incorporó a Costa Rica como resultado de una batalla contra los filibusteros.', 'Pasó a formar parte de Costa Rica por orden de la Corona española.'], 0, $ind),
            self::mc('¿Cuál es el orden cronológico correcto?', ['Anexión del Partido de Nicoya → Independencia → Pacto de Concordia.', 'Independencia → Pacto de Concordia → Anexión del Partido de Nicoya.', 'Pacto de Concordia → Anexión del Partido de Nicoya → Independencia.'], 1, $ind),
            self::mc('¿Cuál fue una razón por la que Costa Rica participó en la Campaña Nacional de 1856-1857?', ['Obtener la independencia de España.', 'Acordar la incorporación del Partido de Nicoya.', 'Defender su soberanía ante la amenaza de los filibusteros.'], 2, $cam),
            self::mc('¿Quién dirigía a los filibusteros que enfrentó Costa Rica durante la Campaña Nacional?', ['William Walker.', 'Juan Rafael Mora Porras.', 'Juan Santamaría.'], 0, $cam),
            self::mc('¿Quién era el presidente de Costa Rica al inicio de la Campaña Nacional?', ['Rafael Ángel Calderón Guardia.', 'Juan Rafael Mora Porras.', 'José Figueres Ferrer.'], 1, $cam),
            self::mc('¿En cuál batalla se recuerda la participación de Juan Santamaría el 11 de abril de 1856?', ['Batalla de Santa Rosa.', 'Batalla de Ochomogo.', 'Batalla de Rivas.'], 2, $cam),
            self::mc('¿Qué institución se creó en la década de 1940 para brindar protección mediante el seguro social?', ['Caja Costarricense de Seguro Social.', 'Tribunal Supremo de Elecciones.', 'Instituto Costarricense de Electricidad.'], 0, $ref),
            self::mc('¿Qué medida de la década de 1940 reguló las relaciones entre las personas trabajadoras y sus empleadores?', ['El Pacto de Concordia.', 'El Código de Trabajo.', 'El Acta de Independencia.'], 1, $ref),
            self::mc('¿Cuál de los siguientes es un ejemplo de los derechos laborales reconocidos en las Garantías Sociales?', ['Elegir a las autoridades mediante el voto.', 'Obtener un título universitario al terminar la primaria.', 'Recibir un salario mínimo.'], 2, $ref),
            self::mc('¿Qué cambio se oficializó en la Constitución Política de 1949 tras la abolición del ejército anunciada en 1948?', ['La eliminación del ejército como institución permanente.', 'La creación de un ejército permanente.', 'La sustitución de la policía por el ejército.'], 0, $ref),
            // Sugeridas por el protocolo (§3).
            self::corta('¿Cuántas provincias tiene Costa Rica? Escribí el número.', '7', $geo),
            self::corta('¿En qué provincia se ubica el volcán Arenal?', 'Alajuela', $geo),
            self::desarrollo('Explicá con tus palabras cómo ayudaron las Garantías Sociales de la década de 1940 a las personas trabajadoras. Da un ejemplo.', $ref),
        ];
    }

    /* =========================================================
     | Apoyo
     ========================================================= */

    /** Misma normalización que `ExamGradingService::normalizarTexto()`: así la hoja de claves coincide con el sistema. */
    private function normalizar(?string $texto): string
    {
        return \App\Services\Exams\ExamGradingService::normalizarTexto($texto);
    }

    /** @return array{id:string,email:string,full_name:string} */
    private function usuario(string $institutionId, string $nombre, string $usuario, UserType $rol): array
    {
        $id     = (string) Str::uuid();
        $correo = Str::of($usuario)->ascii()->lower()->toString() . '@' . self::DOMINIO;

        DB::table('users')->insert([
            'id' => $id, 'institution_id' => $institutionId, 'email' => $correo,
            'password_hash' => Hash::make(self::CLAVE), 'full_name' => $nombre, 'user_type' => $rol->value,
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['id' => $id, 'email' => $correo, 'full_name' => $nombre];
    }
}
