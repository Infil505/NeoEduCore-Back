<?php

namespace Tests\Feature\OpenApi;

use App\Support\ApiSpec;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * El OpenAPI generado tiene que describir la API REAL: todas las rutas, con resumen, cuerpo tipado y respuestas con
 * ejemplo, y sin filtrar nada que no deba salir en un documento que se publica.
 */
class DocumentoOpenApiTest extends TestCase
{
    private array $doc;

    protected function setUp(): void
    {
        parent::setUp();

        $ruta = sys_get_temp_dir() . '/api-docs-' . uniqid() . '.json';
        Artisan::call('openapi:generate', ['--path' => $ruta]);
        $this->doc = json_decode((string) file_get_contents($ruta), true);
        @unlink($ruta);
    }

    /** @return array<string,array<string,mixed>> «METODO uri» → operación */
    private function operaciones(): array
    {
        $ops = [];
        foreach ($this->doc['paths'] as $path => $metodos) {
            foreach ($metodos as $metodo => $op) {
                $ops[strtoupper($metodo) . ' ' . ltrim($path, '/')] = $op;
            }
        }

        return $ops;
    }

    /** @return array<int,string> */
    private function rutasDeLaApi(): array
    {
        $claves = [];
        foreach (Route::getRoutes()->getRoutes() as $r) {
            /** @var RouteInstance $r */
            if (str_starts_with($r->uri(), 'api/') && ! in_array($r->uri(), ApiSpec::skippedUris(), true)) {
                $claves[] = strtoupper(ApiSpec::pickMethod(implode('|', $r->methods()))) . ' ' . $r->uri();
            }
        }

        return $claves;
    }

    public function test_documenta_exactamente_las_rutas_de_la_api(): void
    {
        $ops = array_keys($this->operaciones());
        $rutas = $this->rutasDeLaApi();

        $this->assertEqualsCanonicalizing($rutas, $ops, 'el documento debe coincidir con route:list, ni de más ni de menos');
    }

    public function test_el_endpoint_de_autenticacion_del_websocket_se_documenta_por_post(): void
    {
        $this->assertArrayHasKey('POST api/broadcasting/auth', $this->operaciones());
    }

    public function test_cada_endpoint_tiene_un_resumen_en_espanol_y_no_el_generico(): void
    {
        foreach ($this->operaciones() as $clave => $op) {
            $this->assertNotEmpty($op['summary'], "{$clave} sin resumen");
            $this->assertDoesNotMatchRegularExpression('/\([A-Za-z]+Controller\)$/', $op['summary'], "{$clave} muestra el resumen genérico del controlador");
        }
    }

    public function test_cada_ruta_tiene_su_linea_en_el_archivo_de_resumenes_y_no_sobran(): void
    {
        $resumenes = require resource_path('openapi/resumenes.php');

        $this->assertSame([], array_values(array_diff($this->rutasDeLaApi(), array_keys($resumenes))), 'rutas sin resumen en resources/openapi/resumenes.php');
        $this->assertSame([], array_values(array_diff(array_keys($resumenes), $this->rutasDeLaApi())), 'resúmenes de rutas que ya no existen');
    }

    public function test_los_endpoints_que_validan_campos_declaran_un_cuerpo_tipado(): void
    {
        $sinCuerpo = [];
        foreach ($this->operaciones() as $clave => $op) {
            if (! in_array(explode(' ', $clave)[0], ['POST', 'PUT', 'PATCH'], true)) {
                continue;
            }

            $contenido = $op['requestBody']['content'] ?? [];
            $esquema = $contenido['application/json']['schema'] ?? $contenido['multipart/form-data']['schema'] ?? null;

            if ($esquema === null) {
                $sinCuerpo[] = $clave;
                continue;
            }

            $this->assertArrayHasKey('properties', $esquema, "{$clave}: el cuerpo no declara campos");
        }

        // Los que no tienen cuerpo son acciones sin campos: se verifica que de verdad no validan nada.
        foreach ($sinCuerpo as $clave) {
            [$metodo, $uri] = explode(' ', $clave, 2);
            $ruta = collect(Route::getRoutes()->getRoutes())->first(fn ($r) => $r->uri() === $uri);
            $this->assertNull(
                \App\Support\OpenApi\EsquemaDeValidacion::desdeAccion($ruta->getActionName()),
                "{$clave} valida campos pero no aparece su cuerpo en el documento"
            );
        }
    }

    public function test_las_respuestas_exitosas_traen_ejemplo_y_esquema(): void
    {
        $sin = [];
        foreach ($this->operaciones() as $clave => $op) {
            $exitos = array_filter($op['responses'], fn ($v, $codigo) => str_starts_with((string) $codigo, '2'), ARRAY_FILTER_USE_BOTH);

            foreach ($exitos as $codigo => $r) {
                // 204 no tiene cuerpo por definición.
                if ((string) $codigo !== '204' && empty($r['content'])) {
                    $sin[] = "{$clave} → {$codigo}";
                }
            }
        }

        $this->assertSame([], $sin, 'respuestas 2xx sin ejemplo (ejecuta `php artisan openapi:capturar` y vuelve a generar)');
    }

    public function test_los_errores_de_validacion_muestran_la_forma_real_de_laravel(): void
    {
        $ejemplo = $this->operaciones()['POST api/exams']['responses']['422']['content']['application/json']['example'];

        $this->assertArrayHasKey('message', $ejemplo);
        $this->assertArrayHasKey('errors', $ejemplo);
        $this->assertNotEmpty($ejemplo['errors']);
    }

    public function test_los_endpoints_publicos_no_exigen_token_y_los_demas_si(): void
    {
        $publicos = ['GET api/ping', 'POST api/auth/login', 'POST api/password/forgot', 'POST api/password/verify', 'POST api/password/reset'];

        foreach ($this->operaciones() as $clave => $op) {
            in_array($clave, $publicos, true)
                ? $this->assertArrayNotHasKey('security', $op, "{$clave} es público")
                : $this->assertArrayHasKey('security', $op, "{$clave} exige token");
        }
    }

    public function test_el_documento_no_filtra_rutas_de_archivos_trazas_ni_secretos(): void
    {
        $texto = json_encode($this->doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->assertDoesNotMatchRegularExpression('#[A-Za-z]:\\\\\\\\Users|/home/|vendor[\\\\/]laravel#i', $texto, 'ruta de archivo del servidor en un ejemplo');
        $this->assertStringNotContainsString('"trace"', $texto);
        $this->assertStringNotContainsString('"exception"', $texto);
        $this->assertDoesNotMatchRegularExpression('/\$2y\$\d{2}\$/', $texto, 'hash de contraseña');
        $this->assertDoesNotMatchRegularExpression('/sk-[A-Za-z0-9]{20,}/', $texto, 'clave de OpenAI');
        $this->assertDoesNotMatchRegularExpression('/\d+\|[A-Za-z0-9]{30,}/', $texto, 'token de Sanctum');
    }

    public function test_los_campos_de_la_query_de_los_get_se_documentan_como_parametros(): void
    {
        $parametros = $this->operaciones()['GET api/reports/students/{student_user_id}/failed-questions']['parameters'];
        $query = array_values(array_filter($parametros, fn ($p) => $p['in'] === 'query'));

        $this->assertSame('limit', $query[0]['name']);
        $this->assertSame('integer', $query[0]['schema']['type']);
    }
}
