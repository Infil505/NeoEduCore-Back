<?php

namespace Tests\Feature\OpenApi;

use App\Support\OpenApi\CapturaDeRespuestas;
use App\Support\OpenApi\EsquemaDeEjemplo;
use Tests\TestCase;

class EsquemaDeEjemploTest extends TestCase
{
    public function test_deduce_tipos_y_formatos_de_un_ejemplo_real(): void
    {
        $e = EsquemaDeEjemplo::desde([
            'id'         => 'b4e12bcd-ea8c-47c9-a990-b5b276657a90',
            'email'      => 'ana@escuela.ed.cr',
            'created_at' => '2026-11-24T01:54:48.000000Z',
            'dia'        => '2026-11-24',
            'nota'       => 7.5,
            'puntos'     => 8,
            'activo'     => true,
            'enlace'     => 'https://youtu.be/abc',
            'detalle'    => null,
        ]);

        $p = $e['properties'];
        $this->assertSame(['type' => 'string', 'format' => 'uuid'], $p['id']);
        $this->assertSame('email', $p['email']['format']);
        $this->assertSame('date-time', $p['created_at']['format']);
        $this->assertSame('date', $p['dia']['format']);
        $this->assertSame('number', $p['nota']['type']);
        $this->assertSame('integer', $p['puntos']['type']);
        $this->assertSame('boolean', $p['activo']['type']);
        $this->assertSame('uri', $p['enlace']['format']);
        $this->assertSame(['nullable' => true], $p['detalle'], 'un null no dice de qué tipo sería con valor');
    }

    public function test_una_lista_une_las_propiedades_de_todos_sus_elementos(): void
    {
        $e = EsquemaDeEjemplo::desde([['id' => 1, 'a' => 'x'], ['id' => 2, 'b' => 'y']]);

        $this->assertSame('array', $e['type']);
        $this->assertEqualsCanonicalizing(['id', 'a', 'b'], array_keys($e['items']['properties']));
    }

    public function test_si_un_elemento_trae_null_y_otro_un_valor_queda_nullable_con_tipo(): void
    {
        $e = EsquemaDeEjemplo::desde([['video' => null], ['video' => 'https://youtu.be/abc']]);

        $video = $e['items']['properties']['video'];
        $this->assertSame('string', $video['type']);
        $this->assertTrue($video['nullable']);
    }

    public function test_una_lista_vacia_es_un_array_de_elementos_sin_forma_conocida(): void
    {
        $e = EsquemaDeEjemplo::desde([]);

        $this->assertSame('array', $e['type']);
        $this->assertEquals(new \stdClass(), $e['items']);
    }

    public function test_el_ejemplo_guardado_se_acorta_y_no_lleva_tokens(): void
    {
        $largo = str_repeat('a', 500);
        $r = CapturaDeRespuestas::reducir([
            'token' => 'secreto-real-123',
            'user'  => ['id' => 1],
            'items' => [['n' => 1], ['n' => 2], ['n' => 3], ['n' => 4]],
            'texto' => $largo,
        ]);

        $this->assertSame('<token>', $r['token'], 'ningún token real puede acabar en la documentación');
        $this->assertCount(2, $r['items'], 'una lista se resume a dos elementos');
        $this->assertSame(241, mb_strlen($r['texto']));
        $this->assertSame(['id' => 1], $r['user']);
    }
}
