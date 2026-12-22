<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Métricas del asistente limitadas a los cursos del docente.
 */
class EstadisticasService
{
    public function obtener(array $cursoIds): array
    {
        $s = [
            'total_consultas' => 0, 'total_abstenciones' => 0, 'tiempo_promedio_ms' => null,
            'total_materiales' => 0, 'total_fragmentos' => 0, 'total_banco_preguntas' => 0,
            'total_estudiantes' => 0, 'utiles' => 0, 'parciales' => 0, 'no_utiles' => 0,
            'total_valoradas' => 0, 'porcentaje_util' => null,
            'reportes' => ['incorrecta' => 0, 'incompleta' => 0, 'fuente_no_relacionada' => 0, 'no_sustentada' => 0],
            'por_curso' => [],
        ];
        if (empty($cursoIds)) {
            return $s;
        }

        $s['total_consultas']    = DB::table('consultas')->whereIn('curso_id', $cursoIds)->count();
        $s['total_abstenciones'] = DB::table('consultas')->whereIn('curso_id', $cursoIds)->where('abstencion', 1)->count();
        $prom = DB::table('consultas')->whereIn('curso_id', $cursoIds)->avg('tiempo_ms');
        $s['tiempo_promedio_ms'] = $prom !== null ? (int) round($prom) : null;
        $s['total_materiales'] = DB::table('materiales')->whereIn('curso_id', $cursoIds)->whereNull('eliminado_en')->count();
        $s['total_fragmentos'] = DB::table('fragmentos as f')
            ->join('materiales as m', 'm.id', '=', 'f.material_id')
            ->whereIn('m.curso_id', $cursoIds)->whereNull('m.eliminado_en')->count();
        $s['total_banco_preguntas'] = DB::table('preguntas_banco')->whereIn('curso_id', $cursoIds)->count();
        $s['total_estudiantes'] = DB::table('estudiante_curso')->whereIn('curso_id', $cursoIds)->distinct()->count('estudiante_id');

        $valoraciones = DB::table('valoraciones as v')
            ->join('consultas as c', 'c.id', '=', 'v.consulta_id')
            ->whereIn('c.curso_id', $cursoIds)
            ->get(['v.utilidad', 'v.reporte']);
        foreach ($valoraciones as $v) {
            if ($v->utilidad === 'util')    $s['utiles']++;
            if ($v->utilidad === 'parcial') $s['parciales']++;
            if ($v->utilidad === 'no_util') $s['no_utiles']++;
            if ($v->reporte !== null)       $s['reportes'][$v->reporte]++;
        }
        $s['total_valoradas'] = $s['utiles'] + $s['parciales'] + $s['no_utiles'];
        // Sin valoraciones no hay porcentaje (se muestra "Sin datos", no 100 %)
        $s['porcentaje_util'] = $s['total_valoradas'] > 0 ? (int) round($s['utiles'] / $s['total_valoradas'] * 100) : null;

        $marcas = implode(',', array_fill(0, count($cursoIds), '?'));
        $s['por_curso'] = array_map(fn ($r) => (array) $r, DB::select("SELECT c.id, c.codigo, c.nombre, c.ciclo,
               (SELECT COUNT(*) FROM materiales m WHERE m.curso_id = c.id AND m.eliminado_en IS NULL) AS materiales,
               (SELECT COUNT(*) FROM fragmentos f JOIN materiales m ON m.id = f.material_id
                 WHERE m.curso_id = c.id AND m.eliminado_en IS NULL) AS fragmentos,
               (SELECT COUNT(*) FROM consultas q WHERE q.curso_id = c.id) AS consultas,
               (SELECT COUNT(*) FROM estudiante_curso ec WHERE ec.curso_id = c.id) AS estudiantes,
               (SELECT AVG(ec.mejor_nota) FROM estudiante_curso ec WHERE ec.curso_id = c.id) AS promedio_mejor_nota
            FROM cursos c WHERE c.id IN ($marcas) ORDER BY c.id", $cursoIds));

        return $s;
    }
}
