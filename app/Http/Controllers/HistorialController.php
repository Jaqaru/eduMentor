<?php

namespace App\Http\Controllers;

use App\Services\AccesoCursos;
use App\Services\ConsultaService;
use Illuminate\Http\Request;

/**
 * Historial: el estudiante ve sus consultas; el docente, las de los cursos que dicta.
 */
class HistorialController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso, ConsultaService $consultas)
    {
        $usuario = $request->user();
        $cursos = $acceso->cursosDe($usuario);
        $cursoFiltroId = (int) $request->query('curso_id', 0);

        return view('historial.index', [
            'cursos'        => $cursos,
            'cursoFiltroId' => $cursoFiltroId,
            'consultas'     => $consultas->listar(
                $acceso->ids($cursos),
                $usuario->esEstudiante() ? $usuario->id : null,
                $cursoFiltroId
            ),
        ]);
    }
}
