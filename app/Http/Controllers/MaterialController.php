<?php

namespace App\Http\Controllers;

use App\Http\Requests\MaterialRequest;
use App\Models\Fragmento;
use App\Models\Material;
use App\Services\AccesoCursos;
use App\Services\ProcesadorDocumentos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Material académico: carga y procesamiento documental (docente), consulta (docente y estudiante)
 * y descarga protegida del archivo.
 */
class MaterialController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso)
    {
        $usuario = $request->user();
        $cursos = $acceso->cursosDe($usuario);
        $ids = $acceso->ids($cursos);
        $cursoFiltroId = (int) $request->query('curso_id', 0);
        $filtro = $cursoFiltroId > 0 ? array_values(array_intersect($ids, [$cursoFiltroId])) : $ids;

        $materiales = Material::with('curso')
            ->withCount('fragmentos as num_fragmentos')
            ->whereIn('curso_id', $filtro)
            ->orderBy('id')
            ->get();

        // Retirados, con el número de consultas que citaron alguno de sus fragmentos
        $retirados = $usuario->esDocente()
            ? Material::onlyTrashed()->with('curso')
                ->withCount('fragmentos as num_fragmentos')
                ->addSelect(['num_consultas' => DB::table('consulta_fuentes as cf')
                    ->join('fragmentos as f', 'f.id', '=', 'cf.fragmento_id')
                    ->whereColumn('f.material_id', 'materiales.id')
                    ->selectRaw('COUNT(DISTINCT cf.consulta_id)')])
                ->whereIn('curso_id', $ids)
                ->orderByDesc('eliminado_en')
                ->get()
            : collect();

        return view('materiales.index', compact('cursos', 'cursoFiltroId', 'materiales', 'retirados'));
    }

    // Registra el material, extrae el texto del PDF/DOCX y lo divide en fragmentos
    public function store(MaterialRequest $request, AccesoCursos $acceso, ProcesadorDocumentos $procesador)
    {
        $cursoId = (int) $request->curso_id;
        if (!$acceso->puedeAcceder($request->user(), $cursoId)) {
            return back()->withInput()->with('error', 'Solo puedes cargar material en los cursos que dictas.');
        }

        $archivo = $request->file('archivo');
        $original = preg_replace('/[^A-Za-z0-9._-]/', '_', $archivo->getClientOriginalName());
        $nombre = uniqid() . '_' . $original;
        $archivo->storeAs('materiales', $nombre, 'local');   // disco privado: no accesible por URL

        // Procesamiento documental: texto del archivo + texto manual opcional
        $aviso = null;
        try {
            $fragmentos = $procesador->fragmentosDeArchivo(
                Storage::disk('local')->path('materiales/' . $nombre),
                $archivo->getClientOriginalExtension()
            );
        } catch (\RuntimeException $e) {
            $fragmentos = [];
            $aviso = $e->getMessage();          // mensajes propios del procesador, pensados para el usuario
        } catch (\Throwable $e) {
            $fragmentos = [];
            report($e);                         // el detalle técnico queda en storage/logs/laravel.log
            $aviso = 'el archivo tiene un formato que el sistema no pudo interpretar';
        }
        $fragmentos = array_merge($fragmentos, $procesador->fragmentosDeTexto($request->contenido));

        if (empty($fragmentos)) {
            Storage::disk('local')->delete('materiales/' . $nombre);
            return back()->withInput()->with('error',
                'No se pudo extraer texto del archivo' . ($aviso ? " ({$aviso})" : ' (puede ser un PDF escaneado)')
                . '. Pega el contenido en el campo de texto y vuelve a intentarlo.');
        }

        DB::transaction(function () use ($request, $cursoId, $nombre, $fragmentos) {
            $material = Material::create([
                'curso_id' => $cursoId,
                'titulo'   => trim($request->titulo),
                'unidad'   => $request->unidad,
                'tipo'     => $request->tipo,
                'archivo'  => $nombre,
            ]);
            $this->guardarFragmentos($material, $fragmentos);
        });

        $mensaje = "Documento '{$request->titulo}' procesado: " . count($fragmentos) . ' fragmentos agregados a la base de conocimiento.';
        if ($aviso) {
            $mensaje .= " Solo se usó el texto pegado manualmente ({$aviso}).";
        }

        return redirect()->route('materiales.index', ['curso_id' => $cursoId])->with('exito', $mensaje);
    }

    // Procesa el archivo de un material que todavía no tiene fragmentos (por ejemplo, cargado antes de esta versión)
    public function procesar(Request $request, Material $material, ProcesadorDocumentos $procesador)
    {
        $this->autorizarDocente($request, $material);
        $volver = $this->volver($material);

        if ($material->fragmentos()->exists()) {
            return $volver->with('error', 'Este material ya tiene fragmentos procesados.');
        }
        if (!Storage::disk('local')->exists($material->rutaArchivo())) {
            return $volver->with('error', 'No se encontró el archivo del material en el servidor.');
        }

        try {
            $fragmentos = $procesador->fragmentosDeArchivo(
                Storage::disk('local')->path($material->rutaArchivo()),
                pathinfo($material->archivo, PATHINFO_EXTENSION)
            );
        } catch (\Throwable $e) {
            return $volver->with('error', 'No se pudo procesar el archivo: ' . $e->getMessage());
        }

        if (empty($fragmentos)) {
            return $volver->with('error', 'El archivo no contiene texto extraíble (puede ser un PDF escaneado).');
        }

        DB::transaction(fn () => $this->guardarFragmentos($material, $fragmentos));

        return $volver->with('exito', "Documento '{$material->titulo}' procesado: " . count($fragmentos) . ' fragmentos agregados.');
    }

    private function guardarFragmentos(Material $material, array $fragmentos): void
    {
        foreach (array_values($fragmentos) as $i => $texto) {
            Fragmento::create(['material_id' => $material->id, 'pagina' => $i + 1, 'texto' => $texto]);
        }
    }

    public function update(MaterialRequest $request, Material $material)
    {
        $this->autorizarDocente($request, $material);
        $material->update($request->only('titulo', 'unidad', 'tipo'));

        return $this->volver($material)
            ->with('exito', "Material '{$material->titulo}' actualizado correctamente.");
    }

    // Retirar = eliminación lógica (SoftDeletes sobre eliminado_en)
    public function destroy(Request $request, Material $material)
    {
        $this->autorizarDocente($request, $material);
        $material->delete();

        return $this->volver($material)
            ->with('exito', 'Material retirado. Ya no se usará en el asistente, pero se conserva para el historial de consultas.');
    }

    // Eliminación definitiva: solo materiales retirados cuyos fragmentos nunca fueron citados.
    // Si alguno fue citado, consulta_fuentes (ON DELETE RESTRICT) lo protege por trazabilidad.
    public function eliminar(Request $request, Material $material)
    {
        $this->autorizarDocente($request, $material);
        $volver = $this->volver($material);

        if (!$material->trashed()) {
            return $volver->with('error', 'Primero retira el material; solo los materiales retirados se pueden eliminar definitivamente.');
        }

        $citas = DB::table('consulta_fuentes as cf')
            ->join('fragmentos as f', 'f.id', '=', 'cf.fragmento_id')
            ->where('f.material_id', $material->id)
            ->distinct()
            ->count('cf.consulta_id');
        if ($citas > 0) {
            return $volver->with('error', "No se puede eliminar «{$material->titulo}»: sus fragmentos fueron citados en {$citas} consulta(s). Se conserva para no romper el historial.");
        }

        $titulo = $material->titulo;
        $ruta = $material->rutaArchivo();

        DB::transaction(function () use ($material) {
            Fragmento::where('material_id', $material->id)->delete();
            $material->forceDelete();
        });

        // El archivo se borra después de confirmar la transacción
        Storage::disk('local')->delete($ruta);

        return $volver->with('exito', "«{$titulo}» se eliminó definitivamente junto con su archivo y sus fragmentos.");
    }

    public function restaurar(Request $request, Material $material)
    {
        $this->autorizarDocente($request, $material);
        $material->restore();

        return $this->volver($material)
            ->with('exito', 'Material restaurado. El asistente vuelve a usarlo como fuente.');
    }

    // Fragmentos en JSON (para el panel "Ver fragmentos")
    public function fragmentos(Request $request, Material $material, AccesoCursos $acceso)
    {
        if (!$acceso->puedeAcceder($request->user(), (int) $material->curso_id)) {
            return response()->json(['error' => 'Material no encontrado.'], 404);
        }
        return response()->json([
            'status'     => 'ok',
            'fragmentos' => $material->fragmentos()->get(['id', 'pagina', 'texto']),
        ]);
    }

    // Descarga protegida: solo usuarios con acceso al curso del material
    public function archivo(Request $request, Material $material, AccesoCursos $acceso)
    {
        $ruta = $material->rutaArchivo();
        if (!$acceso->puedeAcceder($request->user(), (int) $material->curso_id) || !Storage::disk('local')->exists($ruta)) {
            abort(404, 'Archivo no encontrado.');
        }

        $esPdf = strtolower(pathinfo($ruta, PATHINFO_EXTENSION)) === 'pdf';
        $nombre = preg_replace('/^[0-9a-f]+_/', '', basename($ruta));

        return Storage::disk('local')->response($ruta, $nombre, [
            'Content-Type'           => $esPdf ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'X-Content-Type-Options' => 'nosniff',
        ], $esPdf ? 'inline' : 'attachment');
    }

    private function autorizarDocente(Request $request, Material $material): void
    {
        $curso = $material->curso;
        abort_unless($curso && (int) $curso->docente_id === (int) $request->user()->id, 403, 'Este material no pertenece a tus cursos.');
    }

    // Vuelve a la página anterior conservando el filtro de curso (?curso_id=...);
    // si no hay página anterior, abre la lista del curso del material.
    private function volver(Material $material)
    {
        return redirect()->back(302, [], route('materiales.index', ['curso_id' => $material->curso_id]));
    }
}
