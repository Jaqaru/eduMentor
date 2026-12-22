<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alternativa de una pregunta del banco (tabla pregunta_opciones).
 */
class PreguntaOpcion extends Model
{
    protected $table = 'pregunta_opciones';
    public $timestamps = false;

    protected $fillable = ['pregunta_id', 'texto', 'es_correcta', 'orden'];

    protected $casts = [
        'es_correcta' => 'boolean',
    ];

    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(PreguntaBanco::class, 'pregunta_id');
    }
}
