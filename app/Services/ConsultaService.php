<?php

namespace App\Services;

use App\Models\Consulta;
use App\Models\Valoracion;
use Illuminate\Support\Facades\DB;

/**
 * Registro y lectura de las consultas al asistente, con sus fuentes y valoraciones.
 */
class ConsultaService
{
    /**
     * Consultas de los cursos indicados (opcionalmente de un estudiante o de un curso).
     * Devuelve arreglos con los datos que muestran el historial y los paneles.
     */
    public function listar(array $cursoIds, ?int $estudianteId = null, int $cursoId = 0): array
    {
        if ($cursoId > 0) {
            $cursoIds = in_array($cursoId, $cursoIds, true) ? [$cursoId] : [];
        }
        if (empty($cursoIds)) {
            return [];
        }

        $consulta = DB::table('consultas as c')
            ->join('usuarios as u', 'u.id', '=', 'c.estudiante_id')
            ->join('cursos as cu', 'cu.id', '=', 'c.curso_id')
            ->leftJoin('valoraciones as v', 'v.consulta_id', '=', 'c.id')
            ->whereIn('c.curso_id', $cursoIds)
            ->select(
                'c.id', 'c.estudiante_id', 'u.nombre as estudiante_nombre', 'c.curso_id', 'cu.nombre as curso_nombre',
                'c.pregunta', 'c.respuesta', 'c.modalidad', 'c.tiempo_ms', 'c.abstencion', 'c.creado_en',
                'v.utilidad', 'v.reporte'
            )
            ->orderByDesc('c.creado_en')
            ->orderByDesc('c.id');

        if ($estudianteId !== null) {
            $consulta->where('c.estudiante_id', $estudianteId);
        }

        $consultas = $consulta->get()->map(fn ($r) => (array) $r)->all();
        if (!$consultas) {
            return [];
        }

        // Fuentes de todas las consultas en una sola consulta SQL
        $fuentes = DB::table('consulta_fuentes as cf')
            ->join('fragmentos as f', 'f.id', '=', 'cf.fragmento_id')
            ->join('materiales as m', 'm.id', '=', 'f.material_id')
            ->whereIn('cf.consulta_id', array_column($consultas, 'id'))
            ->orderBy('cf.posicion')
            ->select('cf.consulta_id', 'cf.puntaje', 'm.titulo as documento', 'm.unidad', 'f.pagina', 'f.texto')
            ->get();

        $porConsulta = [];
        foreach ($fuentes as $f) {
            $porConsulta[$f->consulta_id][] = (array) $f;
        }
        foreach ($consultas as &$c) {
            $c['fuentes'] = $porConsulta[$c['id']] ?? [];
        }
        unset($c);

        return $consultas;
    }

    // Guarda la consulta con sus fuentes y los parámetros del experimento
    public function guardar(int $estudianteId, int $cursoId, string $pregunta, array $resultado, int $tiempoMs, bool $esExperimento = false): Consulta
    {
        return DB::transaction(function () use ($estudianteId, $cursoId, $pregunta, $resultado, $tiempoMs, $esExperimento) {
            $config = $resultado['config'];
            $consulta = Consulta::create([
                'estudiante_id' => $estudianteId,
                'curso_id'      => $cursoId,
                'pregunta'      => trim($pregunta),
                'respuesta'     => $resultado['respuesta'],
                'modalidad'     => $config['modalidad'],
                'modelo'        => $config['modelo'],
                'temperatura'   => $config['temperatura'],
                'max_tokens'    => $config['max_tokens'],
                'top_k'         => $config['top_k'],
                'umbral'        => $config['umbral'],
                'tiempo_ms'     => $tiempoMs,
                'abstencion'    => $resultado['encontrado'] ? 0 : 1,
                'es_experimento' => $esExperimento ? 1 : 0,
            ]);

            $fuentes = [];
            foreach ($resultado['fuentes'] as $i => $f) {
                $fuentes[(int) $f['fragmento_id']] = ['puntaje' => $f['puntaje'], 'posicion' => $i + 1];
            }
            if ($fuentes) {
                $consulta->fuentes()->attach($fuentes);
            }
            return $consulta;
        });
    }

    // Solo el estudiante dueño de la consulta puede valorarla (una fila por consulta)
    public function valorar(int $consultaId, int $estudianteId, ?string $utilidad, ?string $reporte): bool
    {
        $utilidad = in_array($utilidad, Valoracion::UTILIDADES, true) ? $utilidad : null;
        $reporte  = in_array($reporte, Valoracion::REPORTES, true) ? $reporte : null;
        if ($utilidad === null && $reporte === null) {
            return false;
        }

        $esSuya = Consulta::where('id', $consultaId)->where('estudiante_id', $estudianteId)->exists();
        if (!$esSuya) {
            return false;
        }

        $valoracion = Valoracion::firstOrNew(['consulta_id' => $consultaId]);
        if ($utilidad !== null) {
            $valoracion->utilidad = $utilidad;
        }
        if ($reporte !== null) {
            $valoracion->reporte = $reporte;
        }
        return $valoracion->save();
    }
}
