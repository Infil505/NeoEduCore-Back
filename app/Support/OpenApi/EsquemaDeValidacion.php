<?php

namespace App\Support\OpenApi;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use ReflectionClass;

/**
 * Convierte las reglas de validación REALES de un controlador en un esquema OpenAPI.
 *
 * Por qué se lee el código y no se duplican las reglas a mano: las reglas viven en `$request->validate([...])`
 * dentro de cada acción, y cualquier copia aparte se desincroniza en cuanto alguien cambia un `max:`. Aquí se
 * parsea el controlador (php-parser, ya presente por psysh/tinker), se localiza la llamada a `validate()` /
 * `Validator::make()` de la acción y cada regla se traduce a tipo, formato, límites, enumeración y obligatoriedad.
 *
 * Alcance: reglas escritas como literales en la propia acción. Lo que no se puede resolver sin ejecutar (una regla
 * calculada en otro método, un closure) no se inventa: queda dicho en la descripción del campo.
 */
final class EsquemaDeValidacion
{
    /** @var array<string,array<int,Node>> */
    private static array $arboles = [];

    /**
     * @param  string  $accion  `Clase@metodo`
     * @return array{type:string,properties:array<string,mixed>,required?:array<int,string>}|null  null si la acción no valida nada
     */
    public static function desdeAccion(string $accion): ?array
    {
        if (! str_contains($accion, '@')) {
            return null;
        }

        [$clase, $metodo] = explode('@', $accion);

        if (! class_exists($clase)) {
            return null;
        }

        $archivo = (new ReflectionClass($clase))->getFileName();
        if (! $archivo || ! is_file($archivo)) {
            return null;
        }

        $reglas = self::reglasDe($archivo, $clase, $metodo);

        return $reglas === [] ? null : self::aEsquema($reglas);
    }

    /**
     * Reglas de un texto de validación ya partido en campo → lista de reglas (útil y probable en tests).
     *
     * @param  array<string,array<int,string>>  $reglas  campo → reglas (texto) o `@expr:código` para expresiones PHP
     */
    public static function aEsquema(array $reglas): array
    {
        $raiz = ['hijos' => [], 'reglas' => null];

        foreach ($reglas as $campo => $lista) {
            $nodo = &$raiz;
            foreach (explode('.', (string) $campo) as $parte) {
                $nodo['hijos'][$parte] ??= ['hijos' => [], 'reglas' => null];
                $nodo = &$nodo['hijos'][$parte];
            }
            $nodo['reglas'] = $lista;
            unset($nodo);
        }

        $objeto = self::objeto($raiz['hijos']);
        $extra = self::confirmaciones($objeto);

        return $extra;
    }

    /** @param array<string,array{hijos:array,reglas:?array}> $hijos */
    private static function objeto(array $hijos): array
    {
        $propiedades = [];
        $requeridos = [];

        foreach ($hijos as $nombre => $nodo) {
            if ($nombre === '*') {
                continue;
            }

            [$esquema, $obligatorio] = self::campo($nodo);
            $propiedades[$nombre] = $esquema;

            if ($obligatorio) {
                $requeridos[] = $nombre;
            }
        }

        $objeto = ['type' => 'object', 'properties' => $propiedades];
        if ($requeridos !== []) {
            $objeto['required'] = $requeridos;
        }

        return $objeto;
    }

    /** @return array{0:array<string,mixed>,1:bool} esquema y si es obligatorio */
    private static function campo(array $nodo): array
    {
        $esquema = ['type' => 'string'];
        $obligatorio = false;
        $notas = [];
        $crudas = [];

        foreach ($nodo['reglas'] ?? [] as $regla) {
            $crudas[] = $regla;
            self::aplicar($esquema, $obligatorio, $notas, $regla);
        }

        $hijos = $nodo['hijos'];

        if (isset($hijos['*'])) {
            $esquema['type'] = 'array';
            $elemento = $hijos['*'];

            if ($elemento['hijos'] !== []) {
                $esquema['items'] = self::objeto($elemento['hijos']);
            } else {
                [$items] = self::campo(['hijos' => [], 'reglas' => $elemento['reglas']]);
                unset($items['description']);
                $esquema['items'] = $items;
            }
            unset($hijos['*']);
        }

        if ($hijos !== []) {
            // Sin `*`: es un objeto con campos anidados (p. ej. `settings.timezone`).
            $esquema = array_merge($esquema, self::objeto($hijos), ['type' => 'object']);
        }

        if ($notas !== []) {
            $esquema['description'] = implode(' ', array_unique($notas));
        }

        if ($crudas !== []) {
            $esquema['x-reglas'] = implode('|', array_map(fn ($r) => str_starts_with($r, '@expr:') ? substr($r, 6) : $r, $crudas));
        }

        return [$esquema, $obligatorio];
    }

    private static function aplicar(array &$e, bool &$obligatorio, array &$notas, string $regla): void
    {
        if (str_starts_with($regla, '@expr:')) {
            self::aplicarExpresion($e, $notas, substr($regla, 6));

            return;
        }

        [$nombre, $arg] = array_pad(explode(':', $regla, 2), 2, null);
        $nombre = strtolower($nombre);
        $args = $arg === null ? [] : explode(',', $arg);

        switch ($nombre) {
            case 'required':
                $obligatorio = true;
                break;
            case 'present':
                $obligatorio = true;
                $notas[] = 'Debe enviarse aunque esté vacío.';
                break;
            case 'nullable':
                $e['nullable'] = true;
                break;
            case 'sometimes':
                $notas[] = 'Solo se valida si se envía.';
                break;
            case 'string':
                $e['type'] = 'string';
                break;
            case 'integer':
            case 'int':
                $e['type'] = 'integer';
                break;
            case 'numeric':
            case 'decimal':
                $e['type'] = 'number';
                break;
            case 'boolean':
            case 'bool':
                $e['type'] = 'boolean';
                break;
            case 'array':
                $e['type'] = 'array';
                $e['items'] ??= ['type' => 'string'];
                break;
            case 'uuid':
                $e['type'] = 'string';
                $e['format'] = 'uuid';
                break;
            case 'email':
                $e['format'] = 'email';
                break;
            case 'url':
                $e['format'] = 'uri';
                break;
            case 'date':
                $e['format'] = 'date-time';
                $notas[] = 'Fecha (ISO 8601).';
                break;
            case 'date_format':
                $e['format'] = 'date-time';
                $notas[] = 'Formato de fecha: `' . ($arg ?? '') . '`.';
                break;
            case 'file':
            case 'image':
                $e['type'] = 'string';
                $e['format'] = 'binary';
                break;
            case 'in':
                $e['enum'] = array_map([self::class, 'escalar'], $args);
                break;
            case 'min':
                self::limite($e, 'min', $args[0] ?? null);
                break;
            case 'max':
                self::limite($e, 'max', $args[0] ?? null);
                break;
            case 'size':
                self::limite($e, 'min', $args[0] ?? null);
                self::limite($e, 'max', $args[0] ?? null);
                break;
            case 'between':
                self::limite($e, 'min', $args[0] ?? null);
                self::limite($e, 'max', $args[1] ?? null);
                break;
            case 'confirmed':
                $notas[] = 'Requiere el campo `<nombre>_confirmation` con el mismo valor.';
                $e['x-confirmed'] = true;
                break;
            case 'exists':
                $notas[] = 'Debe existir en `' . ($args[0] ?? '?') . '`' . (isset($args[1]) ? " (`{$args[1]}`)" : '') . '.';
                break;
            case 'unique':
                $notas[] = 'Debe ser único en `' . ($args[0] ?? '?') . '`.';
                break;
            case 'regex':
                $notas[] = 'Debe cumplir el patrón `' . ($arg ?? '') . '`.';
                break;
            case 'after':
            case 'after_or_equal':
            case 'before':
            case 'before_or_equal':
                $notas[] = "Fecha {$nombre} `" . ($arg ?? '') . '`.';
                break;
            case 'mimes':
                $notas[] = 'Tipos permitidos: ' . ($arg ?? '') . '.';
                break;
            case 'bail':
                break;
            default:
                if (str_starts_with($nombre, 'required_')) {
                    $notas[] = "Obligatorio según otros campos (`{$regla}`).";
                } elseif ($nombre !== '') {
                    $notas[] = "Regla `{$regla}`.";
                }
        }
    }

    /** Reglas que no son texto: `Rule::in([...])`, `Password::min(8)`, `Rule::enum(X::class)`, closures… */
    private static function aplicarExpresion(array &$e, array &$notas, string $codigo): void
    {
        if (preg_match('/^\\\\?Illuminate\\\\Validation\\\\Rule::in\((.*)\)$/s', $codigo, $m) || preg_match('/^\\\\?Rule::in\((.*)\)$/s', $codigo, $m)) {
            $valores = self::literalesDeLista($m[1]);
            if ($valores !== []) {
                $e['enum'] = $valores;
            }

            return;
        }

        if (preg_match('/Rule::enum\(\\\\?([\w\\\\]+)::class\)/', $codigo, $m) && enum_exists($m[1])) {
            $e['type'] = 'string';
            $e['enum'] = array_map(fn ($c) => $c->value ?? $c->name, $m[1]::cases());

            return;
        }

        if (preg_match('/Password::min\((\d+)\)/', $codigo, $m)) {
            $e['type'] = 'string';
            $e['format'] = 'password';
            $e['minLength'] = (int) $m[1];
            $partes = ['mínimo ' . $m[1] . ' caracteres'];
            str_contains($codigo, 'mixedCase') && $partes[] = 'mayúsculas y minúsculas';
            str_contains($codigo, 'numbers') && $partes[] = 'al menos un número';
            str_contains($codigo, 'symbols') && $partes[] = 'al menos un símbolo';
            $notas[] = 'Contraseña: ' . implode(', ', $partes) . '.';

            return;
        }

        if (preg_match('/Rule::(exists|unique)\(([^)]*)\)/', $codigo, $m)) {
            $notas[] = ($m[1] === 'exists' ? 'Debe existir' : 'Debe ser único') . ' en ' . trim(str_replace(["'", '"'], '`', $m[2])) . ' (acotado a la institución).';

            return;
        }

        if (str_starts_with($codigo, 'function') || str_starts_with($codigo, 'fn')) {
            $notas[] = 'Lleva una regla personalizada (ver el controlador).';

            return;
        }

        if (preg_match('/^new \\\\?([\w\\\\]+)\(/', $codigo, $m) && class_exists($m[1])) {
            $notas[] = self::resumenDeClase($m[1]);

            return;
        }

        $notas[] = 'Regla calculada: `' . preg_replace('/\s+/', ' ', $codigo) . '`.';
    }

    /** Primera frase del docblock de una regla personalizada; si no tiene, solo el nombre de la clase. */
    private static function resumenDeClase(string $clase): string
    {
        $doc = (new ReflectionClass($clase))->getDocComment() ?: '';
        $texto = trim((string) preg_replace('/^\s*(\/\*\*|\*\/|\*)\s?/m', '', $doc));
        $texto = trim(preg_split('/\n\s*\n|\n@/', $texto)[0] ?? '');
        $texto = (string) preg_replace('/\s+/', ' ', $texto);
        $primera = preg_split('/(?<=\.)\s/', $texto)[0] ?? '';

        return $primera !== '' ? $primera : 'Regla personalizada `' . class_basename($clase) . '`.';
    }

    private static function limite(array &$e, string $cual, ?string $valor): void
    {
        if ($valor === null || ! is_numeric($valor)) {
            return;
        }

        $tipo = $e['type'] ?? 'string';
        $n = $valor + 0;

        $clave = match ($tipo) {
            'integer', 'number' => $cual === 'min' ? 'minimum' : 'maximum',
            'array' => $cual === 'min' ? 'minItems' : 'maxItems',
            default => $cual === 'min' ? 'minLength' : 'maxLength',
        };

        $e[$clave] = $n;
    }

    private static function escalar(string $v): mixed
    {
        $v = trim($v);

        return is_numeric($v) ? $v + 0 : $v;
    }

    /** @return array<int,mixed> */
    private static function literalesDeLista(string $codigo): array
    {
        preg_match_all('/([\'"])(.*?)\1|(-?\d+(?:\.\d+)?)/s', $codigo, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => isset($x[3]) && $x[3] !== '' ? $x[3] + 0 : $x[2], $m);
    }

    /** `confirmed` añade el campo `<nombre>_confirmation` (Laravel lo exige aunque no figure en las reglas). */
    private static function confirmaciones(array $objeto): array
    {
        foreach ($objeto['properties'] as $nombre => $esquema) {
            if (! empty($esquema['x-confirmed']) && ! isset($objeto['properties'][$nombre . '_confirmation'])) {
                $objeto['properties'][$nombre . '_confirmation'] = [
                    'type' => 'string',
                    'description' => "Igual que `{$nombre}`.",
                ] + (isset($esquema['format']) ? ['format' => $esquema['format']] : []);

                // Solo es obligatoria cuando lo es el campo que confirma.
                if (in_array($nombre, $objeto['required'] ?? [], true)) {
                    $objeto['required'][] = $nombre . '_confirmation';
                }
            }
            unset($objeto['properties'][$nombre]['x-confirmed']);
        }

        if (isset($objeto['required'])) {
            $objeto['required'] = array_values(array_unique($objeto['required']));
        }

        return $objeto;
    }

    // ───────────────────────── lectura del controlador ─────────────────────────

    /** @return array<string,array<int,string>> */
    private static function reglasDe(string $archivo, string $clase, string $metodo): array
    {
        $arbol = self::arbol($archivo);
        $buscador = new NodeFinder();

        /** @var Node\Stmt\ClassMethod|null $accion */
        $accion = $buscador->findFirst($arbol, fn (Node $n) => $n instanceof Node\Stmt\ClassMethod && $n->name->toString() === $metodo);
        if (! $accion) {
            // Acciones heredadas de un trait del controlador.
            foreach (class_uses($clase) ?: [] as $trait) {
                if (method_exists($trait, $metodo)) {
                    $archivoTrait = (new ReflectionClass($trait))->getFileName();

                    return self::reglasDe($archivoTrait, $trait, $metodo);
                }
            }

            return [];
        }

        $impresora = new Standard();
        $reglas = [];

        $llamadas = $buscador->find($accion, fn (Node $n) => ($n instanceof Expr\MethodCall && $n->name instanceof Node\Identifier && $n->name->toString() === 'validate')
            || ($n instanceof Expr\StaticCall && $n->name instanceof Node\Identifier && $n->name->toString() === 'make'
                && $n->class instanceof Node\Name && str_ends_with($n->class->toString(), 'Validator')));

        foreach ($llamadas as $llamada) {
            $indice = $llamada instanceof Expr\StaticCall ? 1 : 0;
            $arg = $llamada->args[$indice]->value ?? null;

            if (! $arg instanceof Expr\Array_) {
                continue;
            }

            foreach ($arg->items as $item) {
                if (! $item || ! $item->key instanceof Node\Scalar\String_) {
                    continue;
                }

                $campo = $item->key->value;
                $reglas[$campo] ??= self::listaDeReglas($item->value, $impresora);
            }
        }

        return $reglas;
    }

    /** @return array<int,string> */
    private static function listaDeReglas(Expr $valor, Standard $impresora): array
    {
        if ($valor instanceof Node\Scalar\String_) {
            return array_values(array_filter(explode('|', $valor->value), fn ($r) => $r !== ''));
        }

        if (! $valor instanceof Expr\Array_) {
            return ['@expr:' . $impresora->prettyPrintExpr($valor)];
        }

        $lista = [];
        foreach ($valor->items as $item) {
            if (! $item) {
                continue;
            }
            $v = $item->value;
            $texto = $v instanceof Node\Scalar\String_ ? $v->value : self::evaluar($v);

            if (is_string($texto)) {
                foreach (array_filter(explode('|', $texto), fn ($r) => $r !== '') as $r) {
                    $lista[] = $r;
                }
            } else {
                $lista[] = '@expr:' . $impresora->prettyPrintExpr($v);
            }
        }

        return $lista;
    }

    /**
     * Evalúa solo lo que se puede resolver sin ejecutar nada del controlador: literales, concatenaciones y `config('clave')`.
     * Devuelve null ante cualquier otra cosa (p. ej. `$this->limite(...)`), que se documenta como regla calculada.
     */
    private static function evaluar(Expr $e): ?string
    {
        if ($e instanceof Node\Scalar\String_) {
            return $e->value;
        }

        if ($e instanceof Node\Scalar\Int_ || $e instanceof Node\Scalar\Float_) {
            return (string) $e->value;
        }

        if ($e instanceof Expr\BinaryOp\Concat) {
            $izq = self::evaluar($e->left);
            $der = self::evaluar($e->right);

            return $izq !== null && $der !== null ? $izq . $der : null;
        }

        if ($e instanceof Expr\FuncCall && $e->name instanceof Node\Name && $e->name->toString() === 'config'
            && ($e->args[0]->value ?? null) instanceof Node\Scalar\String_) {
            $valor = config($e->args[0]->value->value);

            return is_scalar($valor) ? (string) $valor : null;
        }

        return null;
    }

    /** @return array<int,Node> */
    private static function arbol(string $archivo): array
    {
        if (isset(self::$arboles[$archivo])) {
            return self::$arboles[$archivo];
        }

        $parser = (new ParserFactory())->createForNewestSupportedVersion();
        $nodos = $parser->parse((string) file_get_contents($archivo)) ?? [];

        $trav = new NodeTraverser(new NameResolver());

        return self::$arboles[$archivo] = $trav->traverse($nodos);
    }
}
