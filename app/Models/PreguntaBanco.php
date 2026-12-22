<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pregunta del banco de autoevaluación (tabla preguntas_banco).
 */
class PreguntaBanco extends Model
{
    protected $table = 'preguntas_banco';
    public $timestamps = false;

    protected $fillable = ['curso_id', 'enunciado', 'explicacion'];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(PreguntaOpcion::class, 'pregunta_id')->orderBy('orden')->orderBy('id');
    }
}
