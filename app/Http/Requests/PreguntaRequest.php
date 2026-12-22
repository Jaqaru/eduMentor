<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreguntaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esDocente() ?? false;
    }

    public function rules(): array
    {
        return [
            'curso_id'        => ['required', 'integer'],
            'enunciado'       => ['required', 'string'],
            'opcion_correcta' => ['required', 'string', 'max:255'],
            'distractor1'     => ['required', 'string', 'max:255'],
            'distractor2'     => ['nullable', 'string', 'max:255'],
            'distractor3'     => ['nullable', 'string', 'max:255'],
            'explicacion'     => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Por favor completa el enunciado, la respuesta correcta y al menos una opción incorrecta.',
            'max'      => 'Cada alternativa debe tener como máximo 255 caracteres.',
        ];
    }
}
