<?php

namespace App\Services;

use App\Support\Texto;
use Illuminate\Support\Facades\DB;

/**
 * Recuperación de fragmentos para el flujo RAG (búsqueda híbrida).
 *
 * 1. Candidatos por FULLTEXT (índice ft_fragmentos_texto, ya existe en la BD).
 * 2. Candidatos extra por números de la pregunta ("grupo 03", "unidad 2"),
 *    porque FULLTEXT ignora palabras de menos de 3 caracteres.
 * 3. Reordenamiento: puntaje FULLTEXT + palabras clave + números + frases
 *    "palabra número". Se devuelven los $limite mejores.
 * 4. Ampliación con el fragmento siguiente del mismo documento, para que no
 *    se pierda la continuación de un tema que quedó cortado entre fragmentos.
 *
 * Solo considera materiales activos del curso consultado.
 */
class RecuperadorService
{
    private const CANDIDATOS = 40;

    private const PALABRAS_VACIAS = [
        'que', 'cual', 'cuales', 'como', 'para', 'una', 'uno', 'unos', 'unas', 'los', 'las', 'del',
        'por', 'con', 'sobre', 'este', 'esta', 'estos', 'estas', 'ser', 'son', 'era', 'fue', 'hay',
        'tiene', 'tienen', 'hace', 'hacen', 'trata', 'tratan', 'segun', 'explica', 'dime', 'puede',
        'pueden', 'cuando', 'donde', 'quien', 'quienes', 'mas', 'muy', 'sus', 'entre',
    ];

    /**
     * Devuelve hasta $limite fragmentos ordenados por relevancia:
     * [['fragmento_id','puntaje','documento','unidad','pagina','texto'], ...]
     */
    public function buscar(int $cursoId, string $pregunta, int $limite): array
    {
        $limpia = trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $pregunta));
        if ($limpia === '') {
            return [];
        }

        $normal = Texto::normalizar($limpia);
        $palabras = preg_split('/\s+/u', $normal, -1, PREG_SPLIT_NO_EMPTY);

        $claves = array_values(array_unique(array_filter($palabras, fn ($w) =>
            mb_strlen($w) >= 3 && !ctype_digit($w) && !in_array($w, self::PALABRAS_VACIAS, true))));

        // Números de la pregunta sin ceros a la izquierda ("03" -> "3")
        $numeros = [];
        // Pares "palabra número" ("grupo 03") que deben aparecer juntos
        $pares = [];
        foreach ($palabras as $i => $w) {
            if (ctype_digit($w)) {
                $n = ltrim($w, '0') === '' ? '0' : ltrim($w, '0');
                $numeros[$n] = $n;
                if ($i > 0 && !ctype_digit($palabras[$i - 1]) && mb_strlen($palabras[$i - 1]) >= 3) {
                    $pares[] = [$palabras[$i - 1], $n];
                }
            }
        }

        $candidatos = [];

        // 1) FULLTEXT
        foreach ($this->base($cursoId)
            ->whereRaw('MATCH(f.texto) AGAINST (? IN NATURAL LANGUAGE MODE) > 0', [$limpia])
            ->selectRaw('MATCH(f.texto) AGAINST (? IN NATURAL LANGUAGE MODE) as ft', [$limpia])
            ->orderByDesc('ft')
            ->limit(self::CANDIDATOS)
            ->get() as $fila) {
            $candidatos[$fila->fragmento_id] = $fila;
        }

        // 2) Fragmentos que contienen los números de la pregunta
        foreach ($numeros as $n) {
            foreach ($this->base($cursoId)
                ->where('f.texto', 'like', '%' . $n . '%')
                ->selectRaw('0 as ft')
                ->limit(self::CANDIDATOS * 2)
                ->get() as $fila) {
                $candidatos[$fila->fragmento_id] ??= $fila;
            }
        }

        // 3) Reordenamiento
        $resultado = [];
        foreach ($candidatos as $fila) {
            $texto = Texto::normalizar($fila->texto);

            $puntaje = (float) $fila->ft;
            foreach ($claves as $kw) {
                if (str_contains($texto, $kw)) {
                    $puntaje += 1;
                }
            }
            foreach ($numeros as $n) {
                if (preg_match('/(?<!\d)0*' . $n . '(?!\d)/u', $texto)) {
                    $puntaje += 3;
                }
            }
            foreach ($pares as [$palabra, $n]) {
                // "grupo 03", "grupo 3", "grupo n.° 3", "grupo-03"...
                if (preg_match('/' . preg_quote($palabra, '/') . '[\s\-:#n°º\.]{0,6}0*' . $n . '(?!\d)/u', $texto)) {
                    $puntaje += 8;
                }
            }

            if ($puntaje > 0) {
                $resultado[] = [
                    'fragmento_id' => (int) $fila->fragmento_id,
                    'material_id'  => (int) $fila->material_id,
                    'puntaje'      => round(min($puntaje, 9999), 2),
                    'documento'    => $fila->titulo,
                    'unidad'       => $fila->unidad,
                    'pagina'       => $fila->pagina,
                    'texto'        => $fila->texto,
                ];
            }
        }

        usort($resultado, fn ($a, $b) => $b['puntaje'] <=> $a['puntaje']);

        return $this->ampliarConSiguiente(array_slice($resultado, 0, $limite));
    }

    /**
     * Agrega a cada fragmento el texto del fragmento que le sigue en el mismo
     * documento (por ejemplo, el título "GRUPO 03" al final de uno y su
     * descripción al inicio del siguiente). Si el siguiente ya está entre los
     * resultados, no se duplica.
     */
    private function ampliarConSiguiente(array $resultado): array
    {
        $ids = array_column($resultado, 'fragmento_id');

        foreach ($resultado as &$r) {
            if ($r['pagina'] === null) {
                continue;
            }
            $siguiente = DB::table('fragmentos')
                ->where('material_id', $r['material_id'])
                ->where('pagina', '>', $r['pagina'])
                ->orderBy('pagina')
                ->first(['id', 'pagina', 'texto']);

            if ($siguiente && !in_array((int) $siguiente->id, $ids, true)) {
                $r['texto'] = rtrim($r['texto']) . "\n" . ltrim($siguiente->texto);
                $r['pagina'] = $r['pagina'] . '-' . $siguiente->pagina;
            }
        }
        unset($r);

        return $resultado;
    }

    private function base(int $cursoId)
    {
        return DB::table('fragmentos as f')
            ->join('materiales as m', 'm.id', '=', 'f.material_id')
            ->where('m.curso_id', $cursoId)
            ->whereNull('m.eliminado_en')
            ->select('f.id as fragmento_id', 'f.material_id', 'f.pagina', 'f.texto', 'm.titulo', 'm.unidad');
    }
}
