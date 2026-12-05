<?php

namespace App\Services\Admin;

use App\Models\Exams\Exam;
use App\Models\Exams\ExamAttempt;
use App\Models\Students\Student;
use App\Services\Exams\ExamGroupAnalysisService;
use App\Support\CatalogoMaterias;
use App\Support\RelacionesEnLinea;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación de reportes académicos a fichero: CSV y XLSX.
 *
 * Llevan lo mismo que el PDF que arma el frontend (analíticas, distribución,
 * niveles, preguntas y temas más flojos, aulas, lectura del grupo, a quién
 * atender) y además el detalle completo por estudiante, para filtrar y decidir
 * en la hoja de cálculo. El PDF sigue armándose en el frontend; esto son datos.
 *
 * Cada reporte se define **una sola vez** como una lista de secciones (título,
 * cabeceras, tipos y filas) y los dos formatos la serializan:
 *   - XLSX: una hoja por sección, con tipos reales (números, porcentajes, fechas).
 *   - CSV:  las secciones una tras otra, cada una con su título en una línea
 *           propia y separadas por una línea en blanco.
 * Así no puede pasar que el XLSX gane una columna que al CSV le falte.
 *
 * Memoria: la sección «Intentos» del examen se recorre con `lazy()`, por lotes;
 * el resto son agregados de tamaño acotado. El XLSX arma el libro entero en
 * memoria (PhpSpreadsheet no transmite); con ≤ ~1.000 intentos son pocos MB.
 *
 * Fechas en UTC en los dos formatos (decisión B1a).
 */
class ReportExportService
{
    /** Tipos de columna. Gobiernan cómo se escribe cada celda en el XLSX. */
    public const T_TEXT     = 'text';
    public const T_NUMBER   = 'number';
    public const T_PERCENT  = 'percent';   // 0-100, con un decimal en el XLSX
    public const T_DATETIME = 'datetime';
    public const T_AUTO     = 'auto';      // número si lo es, texto si no (tablas indicador/valor)

    /** Formato de fecha del XLSX. Igual que el del CSV: UTC. */
    private const XLSX_DATE_FORMAT = 'yyyy-mm-dd hh:mm:ss';

    /** 0-100 con un decimal. Sin el signo «%»: en un formato numérico multiplica por 100. La cabecera ya dice «(%)». */
    private const XLSX_PERCENT_FORMAT = '0.0';

    /** Ancho máximo de columna en el XLSX; el texto largo (enunciados) se ajusta en varias líneas. */
    private const XLSX_MAX_WIDTH = 60;

    /**
     * Caracteres que convierten una celda de texto en fórmula al abrir el
     * fichero con Excel o LibreOffice. Un nombre de alumno que empiece por `=`
     * —`=HYPERLINK("http://…")`— se ejecutaría en la máquina de quien abre el
     * reporte. Se neutralizan anteponiendo un apóstrofo, que las hojas de
     * cálculo entienden como «esto es texto» y no muestran.
     */
    private const PREFIJOS_DE_FORMULA = ['=', '+', '-', '@', "\t", "\r"];

    public function __construct(
        private readonly ReportMetricsService $metrics,
        private readonly ExamGroupAnalysisService $analisis,
    ) {
    }

    /* =========================
     | Reportes
     ========================= */

    /**
     * Reporte grupal de un examen.
     *
     * @param  array<string,mixed>  $analisis   salida de `ExamGroupAnalysisService::analizar` (cacheada por el controlador)
     * @param  array<string,mixed>  $narrativa  lectura del grupo (`ExamAnalysisNarrative::conLoGuardado`), sin llamar a la IA
     */
    public function examResultsCsv(Exam $exam, array $analisis, array $narrativa): StreamedResponse
    {
        return $this->streamCsv($this->examReport($exam, $analisis, $narrativa));
    }

    public function examResultsXlsx(Exam $exam, array $analisis, array $narrativa): StreamedResponse
    {
        return $this->streamXlsx($this->examReport($exam, $analisis, $narrativa));
    }

    /**
     * Reporte individual de un estudiante.
     *
     * @param  mixed  $materias  materias a las que se acota «lo que más falló» (el docente: las que imparte). `null` = todas.
     */
    public function studentHistoryCsv(Student $student, mixed $materias = null): StreamedResponse
    {
        return $this->streamCsv($this->studentReport($student, $materias));
    }

    public function studentHistoryXlsx(Student $student, mixed $materias = null): StreamedResponse
    {
        return $this->streamXlsx($this->studentReport($student, $materias));
    }

    /* =========================
     | Reporte grupal (examen)
     ========================= */

    /**
     * @return array{filename:string, sections:array<int,array<string,mixed>>}
     */
    private function examReport(Exam $exam, array $analisis, array $narrativa): array
    {
        $resumen  = $this->metrics->examSummary($exam);
        $passing  = (float) $resumen['passing_percentage'];
        $t        = $resumen['totals'];
        $c        = $analisis['coverage'];
        $alumnado = $this->analisis->alumnado($exam);

        $atender = collect($alumnado)->filter(fn ($s) => $s['presented'] && $s['percentage'] < $passing)->count();

        $indicadores = [
            ['Examen', $resumen['exam']['title']],
            ['Materia', $resumen['exam']['subject']],
            ['Grado', $resumen['exam']['grade']],
            ['Docente', $resumen['exam']['teacher']],
            ['Nota mínima para aprobar (%)', $passing],
            ['Generado (UTC)', now()->utc()->format('Y-m-d H:i:s')],
            ['Estudiantes asignados', $c['assigned']],
            ['Presentaron', $c['presented']],
            ['Sin presentar', $c['not_presented']],
            ['Participación (%)', $c['assigned'] > 0 ? round($c['presented'] / $c['assigned'] * 100, 1) : null],
            ['Intentos entregados (todos)', $t['attempts']],
            ['Promedio (%)', $t['average']],
            ['Mediana (%)', $t['median']],
            ['Nota más alta (%)', $t['best']],
            ['Nota más baja (%)', $t['worst']],
            ['Aprobados (intentos)', $t['passed']],
            ['Reprobados (intentos)', $t['failed']],
            ['Aprobación (%)', $t['pass_rate']],
            ['Estudiantes por debajo del mínimo', $atender],
            ['Respuestas abiertas sin calificar', $c['needs_review']],
            ['Notas provisionales', $c['needs_review'] > 0 ? 'Sí: hay respuestas abiertas sin calificar' : 'No'],
            ['Claves de respuesta a revisar', count($analisis['key_alerts'] ?? [])],
        ];

        return [
            'filename' => 'reporte_examen_' . $exam->id,
            'sections' => [
                $this->seccion('Resumen', ['Indicador', 'Valor'], [self::T_TEXT, self::T_AUTO], $indicadores),
                $this->seccionLectura($narrativa, $analisis['key_alerts'] ?? []),
                $this->seccionEstudiantes($alumnado, $passing),
                $this->seccionPreguntas($analisis['questions'] ?? []),
                $this->seccion(
                    'Temas',
                    ['Tema', 'Preguntas', 'Respuestas', 'Correctas', 'Acierto (%)', 'Reforzar'],
                    [self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT, self::T_TEXT],
                    array_map(fn ($tm) => [
                        $tm['topic'], $tm['questions'], $tm['answered'], $tm['correct'], $tm['correct_rate'],
                        $tm['correct_rate'] !== null && $tm['correct_rate'] < $passing ? 'Sí' : 'No',
                    ], $analisis['topics'] ?? [])
                ),
                $this->seccion(
                    'Aulas',
                    ['Aula', 'Asignados', 'Presentaron', 'Sin presentar', 'Promedio (%)'],
                    [self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT],
                    array_map(fn ($g) => [
                        $g['name'], $g['assigned'], $g['presented'], max(0, $g['assigned'] - $g['presented']), $g['average_pct'],
                    ], $analisis['groups'] ?? [])
                ),
                $this->seccion(
                    'Distribución',
                    ['Rango de nota (%)', 'Intentos', 'Del total (%)'],
                    [self::T_TEXT, self::T_NUMBER, self::T_PERCENT],
                    array_map(fn ($d) => [$d['range'], $d['count'], $d['share']], $resumen['score_distribution'])
                ),
                $this->seccion(
                    'Niveles',
                    ['Nivel', 'Desde (%)', 'Hasta (%)', 'Intentos', 'Del total (%)'],
                    [self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT],
                    array_map(fn ($l) => [$l['label'], $l['from'], $l['to'], $l['count'], $l['share']], $resumen['performance_levels'])
                ),
                $this->seccionIntentos($exam, $passing),
            ],
        ];
    }

    /** La lectura del grupo y las acciones sugeridas: lo mismo que el PDF en «Lectura del grupo». */
    private function seccionLectura(array $narrativa, array $alertas): array
    {
        $filas = [];

        if (($narrativa['summary'] ?? '') !== '') {
            $origen = ($narrativa['source'] ?? null) === 'ai' ? 'Redactada con IA' : 'Calculada a partir de los datos';
            if (! empty($narrativa['stale'])) {
                $origen .= ' (hay entregas o revisiones posteriores a la redacción)';
            }
            $filas[] = ['Origen', $origen];
            $filas[] = ['Resumen', $narrativa['summary']];
        }
        foreach ($narrativa['difficulties'] ?? [] as $d) {
            $filas[] = ['Dificultad', $d];
        }
        foreach ($narrativa['actions'] ?? [] as $a) {
            $filas[] = ['Acción sugerida', $a];
        }
        if (($narrativa['attention'] ?? '') !== '') {
            $filas[] = ['A quién atender', $narrativa['attention']];
        }
        foreach ($alertas as $k) {
            $filas[] = ['Clave a revisar', "Pregunta {$k['number']}: {$k['text']}"];
        }

        return $this->seccion('Lectura', ['Apartado', 'Texto'], [self::T_TEXT, self::T_TEXT], $filas);
    }

    /**
     * Una fila por estudiante, de la nota más baja a la más alta y al final
     * quienes no presentaron: arriba queda a quién atender primero.
     */
    private function seccionEstudiantes(array $alumnado, float $passing): array
    {
        usort($alumnado, fn ($a, $b) => [! $a['presented'], $a['percentage'] ?? 0, (string) $a['name']]
            <=> [! $b['presented'], $b['percentage'] ?? 0, (string) $b['name']]);

        $filas = array_map(function (array $s) use ($passing) {
            $temas = implode(', ', $s['weak_topics']);

            if (! $s['presented']) {
                $estado = 'No presentó';
                $accion = 'Programar recuperación';
            } elseif ($s['percentage'] < $passing) {
                $estado = 'Presentó';
                $accion = 'Seguimiento individual' . ($temas !== '' ? ": {$temas}" : '');
            } else {
                $estado = 'Presentó';
                $accion = '';
            }

            return [
                $s['name'],
                $s['group'] ?? 'Sin aula vigente',
                $estado,
                $s['score'],
                $s['max_score'],
                $s['percentage'],
                $s['presented'] ? $this->metrics->nivelDe((float) $s['percentage'], $passing) : null,
                $s['presented'] ? ($s['percentage'] >= $passing ? 'Sí' : 'No') : null,
                $s['presented'] ? ($s['provisional'] ? 'Sí' : 'No') : null,
                $temas,
                $accion,
                $s['submitted_at'],
                $s['student_user_id'],
            ];
        }, $alumnado);

        return $this->seccion(
            'Estudiantes',
            ['Estudiante', 'Aula', 'Estado', 'Puntaje', 'Puntaje máximo', 'Nota (%)', 'Nivel', 'Aprobado',
             'Nota provisional', 'Temas donde más falló', 'Acción sugerida', 'Entregado (UTC)', 'ID estudiante'],
            [self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT, self::T_TEXT, self::T_TEXT,
             self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_DATETIME, self::T_TEXT],
            $filas
        );
    }

    /** Todas las preguntas, de la de menor acierto a la de mayor: lo que más conviene volver a explicar, arriba. */
    private function seccionPreguntas(array $preguntas): array
    {
        usort($preguntas, fn ($a, $b) => [$a['correct_rate'] === null, $a['correct_rate'] ?? 0, $a['number']]
            <=> [$b['correct_rate'] === null, $b['correct_rate'] ?? 0, $b['number']]);

        $filas = array_map(function (array $q) {
            [$error, $veces] = $this->errorMasRepetido($q);

            return [
                $q['number'], $q['text'], $q['topic'], $this->etiqueta(self::TIPOS_DE_PREGUNTA, $q['type']),
                $this->etiqueta(self::DIFICULTADES, $q['difficulty']),
                $q['points'], $q['answered'], $q['correct'], $q['correct_rate'], $q['needs_review'],
                $error, $veces, ! empty($q['key_suspect']) ? 'Sí' : 'No',
            ];
        }, $preguntas);

        return $this->seccion(
            'Preguntas',
            ['N.º', 'Pregunta', 'Tema', 'Tipo', 'Dificultad', 'Puntos', 'Respuestas', 'Correctas', 'Acierto (%)',
             'Sin calificar', 'Respuesta incorrecta más repetida', 'Veces', 'Clave a revisar'],
            [self::T_NUMBER, self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_NUMBER, self::T_NUMBER,
             self::T_NUMBER, self::T_PERCENT, self::T_NUMBER, self::T_TEXT, self::T_NUMBER, self::T_TEXT],
            $filas
        );
    }

    private const TIPOS_DE_PREGUNTA = [
        'multiple_choice' => 'Opción múltiple', 'true_false' => 'Verdadero/falso',
        'short_answer' => 'Respuesta corta', 'essay' => 'Desarrollo',
    ];

    private const DIFICULTADES = ['basic' => 'Básica', 'intermediate' => 'Intermedia', 'advanced' => 'Avanzada'];

    /** El nombre en español de un valor de enumeración; si no se conoce, el valor tal cual. */
    private function etiqueta(array $nombres, mixed $valor): ?string
    {
        $valor = $valor instanceof \BackedEnum ? $valor->value : $valor;

        return $valor === null ? null : ($nombres[$valor] ?? (string) $valor);
    }

    /** @return array{0:?string,1:?int} la opción incorrecta más elegida o la respuesta abierta equivocada más repetida */
    private function errorMasRepetido(array $q): array
    {
        if (($q['options'] ?? []) !== []) {
            $o = collect($q['options'])->where('is_correct', false)->where('chosen', '>', 0)->sortByDesc('chosen')->first();

            return $o ? [$o['text'], $o['chosen']] : [null, null];
        }

        $comun = $q['common_wrong_answers'][0] ?? null;

        return $comun ? [$comun['answer'], $comun['count']] : [null, null];
    }

    /**
     * Todos los intentos entregados (también los repetidos), tal como antes era
     * el CSV entero. `lazy()` y NO `cursor()`: `cursor()` ignora el eager loading.
     * El nombre va unido en la MISMA consulta (`RelacionesEnLinea`).
     */
    private function seccionIntentos(Exam $exam, float $passing): array
    {
        $rows = RelacionesEnLinea::unir(
            ExamAttempt::query()
                ->where('exam_attempts.exam_id', $exam->id)
                ->whereNotNull('exam_attempts.submitted_at'),
            ['alumno' => ['users', 'student_user_id', ['id', 'full_name']]]
        )
            ->orderByDesc('exam_attempts.score')
            ->lazy()
            ->map(fn (ExamAttempt $a) => [
                $a->student_user_id,
                $a->getAttribute('alumno__full_name'),
                (float) $a->score,
                (float) $a->max_score,
                $a->percentage,
                $this->metrics->nivelDe((float) $a->percentage, $passing),
                $a->percentage >= $passing ? 'Sí' : 'No',
                $a->submitted_at,
            ]);

        return $this->seccion(
            'Intentos',
            ['ID estudiante', 'Estudiante', 'Puntaje', 'Puntaje máximo', 'Nota (%)', 'Nivel', 'Aprobado', 'Entregado (UTC)'],
            [self::T_TEXT, self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT, self::T_TEXT, self::T_TEXT, self::T_DATETIME],
            $rows
        );
    }

    /* =========================
     | Reporte individual (estudiante)
     ========================= */

    /**
     * @return array{filename:string, sections:array<int,array<string,mixed>>}
     */
    private function studentReport(Student $student, mixed $materias): array
    {
        $student->loadMissing('user:id,full_name');

        // Con 1 punto de evolución basta: aquí solo interesan los totales y el dominio por materia.
        $resumen = $this->metrics->studentSummary($student, 1);
        $passing = (float) $resumen['passing_percentage'];
        $t       = $resumen['totals'];
        $fallos  = $this->metrics->studentFailedQuestions($student, ReportMetricsService::MAX_FAILED_QUESTIONS, $materias);
        $nombres = CatalogoMaterias::delCentro($student->institution_id);

        // Historial completo, del más antiguo al más reciente para calcular cambios; luego se invierte.
        $historial = RelacionesEnLinea::unir(
            ExamAttempt::query()
                ->where('exam_attempts.student_user_id', $student->user_id)
                ->whereNotNull('exam_attempts.submitted_at'),
            ['exam' => ['exams', 'exam_id', ['id', 'title', 'subject_id']]]
        )
            ->orderBy('exam_attempts.submitted_at')
            ->lazy()
            ->map(fn (ExamAttempt $a) => [
                'attempt_id'   => $a->id,
                'exam_id'      => $a->exam_id,
                'exam_title'   => $a->getAttribute('exam__title'),
                'subject'      => $nombres->get($a->getAttribute('exam__subject_id'))?->name ?? 'Sin materia',
                'score'        => (float) $a->score,
                'max_score'    => (float) $a->max_score,
                'percentage'   => (float) $a->percentage,
                'submitted_at' => $a->submitted_at,
            ])
            ->all();

        $ultimaPorMateria = [];
        foreach ($historial as $i => $h) {
            $anterior = $ultimaPorMateria[$h['subject']] ?? null;
            $historial[$i]['change'] = $anterior === null ? null : round($h['percentage'] - $anterior, 2);
            $ultimaPorMateria[$h['subject']] = $h['percentage'];
        }

        $porMateria = collect($historial)->groupBy('subject')->map(fn ($g, $materia) => [
            $materia,
            $g->count(),
            round($g->avg('percentage'), 2),
            $g->max('percentage'),
            $g->last()['percentage'],
            $g->filter(fn ($h) => $h['percentage'] >= $passing)->count(),
            round($g->filter(fn ($h) => $h['percentage'] >= $passing)->count() / $g->count() * 100, 2),
            $this->tendencia($g->pluck('percentage')->all()),
        ])->sortBy(fn ($f) => $f[2])->values()->all();

        $masFloja = collect($resumen['subject_mastery'])->sortBy('mastery_percentage')->first();
        $temaPeor = $fallos['topics'][0] ?? null;

        $indicadores = [
            ['Estudiante', $resumen['student']['full_name']],
            ['Código', $resumen['student']['student_code']],
            ['Grado', $resumen['student']['grade']],
            ['Sección', $resumen['student']['section']],
            ['Nota mínima para aprobar (%)', $passing],
            ['Generado (UTC)', now()->utc()->format('Y-m-d H:i:s')],
            ['Intentos entregados', $t['attempts']],
            ['Promedio (%)', $t['average']],
            ['Mejor nota (%)', $t['best']],
            ['Última nota (%)', $t['last']],
            ['Aprobados', $t['passed']],
            ['Reprobados', $t['attempts'] - $t['passed']],
            ['Aprobación (%)', $t['pass_rate']],
            ['Tendencia (últimos 3 frente a los 3 anteriores)', $this->tendencia(array_column($historial, 'percentage'))],
            ['Materia con menor dominio', $masFloja ? "{$masFloja['subject']} ({$masFloja['mastery_percentage']} %)" : null],
            ['Tema con más errores', $temaPeor ? "{$temaPeor['topic']} ({$temaPeor['wrong']} de {$temaPeor['answered']} respuestas)" : null],
        ];

        return [
            'filename' => 'reporte_estudiante_' . $student->user_id,
            'sections' => [
                $this->seccion('Resumen', ['Indicador', 'Valor'], [self::T_TEXT, self::T_AUTO], $indicadores),
                $this->seccion(
                    'Por materia',
                    ['Materia', 'Intentos', 'Promedio (%)', 'Mejor (%)', 'Última (%)', 'Aprobados', 'Aprobación (%)', 'Tendencia'],
                    [self::T_TEXT, self::T_NUMBER, self::T_PERCENT, self::T_PERCENT, self::T_PERCENT, self::T_NUMBER, self::T_PERCENT, self::T_TEXT],
                    $porMateria
                ),
                $this->seccion(
                    'Dominio',
                    ['Materia', 'Dominio (%)', 'Nivel', 'Actualizado (UTC)'],
                    [self::T_TEXT, self::T_PERCENT, self::T_TEXT, self::T_DATETIME],
                    collect($resumen['subject_mastery'])->sortBy('mastery_percentage')->map(fn ($m) => [
                        $m['subject'], $m['mastery_percentage'], $this->metrics->nivelDe((float) $m['mastery_percentage'], $passing), $m['updated_at'],
                    ])->values()->all()
                ),
                $this->seccion(
                    'Temas con errores',
                    ['Tema', 'Respuestas', 'Falladas', 'Error (%)'],
                    [self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT],
                    array_map(fn ($tm) => [$tm['topic'], $tm['answered'], $tm['wrong'], $tm['error_rate']], $fallos['topics'])
                ),
                $this->seccion(
                    'Preguntas falladas',
                    ['Pregunta', 'Su respuesta', 'Tema', 'Examen', 'Materia', 'Puntos perdidos', 'Puntos de la pregunta', 'Entregado (UTC)'],
                    [self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_DATETIME],
                    array_map(fn ($q) => [
                        $q['text'], $q['answer'], $q['topic'], $q['exam_title'], $q['subject'], $q['points_lost'], $q['points'], $q['submitted_at'],
                    ], $fallos['questions'])
                ),
                $this->seccion(
                    'Historial',
                    ['Examen', 'Materia', 'Puntaje', 'Puntaje máximo', 'Nota (%)', 'Nivel', 'Aprobado',
                     'Cambio frente al anterior de la materia (pts)', 'Entregado (UTC)', 'ID intento', 'ID examen'],
                    [self::T_TEXT, self::T_TEXT, self::T_NUMBER, self::T_NUMBER, self::T_PERCENT, self::T_TEXT, self::T_TEXT,
                     self::T_NUMBER, self::T_DATETIME, self::T_TEXT, self::T_TEXT],
                    array_map(fn ($h) => [
                        $h['exam_title'], $h['subject'], $h['score'], $h['max_score'], $h['percentage'],
                        $this->metrics->nivelDe($h['percentage'], $passing), $h['percentage'] >= $passing ? 'Sí' : 'No',
                        $h['change'], $h['submitted_at'], $h['attempt_id'], $h['exam_id'],
                    ], array_reverse($historial))
                ),
            ],
        ];
    }

    /**
     * «Mejora», «Empeora» o «Estable» comparando el promedio de las 3 últimas
     * notas con el de las 3 anteriores (±5 puntos). Con menos de 4 notas no hay
     * con qué comparar.
     *
     * @param  array<int,float>  $notas  de la más antigua a la más reciente
     */
    private function tendencia(array $notas): string
    {
        if (count($notas) < 4) {
            return 'Sin datos suficientes';
        }

        $ultimas    = array_slice($notas, -3);
        $anteriores = array_slice($notas, -6, count($notas) >= 6 ? 3 : count($notas) - 3);
        $diff       = array_sum($ultimas) / count($ultimas) - array_sum($anteriores) / count($anteriores);
        $txt        = sprintf('%+.1f pts', $diff);

        return match (true) {
            $diff >= 5  => "Mejora ({$txt})",
            $diff <= -5 => "Empeora ({$txt})",
            default     => "Estable ({$txt})",
        };
    }

    /* =========================
     | Serialización
     ========================= */

    /**
     * @param  array<int,string>  $headers
     * @param  array<int,string>  $types
     * @param  iterable<int,array<int,mixed>>  $rows
     * @return array{title:string, headers:array<int,string>, types:array<int,string>, rows:iterable<int,array<int,mixed>>}
     */
    private function seccion(string $title, array $headers, array $types, iterable $rows): array
    {
        return compact('title', 'headers', 'types', 'rows');
    }

    /**
     * Secciones una tras otra: título, cabeceras, filas y una línea en blanco.
     *
     * @param  array{filename:string, sections:array<int,array<string,mixed>>}  $report
     */
    private function streamCsv(array $report): StreamedResponse
    {
        $filename = $report['filename'] . '.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            // BOM UTF-8: sin él Excel en Windows rompe las tildes de los nombres.
            fputs($out, "\xEF\xBB\xBF");

            foreach ($report['sections'] as $i => $section) {
                if ($i > 0) {
                    fputcsv($out, []);
                }
                fputcsv($out, [mb_strtoupper($section['title'])]);
                fputcsv($out, $section['headers']);

                foreach ($section['rows'] as $row) {
                    $celdas = [];
                    foreach ($row as $i => $v) {
                        $celdas[] = $this->celdaCsv($v, $section['types'][$i] ?? self::T_TEXT);
                    }
                    fputcsv($out, $celdas);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Una hoja por sección, con cabecera fija, filtro y anchos ajustados.
     *
     * @param  array{filename:string, sections:array<int,array<string,mixed>>}  $report
     */
    private function streamXlsx(array $report): StreamedResponse
    {
        $filename = $report['filename'] . '.xlsx';

        return response()->streamDownload(function () use ($report) {
            $book = new Spreadsheet();
            $book->removeSheetByIndex(0);

            foreach ($report['sections'] as $section) {
                $this->escribirHoja($book->createSheet(), $section);
            }
            $book->setActiveSheetIndex(0);

            (new XlsxWriter($book))->save('php://output');

            // Octane: el worker sobrevive a la petición, así que un libro sin
            // desconectar deja las hojas referenciándose entre sí y no se libera.
            $book->disconnectWorksheets();
            unset($book);
        }, $filename, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function escribirHoja(Worksheet $sheet, array $section): void
    {
        $sheet->setTitle($section['title']);
        $columnas = count($section['headers']);
        $anchos   = [];

        foreach ($section['headers'] as $i => $header) {
            $sheet->setCellValueExplicit([$i + 1, 1], $header, DataType::TYPE_STRING);
            $anchos[$i] = mb_strlen($header);
        }

        $cabecera = $sheet->getStyle([1, 1, $columnas, 1]);
        $cabecera->getFont()->setBold(true);
        $cabecera->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');

        $fila = 2;
        foreach ($section['rows'] as $row) {
            foreach ($row as $i => $valor) {
                $tipo = $section['types'][$i] ?? self::T_TEXT;
                $this->escribirCelda($sheet, $i + 1, $fila, $valor, $tipo);
                $anchos[$i] = max($anchos[$i] ?? 0, $tipo === self::T_DATETIME ? 19 : mb_strlen((string) $this->textoDe($valor)));
            }
            $fila++;
        }

        // Formatos por columna (una sola vez por rango, no por celda).
        if ($fila > 2) {
            foreach ($section['types'] as $i => $tipo) {
                $rango = $sheet->getStyle([$i + 1, 2, $i + 1, $fila - 1]);
                if ($tipo === self::T_PERCENT) {
                    $rango->getNumberFormat()->setFormatCode(self::XLSX_PERCENT_FORMAT);
                } elseif ($tipo === self::T_DATETIME) {
                    $rango->getNumberFormat()->setFormatCode(self::XLSX_DATE_FORMAT);
                } elseif (($anchos[$i] ?? 0) > self::XLSX_MAX_WIDTH) {
                    $rango->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                }
            }
            $sheet->setAutoFilter([1, 1, $columnas, $fila - 1]);
        }

        foreach ($anchos as $i => $ancho) {
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth(min(self::XLSX_MAX_WIDTH, max(8, $ancho + 2)));
        }

        $sheet->freezePane('A2');
    }

    /* =========================
     | Celdas
     ========================= */

    /** Texto de una celda, para medir el ancho de la columna. */
    private function textoDe(mixed $valor): string
    {
        return $valor instanceof \DateTimeInterface ? $valor->format('Y-m-d H:i:s') : (string) ($valor ?? '');
    }

    /**
     * El CSV no tiene tipos: todo sale como texto. Lo único que hay que hacer es
     * impedir que la hoja de cálculo que lo abra interprete una celda como
     * fórmula. Solo se toca el texto: los números ya llegan como `float` y un
     * negativo (`-3`) debe seguir siendo un número.
     */
    private function celdaCsv(mixed $valor, string $tipo): mixed
    {
        if ($valor instanceof \DateTimeInterface) {
            return Carbon::instance($valor)->utc()->format('Y-m-d H:i:s');
        }

        if ($tipo === self::T_DATETIME && is_string($valor) && $valor !== '') {
            return Carbon::parse($valor, 'UTC')->utc()->format('Y-m-d H:i:s');
        }

        if (!is_string($valor) || $valor === '') {
            return $valor;
        }

        return in_array($valor[0], self::PREFIJOS_DE_FORMULA, true) ? "'" . $valor : $valor;
    }

    /**
     * Cada celda con su tipo explícito. `setCellValue()` no vale: adivina el
     * tipo, y a todo texto que empiece por `=` lo guarda como **fórmula** —el
     * mismo agujero del CSV, pero dentro del fichero. `setCellValueExplicit()`
     * con `TYPE_STRING` lo deja como texto sin necesidad de apóstrofo.
     */
    private function escribirCelda(Worksheet $sheet, int $col, int $fila, mixed $valor, string $tipo): void
    {
        if ($valor === null || $valor === '') {
            return; // celda vacía: nada que escribir
        }

        if ($tipo === self::T_AUTO) {
            $tipo = is_int($valor) || is_float($valor) ? self::T_NUMBER : self::T_TEXT;
        }

        if ($tipo === self::T_NUMBER || $tipo === self::T_PERCENT) {
            $sheet->setCellValueExplicit([$col, $fila], (float) $valor, DataType::TYPE_NUMERIC);

            return;
        }

        if ($tipo === self::T_DATETIME) {
            $fecha = $valor instanceof \DateTimeInterface ? Carbon::instance($valor) : Carbon::parse((string) $valor, 'UTC');
            $sheet->setCellValueExplicit([$col, $fila], ExcelDate::PHPToExcel($fecha->utc()), DataType::TYPE_NUMERIC);

            return;
        }

        $sheet->setCellValueExplicit([$col, $fila], $this->textoDe($valor), DataType::TYPE_STRING);
    }
}
