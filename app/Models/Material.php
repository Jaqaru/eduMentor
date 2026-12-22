<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Material académico autorizado (tabla materiales).
 * Retirar = eliminación lógica en eliminado_en: deja de usarse en el
 * asistente, pero sus fragmentos se conservan para el historial.
 */
class Material extends Model
{
    use SoftDeletes;

    public const DELETED_AT = 'eliminado_en';

    public const UNIDADES = ['Unidad 1', 'Unidad 2', 'Unidad 3'];

    public const TIPOS = [
        'Separata'     => 'Separata de teoría',
        'Diapositivas' => 'Diapositivas de clase',
        'Guía'         => 'Guía de laboratorio / taller',
        'Artículo'     => 'Artículo científico',
        'Reglamento'   => 'Reglamento o sílabo',
    ];

    protected $table = 'materiales';
    public $timestamps = false;

    protected $fillable = ['curso_id', 'titulo', 'unidad', 'tipo', 'archivo'];

    protected $casts = [
        'eliminado_en' => 'datetime',
    ];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id')->withTrashed();
    }

    public function fragmentos(): HasMany
    {
        return $this->hasMany(Fragmento::class, 'material_id')->orderBy('pagina')->orderBy('id');
    }

    // Ruta del archivo dentro del disco privado (storage/app/private/materiales)
    public function rutaArchivo(): string
    {
        return 'materiales/' . basename($this->archivo);
    }
}
