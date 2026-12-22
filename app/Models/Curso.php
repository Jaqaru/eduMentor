<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Curso dictado por un docente (tabla cursos).
 * Archivado = eliminación lógica en la columna eliminado_en.
 */
class Curso extends Model
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    protected $table = 'cursos';
    public $timestamps = false;

    protected $fillable = ['docente_id', 'codigo', 'nombre', 'ciclo', 'descripcion'];

    protected $casts = [
        'eliminado_en' => 'datetime',
    ];

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'docente_id');
    }

    public function estudiantes(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'estudiante_curso', 'curso_id', 'estudiante_id')
            ->withPivot(['asignado_en', 'intentos', 'ultima_nota', 'mejor_nota', 'ultimo_intento_en']);
    }

    public function materiales(): HasMany
    {
        return $this->hasMany(Material::class, 'curso_id');
    }

    public function preguntas(): HasMany
    {
        return $this->hasMany(PreguntaBanco::class, 'curso_id');
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'curso_id');
    }
}
