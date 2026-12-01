<?php

namespace App\Support\OpenApi;

/**
 * Deduce un esquema OpenAPI a partir de un JSON de ejemplo real (la respuesta capturada de un endpoint).
 *
 * El esquema no es una promesa más allá del ejemplo: describe la forma que el servidor devolvió (campos, tipos, formatos
 * y anidamiento). Un campo que en el ejemplo vino `null` se documenta como «admite null» sin tipo, porque el ejemplo no
 * dice de qué tipo sería cuando tiene valor.
 */
final class EsquemaDeEjemplo
{
    /** @return array<string,mixed> */
    public static function desde(mixed $valor): array
    {
        if ($valor === null) {
            return ['nullable' => true];
        }

        if (is_bool($valor)) {
            return ['type' => 'boolean'];
        }

        if (is_int($valor)) {
            return ['type' => 'integer'];
        }

        if (is_float($valor)) {
            return ['type' => 'number'];
        }

        if (is_string($valor)) {
            return self::cadena($valor);
        }

        if (is_array($valor) && array_is_list($valor)) {
            $items = [];
            foreach ($valor as $elemento) {
                $items = $items === [] ? self::desde($elemento) : self::fusionar($items, self::desde($elemento));
            }

            return ['type' => 'array', 'items' => $items === [] ? new \stdClass() : $items];
        }

        $propiedades = [];
        foreach ((array) $valor as $clave => $v) {
            $propiedades[(string) $clave] = self::desde($v);
        }

        return $propiedades === []
            ? ['type' => 'object']
            : ['type' => 'object', 'properties' => $propiedades];
    }

    /** @return array<string,mixed> */
    private static function cadena(string $v): array
    {
        $e = ['type' => 'string'];

        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $v)) {
            $e['format'] = 'uuid';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}/', $v)) {
            $e['format'] = 'date-time';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            $e['format'] = 'date';
        } elseif (filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $e['format'] = 'email';
        } elseif (preg_match('#^https?://\S+$#', $v)) {
            $e['format'] = 'uri';
        }

        return $e;
    }

    /**
     * Une dos esquemas del mismo sitio (dos elementos de una lista): propiedades de ambos, y si uno admitía null y el otro
     * traía un tipo, se queda el tipo y se marca `nullable`.
     *
     * @param  array<string,mixed>  $a
     * @param  array<string,mixed>  $b
     * @return array<string,mixed>
     */
    private static function fusionar(array $a, array $b): array
    {
        if (! isset($a['type']) && isset($b['type'])) {
            return $b + ['nullable' => true];
        }

        if (isset($a['type']) && ! isset($b['type'])) {
            return $a + ['nullable' => true];
        }

        if (($a['type'] ?? null) === 'object' && ($b['type'] ?? null) === 'object') {
            $props = $a['properties'] ?? [];
            foreach ($b['properties'] ?? [] as $k => $esquema) {
                $props[$k] = isset($props[$k]) ? self::fusionar($props[$k], $esquema) : $esquema;
            }

            return $props === [] ? $a : ['type' => 'object', 'properties' => $props];
        }

        if (($a['type'] ?? null) === 'array' && ($b['type'] ?? null) === 'array') {
            $items = (array) ($a['items'] ?? []);
            $otros = (array) ($b['items'] ?? []);

            return ['type' => 'array', 'items' => $items === [] ? ($otros ?: new \stdClass()) : ($otros === [] ? $items : self::fusionar($items, $otros))];
        }

        // Entero y decimal en el mismo sitio: es un número.
        if (in_array($a['type'] ?? null, ['integer', 'number'], true) && in_array($b['type'] ?? null, ['integer', 'number'], true)) {
            return ['type' => 'number'];
        }

        return $a;
    }
}
