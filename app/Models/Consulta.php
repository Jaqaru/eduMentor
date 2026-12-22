<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Consulta de un estudiante al asistente (tabla consultas).
 * Guarda los parámetros de ejecución para reproducir el experimento.
 */
class Consulta extends Model
{
    protected $table = 'consultas';
    public $timestamps = false;

    protected $fillable = [
        'estudiante_id', 'curso_id', 'pregunta', 'respuesta', 'modalidad', 'modelo',
        'temperatura', 'max_tokens', 'top_k', 'umbral', 'tiempo_ms', 'abstencion', 'es_experimento',
    ];

    protected $casts = [
        'abstencion'     => 'boolean',
        'es_experimento' => 'boolean',
    ];

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'estudiante_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id')->withTrashed();
    }

    // Fragmentos usados como fuente, con su puntaje y posición
    public function fuentes(): BelongsToMany
    {
        return $this->belongsToMany(Fragmento::class, 'consulta_fuentes', 'consulta_id', 'fragmento_id')
            ->withPivot(['puntaje', 'posicion'])
            ->orderByPivot('posicion');
    }

    public function valoracion(): HasOne
    {
        return $this->hasOne(Valoracion::class, 'consulta_id');
    }
}
