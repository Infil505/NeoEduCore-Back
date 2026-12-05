<?php

namespace Tests\Feature\Perf;

use App\Models\Academic\Group;
use App\Models\Academic\Subject;
use App\Models\Admin\Institution;
use App\Models\Admin\User;
use App\Models\Exams\Exam;
use App\Models\Exams\ExamAttempt;
use App\Models\Students\Student;
use App\Models\Students\StudentProgress;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Traits\ApiAuth;

/**
 * Presupuesto de queries por endpoint.
 *
 * Doble propósito:
 *
 * 1. **Guardia anti-N+1.** El coste de un endpoint debe ser constante respecto
 *    al volumen de datos. Cada caso monta un dataset pequeño y otro grande y
 *    exige el MISMO número de queries: si alguien introduce un N+1, el test
 *    falla aunque la respuesta siga siendo correcta.
 *
 * 2. **Insumo del modelo de concurrencia.** Las queries por request son el
 *    driver del techo de concurrencia (ver docs/ANALISIS_CONCURRENCIA.md). Correr
 *    con `--filter=QueryBudget` e inspeccionar los budgets da el perfil actual.
 *
 * Los presupuestos son deliberadamente holgados (~+3 sobre lo medido) para no
 * volverse frágiles ante cambios menores; lo que detectan es el crecimiento
 * proporcional al dataset, no una query de más.
 */
class QueryBudgetTest extends TestCase
{
    use ApiAuth;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::factory()->create();

        // El middleware `activa` consulta una vez si el centro está dado de alta y
        // lo cachea. La primera petición de cada test pagaría esa consulta y la
        // comparación «pocas filas vs muchas» saldría desigual por un motivo que no
        // es el que se mide (el coste por fila). Se calienta para medir el régimen estable.
        Institution::estaActiva($this->institution->id);
    }

    /** Cuenta las queries que dispara un callable. */
    private function contarQueries(callable $fn): int
    {
        $n = 0;
        DB::listen(function () use (&$n) {
            $n++;
        });

        $fn();

        // Laravel no expone un "unlisten"; el contador se reinicia por test
        // porque el contenedor se reconstruye en cada setUp().
        return $n;
    }

    private function estudiantes(int $n, ?Group $group = null): array
    {
        $ids = [];

        for ($i = 0; $i < $n; $i++) {
            $user = User::factory()->student()->create(['institution_id' => $this->institution->id]);
            Student::factory()->create([
                'user_id'        => $user->id,
                'institution_id' => $this->institution->id,
            ]);
            $ids[] = $user->id;
        }

        if ($group) {
            DB::table('group_students')->insert(array_map(fn ($id) => [
                'institution_id'  => $this->institution->id,
                'group_id'        => $group->id,
                'student_user_id' => $id,
                'joined_at'       => now(),
                'left_at'         => null,
            ], $ids));
        }

        return $ids;
    }

    /* =========================
     |  Lecturas
     ========================= */

    public function test_subjects_index_cost_is_flat(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        Subject::factory()->count(2)->create(['institution_id' => $this->institution->id]);
        $pocas = $this->contarQueries(fn () => $this->getJson('/api/subjects')->assertOk());

        Subject::factory()->count(30)->create(['institution_id' => $this->institution->id]);
        $muchas = $this->contarQueries(fn () => $this->getJson('/api/subjects')->assertOk());

        // withCount('exams') es una subquery, no una query por materia. Con página
        // llena (30 > 20) hace falta el COUNT del paginador: hasta 1 más, nunca una por fila.
        $this->assertLessThanOrEqual($pocas + 1, $muchas, "N+1 en /subjects: {$pocas} → {$muchas} queries");
        $this->assertLessThanOrEqual(6, $muchas, "Presupuesto excedido: {$muchas} queries");
    }

    public function test_students_index_cost_is_flat(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $this->estudiantes(2);
        $pocos = $this->contarQueries(fn () => $this->getJson('/api/students')->assertOk());

        $this->estudiantes(25);
        $muchos = $this->contarQueries(fn () => $this->getJson('/api/students')->assertOk());

        // La página llena (27 > 20) añade el COUNT del paginador: hasta 1 más, nunca una por fila.
        $this->assertLessThanOrEqual($pocos + 1, $muchos, "N+1 en /students: {$pocos} → {$muchos} queries");
        $this->assertLessThanOrEqual(8, $muchos, "Presupuesto excedido: {$muchos} queries");
    }

    public function test_institution_analytics_cost_is_flat(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $subject = Subject::factory()->create(['institution_id' => $this->institution->id]);
        $this->estudiantes(2);
        $pocos = $this->contarQueries(fn () => $this->getJson('/api/analytics/institution')->assertOk());

        foreach ($this->estudiantes(20) as $id) {
            StudentProgress::create([
                'institution_id'     => $this->institution->id,
                'student_user_id'    => $id,
                'subject_id'         => $subject->id,
                'mastery_percentage' => 70,
                'updated_at'         => now(),
            ]);
        }
        $muchos = $this->contarQueries(fn () => $this->getJson('/api/analytics/institution')->assertOk());

        $this->assertSame($pocos, $muchos, "N+1 en /analytics/institution: {$pocos} → {$muchos}");
        $this->assertLessThanOrEqual(12, $muchos, "Presupuesto excedido: {$muchos} queries");
    }

    /* =========================
     |  Escrituras masivas
     |  Aquí está el riesgo real: si el coste crece con el tamaño del lote,
     |  una promoción de 500 alumnos tumba la BD.
     ========================= */

    public function test_bulk_group_reassignment_cost_is_flat_per_batch_size(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $origenA  = Group::factory()->create(['institution_id' => $this->institution->id]);
        $destinoA = Group::factory()->create(['institution_id' => $this->institution->id]);
        $this->estudiantes(3, $origenA);

        $lotePequeno = $this->contarQueries(function () use ($origenA, $destinoA) {
            $this->postJson('/api/bulk/reassign-group', [
                'from_group_id' => $origenA->id,
                'to_group_id'   => $destinoA->id,
            ])->assertOk();
        });

        $origenB  = Group::factory()->create(['institution_id' => $this->institution->id]);
        $destinoB = Group::factory()->create(['institution_id' => $this->institution->id]);
        $this->estudiantes(40, $origenB);

        $loteGrande = $this->contarQueries(function () use ($origenB, $destinoB) {
            $this->postJson('/api/bulk/reassign-group', [
                'from_group_id' => $origenB->id,
                'to_group_id'   => $destinoB->id,
            ])->assertOk();
        });

        // 3 estudiantes y 40 deben costar lo mismo: todo son operaciones de
        // conjunto (upsert batch, UPDATE con subquery), no bucles.
        $this->assertSame(
            $lotePequeno,
            $loteGrande,
            "El coste de reassign-group crece con el lote: {$lotePequeno} → {$loteGrande} queries"
        );
        $this->assertLessThanOrEqual(15, $loteGrande, "Presupuesto excedido: {$loteGrande} queries");
    }

    public function test_bulk_subject_reassignment_cost_is_flat_per_batch_size(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $materias = Subject::factory()->count(3)->create(['institution_id' => $this->institution->id])
            ->pluck('id')->all();

        $pocos = $this->estudiantes(3);
        $lotePequeno = $this->contarQueries(function () use ($pocos, $materias) {
            $this->postJson('/api/bulk/reassign-subjects', [
                'student_user_ids' => $pocos,
                'subject_ids'      => $materias,
                'mode'             => 'replace',
            ])->assertOk();
        });

        $muchos = $this->estudiantes(40);
        $loteGrande = $this->contarQueries(function () use ($muchos, $materias) {
            $this->postJson('/api/bulk/reassign-subjects', [
                'student_user_ids' => $muchos,
                'subject_ids'      => $materias,
                'mode'             => 'replace',
            ])->assertOk();
        });

        // 120 inscripciones (40×3) en el mismo número de queries que 9
        $this->assertSame(
            $lotePequeno,
            $loteGrande,
            "El coste de reassign-subjects crece con el lote: {$lotePequeno} → {$loteGrande}"
        );
        $this->assertLessThanOrEqual(12, $loteGrande, "Presupuesto excedido: {$loteGrande} queries");
    }

    public function test_reset_progress_cost_is_flat_per_batch_size(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $subject = Subject::factory()->create(['institution_id' => $this->institution->id]);

        $crearProgreso = function (array $ids) use ($subject) {
            foreach ($ids as $id) {
                StudentProgress::create([
                    'institution_id'     => $this->institution->id,
                    'student_user_id'    => $id,
                    'subject_id'         => $subject->id,
                    'mastery_percentage' => 80,
                    'updated_at'         => now(),
                ]);
            }
        };

        $pocos = $this->estudiantes(3);
        $crearProgreso($pocos);
        $lotePequeno = $this->contarQueries(function () use ($pocos) {
            $this->postJson('/api/bulk/reset-progress', ['student_user_ids' => $pocos])->assertOk();
        });

        $muchos = $this->estudiantes(40);
        $crearProgreso($muchos);
        $loteGrande = $this->contarQueries(function () use ($muchos) {
            $this->postJson('/api/bulk/reset-progress', ['student_user_ids' => $muchos])->assertOk();
        });

        $this->assertSame(
            $lotePequeno,
            $loteGrande,
            "El coste de reset-progress crece con el lote: {$lotePequeno} → {$loteGrande}"
        );
        $this->assertLessThanOrEqual(12, $loteGrande, "Presupuesto excedido: {$loteGrande} queries");
    }

    public function test_group_membership_add_cost_is_flat_per_batch_size(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $grupoA = Group::factory()->create(['institution_id' => $this->institution->id]);
        $pocos  = $this->estudiantes(3);

        $lotePequeno = $this->contarQueries(function () use ($grupoA, $pocos) {
            $this->postJson("/api/groups/{$grupoA->id}/students", [
                'student_user_ids' => $pocos,
            ])->assertOk();
        });

        $grupoB = Group::factory()->create(['institution_id' => $this->institution->id]);
        $muchos = $this->estudiantes(40);

        $loteGrande = $this->contarQueries(function () use ($grupoB, $muchos) {
            $this->postJson("/api/groups/{$grupoB->id}/students", [
                'student_user_ids' => $muchos,
            ])->assertOk();
        });

        $this->assertSame(
            $lotePequeno,
            $loteGrande,
            "El coste de addStudents crece con el lote: {$lotePequeno} → {$loteGrande}"
        );
        $this->assertLessThanOrEqual(12, $loteGrande, "Presupuesto excedido: {$loteGrande} queries");
    }

    /**
     * Exportación de resultados a fichero, en los dos formatos.
     *
     * El informe del TFG exige generar un reporte de 1000 estudiantes en menos
     * de 5 s. Medido con 1000 intentos reales: 3.790 ms → **1.068 ms** tras
     * cambiar `cursor()` por `lazy()`. `cursor()` **ignora el eager loading**
     * (va fila a fila, no puede resolver los ids por adelantado), así que el
     * `with(['student.user'])` no se aplicaba y cada fila costaba 2 queries.
     *
     * El XLSX entra en el mismo presupuesto porque consume el mismo dataset: si
     * alguien le escribiera una consulta propia, aquí se notaría.
     */
    public function test_csv_export_does_not_scale_with_row_count(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $teacher = User::factory()->teacher()->create(['institution_id' => $this->institution->id]);
        $subject = Subject::factory()->create(['institution_id' => $this->institution->id]);
        $exam = Exam::factory()->create([
            'institution_id'        => $this->institution->id,
            'subject_id'            => $subject->id,
            'created_by_teacher_id' => $teacher->id,
        ]);

        $crearIntentos = function (int $n) use ($exam) {
            foreach ($this->estudiantes($n) as $id) {
                ExamAttempt::factory()->create([
                    'institution_id'  => $this->institution->id,
                    'exam_id'         => $exam->id,
                    'student_user_id' => $id,
                    'submitted_at'    => now(),
                    'score'           => 15,
                    'max_score'       => 20,
                ]);
            }
        };

        $descargar = function (string $formato) use ($exam) {
            return function () use ($exam, $formato) {
                $res = $this->get("/api/reports/exams/{$exam->id}/results.{$formato}");
                $res->assertOk();
                // streamDownload no ejecuta el callback hasta que se consume
                $res->streamedContent();
            };
        };

        foreach (['csv', 'xlsx'] as $formato) {
            // Una descarga en frío primero: el reporte lee la nota mínima y el catálogo de materias
            // de la caché por centro, y la primera vez esas lecturas son consultas. No dependen del
            // número de filas; sin calentar, la medida de «pocos» las contaría y la de «muchos» no.
            // Se calienta con 1 intento y se mide con 3: el análisis del examen se cachea por la
            // huella de los intentos, así que las dos medidas lo recalculan por igual.
            $crearIntentos(1);
            $descargar($formato)();
            $crearIntentos(2);
            $pocos = $this->contarQueries($descargar($formato));

            $crearIntentos(40);
            $muchos = $this->contarQueries($descargar($formato));

            // 43 filas no deben costar más queries que 3: el eager load va por lotes
            $this->assertSame(
                $pocos,
                $muchos,
                "El {$formato} vuelve a tener N+1: 3 filas={$pocos} queries, 43 filas={$muchos}. "
                . '¿Se cambió lazy() por cursor()?'
            );
        }
    }

    /**
     * El resumen del examen alimenta los tres gráficos del frontend. Sus totales,
     * histograma y niveles salen de UN solo SELECT agregado: si alguien los
     * reescribe recorriendo intentos en PHP, el coste pasa a crecer con el número
     * de estudiantes y este test lo caza antes de que llegue al requisito de los
     * 1.000 estudiantes en menos de 5 segundos.
     */
    public function test_exam_summary_cost_is_flat_per_attempt_count(): void
    {
        $this->signInAdmin(['institution_id' => $this->institution->id]);

        $teacher = User::factory()->teacher()->create(['institution_id' => $this->institution->id]);
        $subject = Subject::factory()->create(['institution_id' => $this->institution->id]);
        $exam = Exam::factory()->create([
            'institution_id'        => $this->institution->id,
            'subject_id'            => $subject->id,
            'created_by_teacher_id' => $teacher->id,
        ]);

        $crearIntentos = function (int $n) use ($exam) {
            foreach ($this->estudiantes($n) as $id) {
                ExamAttempt::factory()->create([
                    'institution_id'  => $this->institution->id,
                    'exam_id'         => $exam->id,
                    'student_user_id' => $id,
                    'submitted_at'    => now(),
                    'score'           => 15,
                    'max_score'       => 20,
                ]);
            }
        };

        $consultar = function () use ($exam) {
            $this->getJson("/api/reports/exams/{$exam->id}/summary")->assertOk();
        };

        $crearIntentos(3);
        // La primera lectura llena la caché por centro (nota mínima de aprobación):
        // se calienta para comparar solo lo que depende del número de intentos.
        $consultar();
        $pocos = $this->contarQueries($consultar);

        $crearIntentos(40);
        $muchos = $this->contarQueries($consultar);

        $this->assertSame(
            $pocos,
            $muchos,
            "El resumen del examen escala con el dataset: 3 intentos={$pocos} queries, "
            . "43 intentos={$muchos}. Los agregados deben resolverse en SQL, no en PHP."
        );
    }

    /**
     * El envío de examen es la operación más cara del sistema y la que marca
     * el pico de concurrencia (todos los alumnos entregan a la vez).
     */
    public function test_exam_submit_cost_is_flat_per_question_count(): void
    {
        $teacher = User::factory()->teacher()->create(['institution_id' => $this->institution->id]);

        $medir = function (int $preguntas) use ($teacher): int {
            $subject = Subject::factory()->create(['institution_id' => $this->institution->id]);
            $exam = Exam::factory()->create([
                'institution_id'        => $this->institution->id,
                'subject_id'            => $subject->id,
                'created_by_teacher_id' => $teacher->id,
                'status'                => 'active',
                'max_attempts'          => 5,
                'duration_minutes'      => 120,
                'available_from'        => now()->subDay(),
                'available_until'       => now()->addDay(),
            ]);

            $payload = [];
            for ($i = 0; $i < $preguntas; $i++) {
                $q = \App\Models\Exams\Question::factory()->create([
                    'institution_id' => $this->institution->id,
                    'exam_id'        => $exam->id,
                    'question_type'  => 'true_false',
                    'order_index'    => $i,
                ]);
                $correcta = \App\Models\Exams\QuestionOption::create([
                    'institution_id' => $this->institution->id, 'question_id' => $q->id,
                    'option_index' => 0, 'option_text' => 'Verdadero', 'is_correct' => true,
                ]);
                \App\Models\Exams\QuestionOption::create([
                    'institution_id' => $this->institution->id, 'question_id' => $q->id,
                    'option_index' => 1, 'option_text' => 'Falso', 'is_correct' => false,
                ]);

                $payload[] = [
                    'question_id'         => $q->id,
                    'selected_option_ids' => [$correcta->id],
                ];
            }

            $studentUser = User::factory()->student()->create(['institution_id' => $this->institution->id]);
            Student::factory()->create([
                'user_id' => $studentUser->id, 'institution_id' => $this->institution->id,
            ]);
            $this->actingAs($studentUser, 'sanctum');

            $attempt = ExamAttempt::factory()->create([
                'institution_id'  => $this->institution->id,
                'exam_id'         => $exam->id,
                'student_user_id' => $studentUser->id,
                'started_at'      => now()->subMinutes(5),
                'submitted_at'    => null,
                'score'           => 0,
                'max_score'       => 0,
            ]);

            return $this->contarQueries(function () use ($exam, $attempt, $payload) {
                $this->postJson("/api/exams/{$exam->id}/attempts/{$attempt->id}/submit", [
                    'answers' => $payload,
                ])->assertSuccessful();
            });
        };

        $con3  = $medir(3);
        $con15 = $medir(15);

        // El submit es la operación de pico del sistema: al cerrarse la ventana
        // del examen todas las entregas llegan en ráfaga, y cada query es un
        // round-trip de red. Por eso `gradeAttempt` acumula las filas y hace
        // INSERT por lotes: el coste debe ser CONSTANTE respecto al nº de
        // preguntas. (Antes era `29 + 3·N`; ver docs/ANALISIS_CONCURRENCIA.md §5.1.)
        $this->assertSame(
            $con3,
            $con15,
            sprintf(
                'El submit volvió a escalar con el nº de preguntas: '
                . '3 preguntas=%d, 15 preguntas=%d queries.',
                $con3,
                $con15
            )
        );

        // 31/07/2026: 22 queries. 03/10/2026 (O3): 13, sin diferir nada a la
        // cola — preguntas cargadas una sola vez, sin `fresh()` del intento,
        // progreso con upsert + RETURNING y el corte de repitentes dentro del
        // agregado, media general en un único UPDATE, examen reutilizado y
        // recomendaciones de plantilla en un solo INSERT. Desglose en
        // docs/ANALISIS_CONCURRENCIA.md §5.5. El tope deja 1 de margen.
        $this->assertLessThanOrEqual(
            14,
            $con15,
            "Presupuesto excedido en el submit: {$con15} queries (13 tras O3; 14 con la revalidación del máximo de intentos)"
        );
    }
}
