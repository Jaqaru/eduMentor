<?php

namespace App\Http\Controllers;

use App\Services\AccesoCursos;
use App\Services\AsistenteService;
use App\Services\ConsultaService;
use Illuminate\Http\Request;

/**
 * Asistente de tutoría (solo estudiantes, solo en sus cursos asignados).
 */
class AsistenteController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso)
    {
        $cursos = $acceso->cursosDe($request->user());

        return view('asistente.index', [
            'cursos'              => $cursos,
            'cursoSeleccionadoId' => (int) $request->query('curso_id', $cursos->first()->id ?? 0),
        ]);
    }

    public function preguntar(Request $request, AccesoCursos $acceso, AsistenteService $asistente, ConsultaService $consultas)
    {
        $datos = $request->validate([
            'curso_id' => ['required', 'integer', 'min:1'],
            'pregunta' => ['required', 'string', 'max:300'],
        ], [
            'required'     => 'Por favor selecciona un curso y escribe tu pregunta.',
            'pregunta.max' => 'La pregunta no debe superar los 300 caracteres.',
        ]);

        $usuario = $request->user();
        $cursoId = (int) $datos['curso_id'];
        if (!$acceso->puedeAcceder($usuario, $cursoId)) {
            return response()->json(['error' => 'No tienes acceso a este curso.'], 403);
        }

        $inicio = microtime(true);
        $resultado = $asistente->responder($cursoId, trim($datos['pregunta']));
        $tiempoMs = (int) round((microtime(true) - $inicio) * 1000);

        // El estudiante siempre se toma de la sesión, nunca del formulario
        $consulta = $consultas->guardar($usuario->id, $cursoId, $datos['pregunta'], $resultado, $tiempoMs);

        return response()->json([
            'status'      => 'ok',
            'consulta_id' => $consulta->id,
            'encontrado'  => $resultado['encontrado'],
            'modalidad'   => $resultado['config']['modalidad'],
            'respuesta'   => $resultado['respuesta'],
            'fuentes'     => array_map(fn ($f) => [
                'documento' => $f['documento'],
                'unidad'    => $f['unidad'],
                'pagina'    => $f['pagina'],
                'texto'     => $f['texto'],
            ], $resultado['fuentes']),
        ]);
    }

    public function valorar(Request $request, ConsultaService $consultas)
    {
        $exito = $consultas->valorar(
            (int) $request->input('consulta_id'),
            $request->user()->id,
            $request->input('utilidad'),
            $request->input('reporte')
        );

        return response()->json([
            'status'  => $exito ? 'ok' : 'error',
            'mensaje' => $exito ? 'Valoración registrada con éxito.' : 'No se pudo registrar la valoración.',
        ], $exito ? 200 : 400);
    }
}
