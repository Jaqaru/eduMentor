<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreguntaRequest;
use App\Models\Curso;
use App\Models\PreguntaBanco;
use App\Services\AccesoCursos;
use App\Services\EvaluacionService;
use Illuminate\Http\Request;

/**
 * Banco de preguntas (docente) y autoevaluación (estudiante).
 */
class EvaluacionController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso, EvaluacionService $evaluaciones)
    {
        $usuario = $request->user();
        $cursos = $acceso->cursosDe($usuario);
        $cursoId = $acceso->cursoElegido($usuario, $cursos, (int) $request->query('curso_id', 0));
        $preguntas = $cursoId > 0 ? $evaluaciones->preguntas($cursoId) : collect();

        // Pregunta en edición (?editar=id): precarga el formulario
        $preguntaEditar = $usuario->esDocente() && $request->filled('editar')
            ? $preguntas->firstWhere('id', (int) $request->query('editar'))
            : null;

        $valorForm = ['enunciado' => '', 'correcta' => '', 'd1' => '', 'd2' => '', 'd3' => '', 'explicacion' => ''];
        if ($preguntaEditar) {
            $incorrectas = $preguntaEditar->opciones->where('es_correcta', false)->pluck('texto')->values();
            $valorForm = [
                'enunciado'   => $preguntaEditar->enunciado,
                'correcta'    => optional($preguntaEditar->opciones->firstWhere('es_correcta', true))->texto ?? '',
                'd1'          => $incorrectas[0] ?? '',
                'd2'          => $incorrectas[1] ?? '',
                'd3'          => $incorrectas[2] ?? '',
                'explicacion' => (string) $preguntaEditar->explicacion,
            ];
        }

        return view('evaluaciones.index', [
            'cursos'         => $cursos,
            'cursoId'        => $cursoId,
            'cursoActual'    => $cursoId > 0 ? Curso::find($cursoId) : null,
            'preguntas'      => $preguntas,
            'preguntaEditar' => $preguntaEditar,
            'valorForm'      => $valorForm,
            'resultadoQuiz'  => session('resultadoQuiz'),
            'resumen'        => $usuario->esEstudiante() && $cursoId > 0 ? $evaluaciones->resumen($usuario->id, $cursoId) : null,
            'seguimiento'    => $usuario->esDocente() && $cursoId > 0 ? $evaluaciones->seguimiento($cursoId) : [],
        ]);
    }

    public function storePregunta(PreguntaRequest $request, AccesoCursos $acceso, EvaluacionService $evaluaciones)
    {
        $cursoId = (int) $request->curso_id;
        abort_unless($acceso->puedeAcceder($request->user(), $cursoId), 403);
        $evaluaciones->guardarPregunta($cursoId, $request->validated());

        return redirect()->route('evaluaciones.index', ['curso_id' => $cursoId])
            ->with('exito', 'Pregunta agregada exitosamente al banco de evaluación del curso.');
    }

    public function updatePregunta(PreguntaRequest $request, PreguntaBanco $pregunta, AccesoCursos $acceso, EvaluacionService $evaluaciones)
    {
        abort_unless($acceso->puedeAcceder($request->user(), (int) $pregunta->curso_id), 403);
        $evaluaciones->guardarPregunta((int) $pregunta->curso_id, $request->validated(), $pregunta);

        return redirect()->route('evaluaciones.index', ['curso_id' => $pregunta->curso_id])
            ->with('exito', 'Pregunta actualizada correctamente.');
    }

    public function destroyPregunta(Request $request, PreguntaBanco $pregunta, AccesoCursos $acceso)
    {
        abort_unless($acceso->puedeAcceder($request->user(), (int) $pregunta->curso_id), 403);
        $cursoId = $pregunta->curso_id;
        $pregunta->delete();   // las alternativas se borran por ON DELETE CASCADE

        return redirect()->route('evaluaciones.index', ['curso_id' => $cursoId])
            ->with('exito', 'Pregunta eliminada del banco.');
    }

    // El estudiante envía sus respuestas; el resultado se muestra en la misma página
    public function calificar(Request $request, AccesoCursos $acceso, EvaluacionService $evaluaciones)
    {
        $cursoId = (int) $request->input('curso_id');
        abort_unless($acceso->puedeAcceder($request->user(), $cursoId), 403);

        $respuestas = $request->input('resp', []);
        $resultado = $evaluaciones->calificar($cursoId, is_array($respuestas) ? $respuestas : [], $request->user()->id);

        return redirect()->route('evaluaciones.index', ['curso_id' => $cursoId])->with('resultadoQuiz', $resultado);
    }
}
