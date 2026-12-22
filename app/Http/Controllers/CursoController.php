<?php

namespace App\Http\Controllers;

use App\Http\Requests\CursoRequest;
use App\Models\Curso;
use App\Services\AccesoCursos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Cursos: el docente registra, edita y elimina/archiva; el estudiante ve los asignados.
 */
class CursoController extends Controller
{
    public function index(Request $request, AccesoCursos $acceso)
    {
        return view('cursos.index', ['cursos' => $acceso->cursosDe($request->user())]);
    }

    public function create()
    {
        return view('cursos.create');
    }

    public function store(CursoRequest $request)
    {
        $curso = Curso::create([
            'docente_id'  => $request->user()->id,
            'codigo'      => trim($request->codigo),
            'nombre'      => trim($request->curso),
            'ciclo'       => (int) $request->ciclo,
            'descripcion' => trim($request->descripcion),
        ]);

        return redirect()->route('cursos.create')
            ->with('cursoCreado', "El curso '{$curso->nombre}' fue registrado exitosamente con código {$curso->codigo}.");
    }

    public function edit(Request $request, Curso $curso)
    {
        $this->autorizar($request, $curso);
        return view('cursos.edit', ['curso' => $curso]);
    }

    public function update(CursoRequest $request, Curso $curso)
    {
        $this->autorizar($request, $curso);
        $curso->update([
            'codigo'      => trim($request->codigo),
            'nombre'      => trim($request->curso),
            'ciclo'       => (int) $request->ciclo,
            'descripcion' => trim($request->descripcion),
        ]);

        return redirect()->route('cursos.index')->with('exito', "Curso '{$curso->nombre}' actualizado correctamente.");
    }

    /**
     * Sin consultas registradas: eliminación física (curso creado por error); la base de datos
     * borra en cascada sus materiales, fragmentos, preguntas y asignaciones.
     * Con consultas: se archiva (eliminado_en) para conservar el historial.
     */
    public function destroy(Request $request, Curso $curso)
    {
        $this->autorizar($request, $curso);

        if ($curso->consultas()->exists()) {
            $curso->delete();   // SoftDeletes: llena eliminado_en
            return redirect()->route('cursos.index')
                ->with('exito', 'El curso tenía consultas registradas, por eso se archivó: ya no aparece en la plataforma, pero su historial se conserva.');
        }

        $archivos = $curso->materiales()->withTrashed()->get();
        $curso->forceDelete();
        foreach ($archivos as $m) {
            Storage::disk('local')->delete($m->rutaArchivo());
        }

        return redirect()->route('cursos.index')->with('exito', 'Curso eliminado: no tenía consultas registradas.');
    }

    private function autorizar(Request $request, Curso $curso): void
    {
        abort_unless((int) $curso->docente_id === (int) $request->user()->id, 403, 'Este curso no te pertenece.');
    }
}
