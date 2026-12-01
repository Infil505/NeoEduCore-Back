<?php

namespace Tests\Feature\OpenApi;

use App\Support\OpenApi\EsquemaDeValidacion;
use Tests\TestCase;

/**
 * Las reglas de validación REALES de los controladores se convierten en el esquema del cuerpo de la petición.
 * Cada caso fija un comportamiento concreto; si alguien cambia una regla en el controlador, el documento cambia con ella.
 */
class EsquemaDeValidacionTest extends TestCase
{
    public function test_traduce_tipos_limites_y_obligatoriedad(): void
    {
        $e = EsquemaDeValidacion::aEsquema([
            'title'    => ['required', 'string', 'min:3', 'max:150'],
            'grade'    => ['required', 'integer', 'between:1,6'],
            'passed'   => ['nullable', 'boolean'],
            'owner_id' => ['required', 'uuid'],
            'estado'   => ['required', 'in:draft,published,active'],
        ]);

        $this->assertSame('object', $e['type']);
        $this->assertEqualsCanonicalizing(['title', 'grade', 'owner_id', 'estado'], $e['required']);
        $this->assertSame(['type' => 'string', 'minLength' => 3, 'maxLength' => 150], array_intersect_key($e['properties']['title'], array_flip(['type', 'minLength', 'maxLength'])));
        $this->assertSame(1, $e['properties']['grade']['minimum']);
        $this->assertSame(6, $e['properties']['grade']['maximum']);
        $this->assertSame('boolean', $e['properties']['passed']['type']);
        $this->assertTrue($e['properties']['passed']['nullable']);
        $this->assertSame('uuid', $e['properties']['owner_id']['format']);
        $this->assertSame(['draft', 'published', 'active'], $e['properties']['estado']['enum']);
        $this->assertNotContains('passed', $e['required'], 'un campo nullable sin required no es obligatorio');
    }

    public function test_los_limites_dependen_del_tipo_del_campo(): void
    {
        $e = EsquemaDeValidacion::aEsquema([
            'texto'  => ['string', 'max:10'],
            'numero' => ['integer', 'max:10'],
            'lista'  => ['array', 'max:10'],
        ]);

        $this->assertSame(10, $e['properties']['texto']['maxLength']);
        $this->assertSame(10, $e['properties']['numero']['maximum']);
        $this->assertSame(10, $e['properties']['lista']['maxItems']);
    }

    public function test_los_campos_con_comodin_son_listas_de_objetos(): void
    {
        $e = EsquemaDeValidacion::aEsquema([
            'answers'                         => ['present', 'array', 'max:300'],
            'answers.*.question_id'           => ['required', 'uuid'],
            'answers.*.selected_option_ids'   => ['nullable', 'array'],
            'answers.*.selected_option_ids.*' => ['integer'],
        ]);

        $respuestas = $e['properties']['answers'];
        $this->assertSame('array', $respuestas['type']);
        $this->assertSame(300, $respuestas['maxItems']);
        $this->assertContains('answers', $e['required'], '`present` obliga a enviar el campo');
        $this->assertSame('object', $respuestas['items']['type']);
        $this->assertSame(['question_id'], $respuestas['items']['required']);
        $this->assertSame('integer', $respuestas['items']['properties']['selected_option_ids']['items']['type']);
    }

    public function test_confirmed_agrega_el_campo_de_confirmacion_solo_si_el_campo_es_obligatorio(): void
    {
        $obligatorio = EsquemaDeValidacion::aEsquema(['password' => ['required', 'string', 'confirmed']]);
        $this->assertArrayHasKey('password_confirmation', $obligatorio['properties']);
        $this->assertContains('password_confirmation', $obligatorio['required']);

        $opcional = EsquemaDeValidacion::aEsquema(['password' => ['nullable', 'string', 'confirmed']]);
        $this->assertArrayHasKey('password_confirmation', $opcional['properties']);
        $this->assertNotContains('password_confirmation', $opcional['required'] ?? []);
    }

    public function test_lee_las_reglas_de_una_accion_real_del_controlador(): void
    {
        $e = EsquemaDeValidacion::desdeAccion('App\Http\Controllers\Exams\ExamAttemptController@saveDraft');

        $this->assertNotNull($e);
        $this->assertSame(300, $e['properties']['answers']['maxItems']);
        $this->assertSame(4000, $e['properties']['answers']['items']['properties']['answer_text']['maxLength']);
    }

    public function test_resuelve_los_limites_que_salen_de_la_configuracion(): void
    {
        config(['academic.grade_min' => 1, 'academic.grade_max' => 6]);

        $e = EsquemaDeValidacion::desdeAccion('App\Http\Controllers\Exams\ExamController@store');

        $this->assertSame(1, $e['properties']['grade']['minimum']);
        $this->assertSame(6, $e['properties']['grade']['maximum']);
    }

    public function test_una_contrasena_fuerte_declara_sus_exigencias(): void
    {
        $e = EsquemaDeValidacion::desdeAccion('App\Http\Controllers\Admin\InstitutionAdminController@resetPassword');

        $this->assertSame('password', $e['properties']['password']['format']);
        $this->assertSame(8, $e['properties']['password']['minLength']);
        $this->assertStringContainsString('mayúsculas', $e['properties']['password']['description']);
    }

    public function test_una_accion_sin_validacion_devuelve_null(): void
    {
        $this->assertNull(EsquemaDeValidacion::desdeAccion('App\Http\Controllers\AuthController@logout'));
    }

    public function test_una_clase_inexistente_no_rompe_el_documento(): void
    {
        $this->assertNull(EsquemaDeValidacion::desdeAccion('App\Http\Controllers\NoExiste@index'));
        $this->assertNull(EsquemaDeValidacion::desdeAccion('Closure'));
    }
}
