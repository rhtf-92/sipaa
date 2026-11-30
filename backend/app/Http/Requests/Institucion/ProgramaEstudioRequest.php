<?php

namespace App\Http\Requests\Institucion;

use Illuminate\Foundation\Http\FormRequest;

class ProgramaEstudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $programaId = $this->route('programa')?->getKey();

        return [
            'nombre' => 'required|string|max:255',
            'codigo' => 'required|string|max:50|unique:programas_estudio,codigo,' . $programaId,
            'nivel_formativo' => 'required|string|max:100',
            'resolucion_autorizacion' => 'nullable|string|max:100',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del programa es obligatorio.',
            'codigo.required' => 'El código del programa es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'nivel_formativo.required' => 'El nivel formativo es obligatorio.',
        ];
    }
}
