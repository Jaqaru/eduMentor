<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Support\Collection;

/**
 * Cursos visibles para cada usuario y verificación de acceso en el servidor.
 * - Docente: los cursos que dicta.
 * - Estudiante: los cursos en los que está asignado (estudiante_curso).
 * - Administrador: ninguno (gestiona usuarios, no cursos).
 */
class AccesoCursos
{
    public function cursosDe(Usuario $usuario): Collection
    {
        $conteos = ['materiales as num_materiales', 'preguntas as num_preguntas'];

        if ($usuario->esDocente()) {
            return Curso::where('docente_id', $usuario->id)->withCount($conteos)->orderBy('id')->get();
        }
        if ($usuario->esEstudiante()) {
            return $usuario->cursosAsignados()->withCount($conteos)->orderBy('cursos.id')->get();
        }
        return collect();
    }

    public function ids(Collection $cursos): array
    {
        return $cursos->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function puedeAcceder(Usuario $usuario, int $cursoId): bool
    {
        if ($cursoId <= 0) {
            return false;
        }
        if ($usuario->esDocente()) {
            return Curso::where('id', $cursoId)->where('docente_id', $usuario->id)->exists();
        }
        if ($usuario->esEstudiante()) {
            return $usuario->cursosAsignados()->where('cursos.id', $cursoId)->exists();
        }
        return false;
    }

    // Curso elegido en el filtro si el usuario tiene acceso; si no, el primero de sus cursos
    public function cursoElegido(Usuario $usuario, Collection $cursos, int $cursoId): int
    {
        if ($this->puedeAcceder($usuario, $cursoId)) {
            return $cursoId;
        }
        return (int) ($cursos->first()->id ?? 0);
    }
}
