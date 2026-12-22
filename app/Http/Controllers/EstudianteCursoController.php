<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Usuario;
use App\Services\AccesoCursos;
use App\Services\EvaluacionService;
use Illuminate\Http\Request;

/**
 * Asignación de estudiantes a los cursos del docente (tabla estudiante_curso).
 */
class EstudianteCursoController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso, EvaluacionService $evaluaciones)
    {
        $usuario = $request->user();
        $cursos = $acceso->cursosDe($usuario);
        $cursoId = $acceso->cursoElegido($usuario, $cursos, (int) $request->query('curso_id', 0));

        return view('estudiantes.index', [
            'cursos'      => $cursos,
            'cursoId'     => $cursoId,
            'cursoActual' => $cursoId > 0 ? Curso::find($cursoId) : null,
            'estudiantes' => $cursoId > 0 ? $evaluaciones->seguimiento($cursoId) : [],
        ]);
    }

    public function store(Request $request, AccesoCursos $acceso)
    {
        $datos = $request->validate([
            'curso_id' => ['required', 'integer'],
            'correo'   => ['required', 'email'],
        ], ['correo.email' => 'Ingresa un correo válido.', 'required' => 'Ingresa un correo válido.']);

        $cursoId = (int) $datos['curso_id'];
        abort_unless($acceso->puedeAcceder($request->user(), $cursoId), 403);
        $volver = redirect()->route('estudiantes.index', ['curso_id' => $cursoId]);

        $estudiante = Usuario::where('correo', strtolower(trim($datos['correo'])))->first();
        if (!$estudiante || !$estudiante->esEstudiante() || !$estudiante->activo) {
            return $volver->with('error', 'No existe un estudiante activo registrado con ese correo.');
        }

        $curso = Curso::findOrFail($cursoId);
        if ($curso->estudiantes()->where('usuarios.id', $estudiante->id)->exists()) {
            return $volver->with('error', 'El estudiante ya estaba asignado a este curso.');
        }
        $curso->estudiantes()->attach($estudiante->id);

        return $volver->with('exito', 'Estudiante asignado al curso.');
    }

    public function destroy(Request $request, Curso $curso, Usuario $estudiante, AccesoCursos $acceso)
    {
        abort_unless($acceso->puedeAcceder($request->user(), $curso->id), 403);
        $retirado = $curso->estudiantes()->detach($estudiante->id);

        return redirect()->route('estudiantes.index', ['curso_id' => $curso->id])
            ->with($retirado ? 'exito' : 'error', $retirado ? 'Estudiante retirado del curso.' : 'No se encontró la asignación.');
    }
}
