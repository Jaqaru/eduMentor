<?php

namespace App\Services;

use App\Models\PreguntaBanco;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Banco de preguntas, calificación de autoevaluaciones y seguimiento por estudiante.
 */
class EvaluacionService
{
    public function preguntas(int $cursoId): Collection
    {
        return PreguntaBanco::with('opciones')->where('curso_id', $cursoId)->orderBy('id')->get();
    }

    // Registra o reemplaza la pregunta con sus alternativas (la correcta va primero)
    public function guardarPregunta(int $cursoId, array $datos, ?PreguntaBanco $pregunta = null): PreguntaBanco
    {
        return DB::transaction(function () use ($cursoId, $datos, $pregunta) {
            $pregunta ??= new PreguntaBanco(['curso_id' => $cursoId]);
            $pregunta->enunciado = trim($datos['enunciado']);
            $pregunta->explicacion = trim((string) ($datos['explicacion'] ?? ''));
            $pregunta->save();

            $pregunta->opciones()->delete();
            $pregunta->opciones()->create(['texto' => trim($datos['opcion_correcta']), 'es_correcta' => true, 'orden' => 1]);

            $orden = 2;
            foreach (['distractor1', 'distractor2', 'distractor3'] as $campo) {
                $texto = trim((string) ($datos[$campo] ?? ''));
                if ($texto !== '') {
                    $pregunta->opciones()->create(['texto' => $texto, 'es_correcta' => false, 'orden' => $orden++]);
                }
            }
            return $pregunta;
        });
    }

    /**
     * Califica la evaluación. $respuestas = [pregunta_id => opcion_id].
     * Si se indica el estudiante, actualiza su resumen en estudiante_curso.
     */
    public function calificar(int $cursoId, array $respuestas, ?int $estudianteId = null): array
    {
        $banco = $this->preguntas($cursoId);
        $total = $banco->count();
        if ($total === 0) {
            return ['total' => 0, 'correctas' => 0, 'nota' => 0, 'detalles' => []];
        }

        $correctas = 0;
        $detalles = [];
        foreach ($banco as $p) {
            $elegida = (int) ($respuestas[$p->id] ?? 0);
            $opcionElegida = $p->opciones->firstWhere('id', $elegida);   // solo una alternativa de esta pregunta
            $opcionCorrecta = $p->opciones->firstWhere('es_correcta', true);
            $esCorrecta = $opcionElegida !== null && $opcionElegida->es_correcta;
            if ($esCorrecta) {
                $correctas++;
            }
            $detalles[] = [
                'enunciado'       => $p->enunciado,
                'respuesta_dada'  => $opcionElegida->texto ?? '',
                'opcion_correcta' => $opcionCorrecta->texto ?? '',
                'es_correcta'     => $esCorrecta,
                'explicacion'     => (string) $p->explicacion,
            ];
        }

        $nota = round(($correctas / $total) * 20, 1);
        if ($estudianteId !== null) {
            $this->registrarIntento($estudianteId, $cursoId, $nota);
        }

        return ['total' => $total, 'correctas' => $correctas, 'nota' => $nota, 'detalles' => $detalles];
    }

    public function registrarIntento(int $estudianteId, int $cursoId, float $nota): void
    {
        DB::table('estudiante_curso')
            ->where('estudiante_id', $estudianteId)
            ->where('curso_id', $cursoId)
            ->update([
                'intentos'          => DB::raw('intentos + 1'),
                'ultima_nota'       => $nota,
                'mejor_nota'        => DB::raw('GREATEST(COALESCE(mejor_nota, 0), ' . (float) $nota . ')'),
                'ultimo_intento_en' => now(),
            ]);
    }

    public function resumen(int $estudianteId, int $cursoId): ?array
    {
        $fila = DB::table('estudiante_curso')
            ->where('estudiante_id', $estudianteId)
            ->where('curso_id', $cursoId)
            ->first(['intentos', 'ultima_nota', 'mejor_nota', 'ultimo_intento_en']);
        return $fila ? (array) $fila : null;
    }

    // Estudiantes asignados al curso, con su resumen de evaluación
    public function seguimiento(int $cursoId): array
    {
        return DB::table('estudiante_curso as ec')
            ->join('usuarios as u', 'u.id', '=', 'ec.estudiante_id')
            ->where('ec.curso_id', $cursoId)
            ->orderBy('u.nombre')
            ->get(['u.id', 'u.nombre', 'u.correo', 'ec.asignado_en', 'ec.intentos', 'ec.ultima_nota', 'ec.mejor_nota', 'ec.ultimo_intento_en'])
            ->map(fn ($r) => (array) $r)
            ->all();
    }
}
