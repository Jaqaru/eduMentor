<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Valoración de utilidad y reporte de calidad de una consulta (tabla valoraciones).
 */
class Valoracion extends Model
{
    public const UTILIDADES = ['util', 'parcial', 'no_util'];
    public const REPORTES = ['incorrecta', 'incompleta', 'fuente_no_relacionada', 'no_sustentada'];

    protected $table = 'valoraciones';
    public $timestamps = false;

    protected $fillable = ['consulta_id', 'utilidad', 'reporte'];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class, 'consulta_id');
    }
}
