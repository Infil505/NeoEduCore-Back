<?php

namespace App\Console\Commands;

use App\Support\OpenApi\CapturaDeRespuestas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Captura la respuesta real de cada endpoint y la guarda en `resources/openapi/respuestas.json`, de donde
 * `openapi:generate` la toma para documentar «cómo es la respuesta». No toca la base: cada llamada se revierte.
 *
 *     php artisan db:seed --class=TallerAulaSeeder --force   # base LOCAL con datos
 *     php artisan openapi:capturar
 *     php artisan openapi:generate
 */
class OpenApiCapturar extends Command
{
    protected $signature = 'openapi:capturar
                            {--forzar : Permite correr contra un host que no es local (NO usar con producción)}
                            {--path= : Archivo de salida alternativo}';

    protected $description = 'Ejecuta cada endpoint contra la base LOCAL (sin guardar nada) y captura sus respuestas reales para el OpenAPI';

    public function handle(): int
    {
        $host = (string) config('database.connections.' . config('database.default') . '.host');

        if (! $this->option('forzar') && ! in_array($host, ['localhost', '127.0.0.1', '::1', 'db', 'host.docker.internal'], true)) {
            $this->error("Rechazado: la base está en «{$host}», que no es local. Este comando ejecuta todos los endpoints (en transacciones que se revierten, pero aun así).");
            $this->line('Apunta DB_HOST a una base local con datos (p. ej. tras `db:seed --class=TallerAulaSeeder`).');

            return self::FAILURE;
        }

        if (app()->isProduction()) {
            $this->error('Rechazado: APP_ENV=production.');

            return self::FAILURE;
        }

        $this->info('Base: ' . $host . ' / ' . DB::connection()->getDatabaseName());

        $captura = new CapturaDeRespuestas();
        $total = 0;
        $resultado = $captura->ejecutar(function (string $clave) use (&$total) {
            $total++;
            if ($total % 25 === 0) {
                $this->line("  … {$total} endpoints");
            }
        });

        foreach ($captura->avisos as $aviso) {
            $this->warn($aviso);
        }

        $salida = $this->option('path') ?: resource_path('openapi/respuestas.json');
        if (! is_dir(dirname($salida))) {
            mkdir(dirname($salida), 0755, true);
        }

        file_put_contents($salida, json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

        $sinExito = array_keys(array_filter($resultado, fn ($c) => ! array_filter(array_keys($c), fn ($s) => (int) $s >= 200 && (int) $s < 300)));
        $this->info('Capturados ' . count($resultado) . " endpoints ({$total} recorridos). Archivo: {$salida}");

        if ($sinExito) {
            $this->warn(count($sinExito) . ' endpoints sin respuesta 2xx capturada (necesitan datos o un ejemplo manual):');
            foreach ($sinExito as $k) {
                $this->line('  - ' . $k . ' → ' . implode(',', array_keys($resultado[$k])));
            }
        }

        return self::SUCCESS;
    }
}
