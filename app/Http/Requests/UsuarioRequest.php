<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['correo' => strtolower(trim((string) $this->input('correo')))]);
    }

    public function rules(): array
    {
        $usuarioId = $this->route('usuario')?->id;
        $reglas = [
            'nombre' => ['required', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:100', Rule::unique('usuarios', 'correo')->ignore($usuarioId)],
        ];
        // Al crear se piden además el rol y la contraseña inicial
        if ($this->isMethod('post')) {
            $reglas['rol'] = ['required', Rule::in(['docente', 'estudiante'])];
            $reglas['clave'] = ['required', 'string', 'min:6'];
        }
        return $reglas;
    }

    public function messages(): array
    {
        return [
            'required'      => 'Completa el nombre, un correo válido y el rol (docente o estudiante).',
            'correo.email'  => 'Ingresa un correo válido.',
            'correo.unique' => 'Ya existe una cuenta con ese correo.',
            'clave.min'     => 'La contraseña inicial debe tener al menos 6 caracteres.',
        ];
    }
}
