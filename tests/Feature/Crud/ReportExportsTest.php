<?php

namespace Tests\Feature\Crud;

use App\Models\Academic\Group;
use App\Models\Admin\Institution;
use App\Models\Admin\User;
use App\Models\Exams\Exam;
use App\Models\Exams\ExamAttempt;
use App\Models\Exams\Question;
use App\Models\Students\Student;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Traits\ApiAuth;

/**
 * Exportación de reportes a fichero: CSV y XLSX.
 *
 * Lo que se vigila aquí, más allá de que la descarga funcione:
 *
 *  1. **Que los dos formatos no diverjan.** Salen de la misma definición por
 *     secciones: cada sección del CSV es una hoja del XLSX, con el mismo título
 *     y las mismas cabeceras; el test las compara literalmente.
 *  2. **Que ninguna celda se convierta en fórmula.** Un nombre de alumno que
 *     empiece por `=` no debe ejecutarse al abrir el fichero. Es el agujero S4.
 *  3. **Que el XLSX lleve tipos reales**: la nota como número y la fecha como
 *     fecha, no como texto — si no, no se puede ordenar ni graficar en Excel.
 *  4. **Que el permiso sea el mismo que el del CSV**, no uno nuevo más laxo.
 *  5. **Que el reporte sirva para decidir, como el PDF**: cobertura, a quién
 *     atender y con qué temas, quién no presentó, preguntas y temas flojos.
 */
class ReportExportsTest extends TestCase
{
    use ApiAuth;

    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** Nombre hostil: al abrirlo en Excel, `=HYPERLINK(...)` se ejecutaría. */
    private const NOMBRE_HOSTIL = '=HYPERLINK("http://malo.example","clic")';

    /**
     * Los dos formatos salen de la misma definición: cada sección del CSV es una
     * hoja del XLSX, con el mismo título, en el mismo orden y con las mismas cabeceras.
     */
    public function test_el_xlsx_de_resultados_tiene_las_mismas_secciones_que_el_csv(): void
    {
        $institution = Institution::factory()->create();
        $teacher     = $this->signInTeacher(['institution_id' => $institution->id]);
        $exam        = $this->examOf($teacher, $institution);

        $this->attemptFor($institution, $exam, $this->makeStudent($institution), 8, 10);

        $xlsx = $this->get("/api/reports/exams/{$exam->id}/results.xlsx");
        $xlsx->assertOk();
        $this->assertStringContainsString(self::XLSX_MIME, $xlsx->headers->get('content-type'));

        $csv = $this->get("/api/reports/exams/{$exam->id}/results.csv");
        $csv->assertOk();

        $this->assertMismasSecciones($csv->streamedContent(), $xlsx->streamedContent());
        $this->assertSame(
            ['Resumen', 'Lectura', 'Estudiantes', 'Preguntas', 'Temas', 'Aulas', 'Distribución', 'Niveles', 'Intentos'],
            $this->libroDelXlsx($xlsx->streamedContent())->getSheetNames()
        );
    }

    public function test_el_xlsx_de_historial_tiene_las_mismas_secciones_que_el_csv(): void
    {
        $institution = Institution::factory()->create();
        $teacher     = $this->signInTeacher(['institution_id' => $institution->id]);
        $student     = $this->makeStudent($institution);
        $this->darAccesoDocenteA($teacher, $student->id, $institution->id);

        $this->attemptFor($institution, $this->examOf($teacher, $institution), $student, 8, 10);

        $xlsx = $this->get("/api/reports/students/{$student->id}/history.xlsx");
        $xlsx->assertOk();
        $this->assertStringContainsString(self::XLSX_MIME, $xlsx->headers->get('content-type'));

        $csv = $this->get("/api/reports/students/{$student->id}/history.csv");
        $csv->assertOk();

        $this->assertMismasSecciones($csv->streamedContent(), $xlsx->streamedContent());
        $this->assertSame(
            ['Resumen', 'Por materia', 'Dominio', 'Temas con errores', 'Preguntas falladas', 'Historial'],
            $this->libroDelXlsx($xlsx->streamedContent())->getSheetNames()
        );
    }

    /**
     * Las notas tienen que llegar como número y la fecha como fecha de Excel.
     * Si salieran como texto la descarga «funcionaría» igual, pero el docente no
     * podría ordenar por nota ni calcular un promedio sobre la columna.
     */
    public function test_el_xlsx_escribe_la_nota_como_numero_y_la_entrega_como_fecha(): void
    {
        $institution = Institution::factory()->create();
        $teacher     = $this->signInTeacher(['institution_id' => $institution->id]);
        $exam        = $this->examOf($teacher, $institution);

        $this->attemptFor($institution, $exam, $this->makeStudent($institution), 8, 10);

        $hoja = $this->libroDelXlsx(
            $this->get("/api/reports/exams/{$exam->id}/results.xlsx")->streamedContent()
        )->getSheetByName('Intentos');

        // C=Puntaje, D=Puntaje máximo, E=Nota (%), H=Entregado (fila 2)
        $this->assertSame(8.0, $hoja->getCell('C2')->getValue());
        $this->assertSame(10.0, $hoja->getCell('D2')->getValue());
        $this->assertSame(80.0, $hoja->getCell('E2')->getValue());

        $this->assertTrue(
            ExcelDate::isDateTime($hoja->getCell('H2')),
            'La fecha de entrega no quedó como fecha de Excel.'
        );
    }

    /**
     * S4. El mismo nombre hostil, por los dos formatos y por las dos tablas
     * donde aparece el nombre (Estudiantes e Intentos).
     *
     * XLSX: la celda debe quedar de tipo texto, nunca `TYPE_FORMULA`.
     * CSV:  el texto sale precedido de un apóstrofo, que es como la hoja de
     *       cálculo entiende «esto no es una fórmula».
     */
    public function test_un_nombre_que_empieza_por_igual_no_se_ejecuta_como_formula(): void
    {
        $institution = Institution::factory()->create();
        $teacher     = $this->signInTeacher(['institution_id' => $institution->id]);
        $exam        = $this->examOf($teacher, $institution);

        $student = $this->makeStudent($institution, ['full_name' => self::NOMBRE_HOSTIL]);
        $this->attemptFor($institution, $exam, $student, 8, 10);

        $libro = $this->libroDelXlsx(
            $this->get("/api/reports/exams/{$exam->id}/results.xlsx")->streamedContent()
        );

        foreach ([['Intentos', 'B2'], ['Estudiantes', 'A2']] as [$hoja, $ref]) {
            $celda = $libro->getSheetByName($hoja)->getCell($ref);
            $this->assertSame(DataType::TYPE_STRING, $celda->getDataType(), "El XLSX guardó el nombre como fórmula en «{$hoja}».");
            $this->assertSame(self::NOMBRE_HOSTIL, $celda->getValue());
        }

        $csv = $this->seccionesDelCsv($this->get("/api/reports/exams/{$exam->id}/results.csv")->streamedContent());
        $this->assertSame("'" . self::NOMBRE_HOSTIL, $csv['Intentos'][1][1], 'El CSV dejó el nombre sin neutralizar.');
        $this->assertSame("'" . self::NOMBRE_HOSTIL, $csv['Estudiantes'][1][0], 'El CSV dejó el nombre sin neutralizar.');
    }

    /** El título del examen recorre la otra rama (historial) y también sale en el resumen. */
    public function test_un_titulo_de_examen_hostil_tampoco_se_ejecuta(): void
    {
        $institution = Institution::factory()->create();
        $teacher     = $this->signInTeacher(['institution_id' => $institution->id]);
        $student     = $this->makeStudent($institution);
        $this->darAccesoDocenteA($teacher, $student->id, $institution->id);

        $exam = $this->examOf($teacher, $institution, ['title' => '=1+1']);
        $this->attemptFor($institution, $exam, $student, 5, 10);

        $hoja = $this->libroDelXlsx(
            $this->get("/api/reports/students/{$student->id}/history.xlsx")->streamedContent()
        )->getSheetByName('Historial');

        $this->assertSame(DataType::TYPE_STRING, $hoja->getCell('A2')->getDataType());
        $this->assertSame('=1+1', $hoja->getCell('A2')->getValue());

        $csv = $this->seccionesDelCsv($this->get("/api/reports/students/{$student->id}/history.csv")->streamedContent());
        $this->assertSame("'=1+1", $csv['Historial'][1][0]);

        // En el reporte del examen el título va en el resumen, como valor de texto.
        $resumen = $this->libroDelXlsx(
            $this->get("/api/reports/exams/{$exam->id}/results.xlsx")->streamedContent()
        )->getSheetByName('Resumen');
        $this->assertSame('Examen', $resumen->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $resumen->getCell('B2')->getDataType());
    }

    /**
     * Lo que el reporte tiene que decir para tomar decisiones, como el PDF:
     * cobertura, a quién atender (con sus temas flojos), quién no presentó,
     * qué pregunta salió peor y qué tema reforzar.
     */
    public function test_el_reporte_del_examen_lleva_lo_mismo_que_el_pdf(): void
    {
        $institution = Institution::factory()->create();
        $teacher     = $this->signInTeacher(['institution_id' => $institution->id]);
        $exam        = $this->examOf($teacher, $institution);
        $aula        = Group::factory()->create(['institution_id' => $institution->id, 'name' => 'Aula Norte']);
        DB::table('exam_targets')->insert(['institution_id' => $institution->id, 'exam_id' => $exam->id, 'group_id' => $aula->id]);

        $pregunta = Question::factory()->create([
            'institution_id' => $institution->id, 'exam_id' => $exam->id, 'question_type' => 'short_answer',
            'question_text' => 'Cuánto es 2,5 + 1,25', 'topic' => 'Decimales', 'order_index' => 1,
        ]);

        $flojo    = $this->makeStudent($institution, ['full_name' => 'Ana Floja']);
        $bueno    = $this->makeStudent($institution, ['full_name' => 'Beto Bueno']);
        $ausente  = $this->makeStudent($institution, ['full_name' => 'Ciro Ausente']);
        foreach ([$flojo, $bueno, $ausente] as $s) {
            $this->matricularEnGrupo($s->id, $aula->id, $institution->id);
        }

        foreach ([[$flojo, 4, false], [$bueno, 9, true]] as [$alumno, $nota, $acierta]) {
            $intento = ExamAttempt::factory()->submitted()->create([
                'institution_id' => $institution->id, 'exam_id' => $exam->id, 'student_user_id' => $alumno->id,
                'score' => $nota, 'max_score' => 10, 'grade_status' => 'graded',
            ]);
            DB::table('student_answers')->insert([
                'id' => (string) Str::uuid(), 'institution_id' => $institution->id, 'attempt_id' => $intento->id,
                'question_id' => $pregunta->id, 'answer_text' => $acierta ? '3,75' : '3,30', 'is_correct' => $acierta,
                'points_awarded' => $acierta ? 1 : 0, 'review_status' => 'auto_graded', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $libro = $this->libroDelXlsx($this->get("/api/reports/exams/{$exam->id}/results.xlsx")->streamedContent());

        $resumen = $this->tablaDe($libro, 'Resumen');
        $indicadores = array_column(array_slice($resumen, 1), 1, 0);
        $this->assertEquals(3, $indicadores['Estudiantes asignados']);
        $this->assertEquals(2, $indicadores['Presentaron']);
        $this->assertEquals(1, $indicadores['Sin presentar']);
        $this->assertEquals(1, $indicadores['Estudiantes por debajo del mínimo']);

        // Estudiantes: el más flojo arriba, quien no presentó al final.
        $estudiantes = $this->tablaDe($libro, 'Estudiantes');
        $cab = array_flip($estudiantes[0]);
        $this->assertSame('Ana Floja', $estudiantes[1][$cab['Estudiante']]);
        $this->assertSame('Aula Norte', $estudiantes[1][$cab['Aula']]);
        $this->assertSame('No', $estudiantes[1][$cab['Aprobado']]);
        $this->assertSame('Requiere apoyo', $estudiantes[1][$cab['Nivel']]);
        $this->assertSame('Decimales', $estudiantes[1][$cab['Temas donde más falló']]);
        $this->assertSame('Seguimiento individual: Decimales', $estudiantes[1][$cab['Acción sugerida']]);
        $this->assertSame('Beto Bueno', $estudiantes[2][$cab['Estudiante']]);
        $this->assertSame('Sí', $estudiantes[2][$cab['Aprobado']]);
        $this->assertSame('Ciro Ausente', $estudiantes[3][$cab['Estudiante']]);
        $this->assertSame('No presentó', $estudiantes[3][$cab['Estado']]);
        $this->assertSame('Programar recuperación', $estudiantes[3][$cab['Acción sugerida']]);

        $preguntas = $this->tablaDe($libro, 'Preguntas');
        $cab = array_flip($preguntas[0]);
        $this->assertSame('Cuánto es 2,5 + 1,25', $preguntas[1][$cab['Pregunta']]);
        $this->assertEquals(50, $preguntas[1][$cab['Acierto (%)']]);

        $temas = $this->tablaDe($libro, 'Temas');
        $this->assertSame(['Decimales', 'Sí'], [$temas[1][0], $temas[1][5]]);

        $aulas = $this->tablaDe($libro, 'Aulas');
        $this->assertSame('Aula Norte', $aulas[1][0]);
        $this->assertEquals([3, 2, 1, 65], array_slice($aulas[1], 1, 4));

        // La lectura del grupo (calculada: exportar nunca llama a la IA).
        $lectura = array_column(array_slice($this->tablaDe($libro, 'Lectura'), 1), 0);
        $this->assertContains('Resumen', $lectura);
        $this->assertContains('Acción sugerida', $lectura);
    }

    /** El XLSX no puede ser una puerta más ancha que el CSV. */
    public function test_el_docente_ajeno_al_examen_recibe_403_en_el_xlsx(): void
    {
        $institution = Institution::factory()->create();
        $otro        = User::factory()->teacher()->create(['institution_id' => $institution->id]);
        $exam        = $this->examOf($otro, $institution);

        $this->signInTeacher(['institution_id' => $institution->id]);

        $this->get("/api/reports/exams/{$exam->id}/results.xlsx")->assertStatus(403);
    }

    public function test_el_docente_no_asignado_recibe_403_en_el_historial_xlsx(): void
    {
        $institution = Institution::factory()->create();
        $this->signInTeacher(['institution_id' => $institution->id]);

        $student = $this->makeStudent($institution);

        $this->get("/api/reports/students/{$student->id}/history.xlsx")->assertStatus(403);
    }

    /* =========================
     | Apoyo
     ========================= */

    private function makeStudent(Institution $institution, array $overrides = []): User
    {
        $user = User::factory()->student()->create(array_merge([
            'institution_id' => $institution->id,
        ], $overrides));

        Student::factory()->create([
            'user_id'        => $user->id,
            'institution_id' => $institution->id,
        ]);

        return $user;
    }

    private function examOf(User $teacher, Institution $institution, array $overrides = []): Exam
    {
        return Exam::factory()->create(array_merge([
            'institution_id'        => $institution->id,
            'created_by_teacher_id' => $teacher->id,
        ], $overrides));
    }

    private function attemptFor(Institution $institution, Exam $exam, User $student, float $score, float $max): void
    {
        ExamAttempt::factory()->submitted()->create([
            'institution_id'  => $institution->id,
            'exam_id'         => $exam->id,
            'student_user_id' => $student->id,
            'score'           => $score,
            'max_score'       => $max,
        ]);
    }

    /**
     * El CSV por secciones: `[título => filas]`, donde la fila 0 son las cabeceras.
     * El título va en mayúsculas en su propia línea; se devuelve con la grafía de la hoja.
     *
     * @return array<string,array<int,array<int,string>>>
     */
    private function seccionesDelCsv(string $contenido): array
    {
        $titulos = ['RESUMEN' => 'Resumen', 'LECTURA' => 'Lectura', 'ESTUDIANTES' => 'Estudiantes', 'PREGUNTAS' => 'Preguntas',
            'TEMAS' => 'Temas', 'AULAS' => 'Aulas', 'DISTRIBUCIÓN' => 'Distribución', 'NIVELES' => 'Niveles', 'INTENTOS' => 'Intentos',
            'POR MATERIA' => 'Por materia', 'DOMINIO' => 'Dominio', 'TEMAS CON ERRORES' => 'Temas con errores',
            'PREGUNTAS FALLADAS' => 'Preguntas falladas', 'HISTORIAL' => 'Historial'];

        $f = fopen('php://memory', 'r+');
        fwrite($f, ltrim($contenido, "\xEF\xBB\xBF"));
        rewind($f);

        $secciones = [];
        $actual    = null;
        $nueva     = true;
        while (($fila = fgetcsv($f)) !== false) {
            if ($fila === [null]) {   // línea en blanco: fin de sección
                $nueva = true;
                continue;
            }
            if ($nueva) {
                $this->assertArrayHasKey($fila[0], $titulos, "Título de sección inesperado en el CSV: {$fila[0]}");
                $actual = $titulos[$fila[0]];
                $secciones[$actual] = [];
                $nueva = false;
                continue;
            }
            $secciones[$actual][] = $fila;
        }
        fclose($f);

        return $secciones;
    }

    private function assertMismasSecciones(string $csv, string $xlsx): void
    {
        $secciones = $this->seccionesDelCsv($csv);
        $libro     = $this->libroDelXlsx($xlsx);

        $this->assertSame(array_keys($secciones), $libro->getSheetNames(), 'El XLSX y el CSV dejaron de tener las mismas secciones.');

        foreach ($secciones as $titulo => $filas) {
            $this->assertSame($filas[0], $this->tablaDe($libro, $titulo)[0], "Cabeceras distintas en «{$titulo}».");
        }
    }

    /** @return array<int,array<int,mixed>> */
    private function tablaDe(Spreadsheet $libro, string $hoja): array
    {
        return $libro->getSheetByName($hoja)->toArray(null, true, false, false);
    }

    private function libroDelXlsx(string $binario): Spreadsheet
    {
        $ruta = tempnam(sys_get_temp_dir(), 'neoedu_') . '.xlsx';
        file_put_contents($ruta, $binario);

        $book = IOFactory::load($ruta);
        @unlink($ruta);

        return $book;
    }
}
