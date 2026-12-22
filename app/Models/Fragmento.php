<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fragmento de texto de un material (tabla fragmentos, con índice FULLTEXT).
 * La columna "pagina" guarda el número correlativo del fragmento.
 */
class Fragmento extends Model
{
    protected $table = 'fragmentos';
    public $timestamps = false;

    protected $fillable = ['material_id', 'pagina', 'texto'];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id')->withTrashed();
    }
}
