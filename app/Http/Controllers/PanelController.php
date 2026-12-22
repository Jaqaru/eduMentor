<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Usuario;
use App\Services\AccesoCursos;
use App\Services\ConsultaService;
use App\Services\EstadisticasService;
use App\Services\EvaluacionService;
use Illuminate\Http\Request;

/**
 * Panel principal de cada rol.
 */
class PanelController extends Controller
{
    public function index(
        Request $request,
        AccesoCursos $acceso,
        EstadisticasService $estadisticas,
        ConsultaService $consultas,
        EvaluacionService $evaluaciones
    ) {
        $usuario = $request->user();
        $cursos = $acceso->cursosDe($usuario);
        $ids = $acceso->ids($cursos);
        $datos = [
            'usuario'      => $usuario,
            'cursos'       => $cursos,
            'primerNombre' => explode(' ', trim($usuario->nombre))[0],
        ];

        if ($usuario->esDocente()) {
            $stats = $estadisticas->obtener($ids);
            $unidadesPorCurso = [];
            foreach (Material::whereIn('curso_id', $ids)->get(['curso_id', 'unidad']) as $m) {
                $unidadesPorCurso[$m->curso_id][$m->unidad] = true;
            }
            $datos += [
                'stats'              => $stats,
                'unidadesPorCurso'   => $unidadesPorCurso,
                'consultasRecientes' => array_slice($consultas->listar($ids), 0, 5),
                'tasaAbstencion'     => $stats['total_consultas'] > 0
                    ? (int) round($stats['total_abstenciones'] / $stats['total_consultas'] * 100) : null,
            ];
        } elseif ($usuario->esAdmin()) {
            $todos = Usuario::orderByDesc('creado_en')->orderByDesc('id')->get();
            $resumen = [
                'docente'    => $todos->where('rol', 'docente')->count(),
                'estudiante' => $todos->where('rol', 'estudiante')->count(),
                'admin'      => $todos->where('rol', 'admin')->count(),
                'inactivos'  => $todos->where('activo', false)->count(),
            ];
            $total = $todos->count();
            $activas = $total - $resumen['inactivos'];
            $datos += [
                'resumenUsuarios'   => $resumen,
                'usuariosRecientes' => $todos->take(5),
                'totalCuentas'      => $total,
                'activas'           => $activas,
                'pctActivas'        => $total > 0 ? (int) round($activas / $total * 100) : 0,
            ];
        } else {
            $resumenes = [];
            $totalIntentos = 0;
            $mejorNota = null;
            foreach ($cursos as $c) {
                $r = $evaluaciones->resumen($usuario->id, $c->id);
                $resumenes[$c->id] = $r;
                if ($r) {
                    $totalIntentos += (int) $r['intentos'];
                    if ($r['mejor_nota'] !== null) {
                        $mejorNota = max($mejorNota ?? 0, (float) $r['mejor_nota']);
                    }
                }
            }
            $datos += [
                'materialesEst' => Material::with('curso')->whereIn('curso_id', $ids)->orderByDesc('id')->take(6)->get(),
                'consultasEst'  => $consultas->listar($ids, $usuario->id),
                'resumenes'     => $resumenes,
                'totalIntentos' => $totalIntentos,
                'mejorNota'     => $mejorNota,
            ];
        }

        return view('panel', $datos);
    }
}
