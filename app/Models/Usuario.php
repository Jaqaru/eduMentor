<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Usuario del sistema (tabla usuarios).
 * Roles: docente, estudiante y admin. La contraseña se guarda con bcrypt
 * en la columna "clave" (no en "password", como espera Laravel por defecto).
 */
class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    // La tabla solo tiene creado_en, con valor por defecto en MySQL
    public $timestamps = false;

    protected $fillable = ['nombre', 'correo', 'clave', 'rol', 'activo'];

    protected $hidden = ['clave'];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public const ROLES = [
        'docente'    => 'Docente',
        'estudiante' => 'Estudiante',
        'admin'      => 'Administrador',
    ];

    // ---- Autenticación con la columna "clave" ----
    public function getAuthPasswordName()
    {
        return 'clave';
    }

    public function getAuthPassword()
    {
        return $this->clave;
    }

    // La tabla no tiene columna remember_token
    public function getRememberTokenName()
    {
        return '';
    }

    // ---- Roles ----
    public function esDocente(): bool
    {
        return $this->rol === 'docente';
    }

    public function esEstudiante(): bool
    {
        return $this->rol === 'estudiante';
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function nombreRol(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    // ---- Relaciones ----
    public function cursosDictados(): HasMany
    {
        return $this->hasMany(Curso::class, 'docente_id');
    }

    public function cursosAsignados(): BelongsToMany
    {
        return $this->belongsToMany(Curso::class, 'estudiante_curso', 'estudiante_id', 'curso_id')
            ->withPivot(['asignado_en', 'intentos', 'ultima_nota', 'mejor_nota', 'ultimo_intento_en']);
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'estudiante_id');
    }
}
