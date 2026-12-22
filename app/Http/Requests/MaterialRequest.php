<?php

namespace App\Http\Requests;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esDocente() ?? false;
    }

    public function rules(): array
    {
        $reglas = [
            'titulo' => ['required', 'string', 'max:150'],
            'unidad' => ['required', Rule::in(Material::UNIDADES)],
            'tipo'   => ['required', Rule::in(array_keys(Material::TIPOS))],
        ];

        // Al registrar un material nuevo se piden además el curso y el archivo.
        // El texto manual es opcional: el contenido se extrae del PDF/DOCX.
        if ($this->isMethod('post')) {
            $reglas += [
                'curso_id'  => ['required', 'integer'],
                'contenido' => ['nullable', 'string'],
                'archivo'   => [
                    'required', 'file', 'max:2048',
                    'extensions:pdf,docx',
                    'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip,application/octet-stream',
                ],
            ];
        }
        return $reglas;
    }

    public function messages(): array
    {
        return [
            'required'           => 'Selecciona un curso, escribe el título y adjunta el archivo del documento.',
            'unidad.in'          => 'Selecciona una unidad (1, 2 o 3).',
            'tipo.in'            => 'Selecciona un tipo de material válido.',
            'archivo.extensions' => 'Solo se permiten archivos PDF o DOCX.',
            'archivo.mimetypes'  => 'Solo se permiten archivos PDF o DOCX.',
            'archivo.max'        => 'El archivo supera los 2 MB permitidos. Usa un archivo más liviano (por ejemplo, comprime el PDF o guarda el Word sin imágenes).',
            'archivo.uploaded'   => 'El archivo no se pudo subir: el tamaño máximo permitido es 2 MB. Usa un archivo más liviano y vuelve a seleccionarlo.',
        ];
    }
}
