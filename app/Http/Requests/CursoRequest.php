<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esDocente() ?? false;
    }

    public function rules(): array
    {
        $cursoId = $this->route('curso')?->id;

        return [
            'curso'       => ['required', 'string', 'max:120'],
            // El código es único también entre cursos archivados
            'codigo'      => ['required', 'regex:/^[0-9]{5,6}$/', Rule::unique('cursos', 'codigo')->ignore($cursoId)],
            'ciclo'       => ['required', 'integer', 'between:1,10'],
            'descripcion' => ['required', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'     => 'Por favor completa todos los campos del formulario.',
            'codigo.regex' => 'El código del curso debe tener entre 5 y 6 dígitos numéricos.',
            'codigo.unique'=> 'Ya existe un curso con ese código (puede estar archivado).',
            'ciclo.between'=> 'Selecciona un ciclo entre 1 y 10.',
            'descripcion.max' => 'La descripción no debe superar los 300 caracteres.',
        ];
    }
}
