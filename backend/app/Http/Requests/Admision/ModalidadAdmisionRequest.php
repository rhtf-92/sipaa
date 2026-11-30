<?php

namespace App\Http\Requests\Admision;

use Illuminate\Foundation\Http\FormRequest;

class ModalidadAdmisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $modalidadId = $this->route('modalidad')?->getKey();

        return [
            'nombre' => 'required|string|max:100',
            'codigo' => 'required|string|max:20|unique:modalidades_admision,codigo,' . $modalidadId,
            'descripcion' => 'nullable|string',
            'requiere_examen' => 'boolean',
            'es_exonerado' => 'boolean',
            'puntaje_minimo' => 'numeric|min:0|max:100',
            'orden' => 'integer|min:1',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la modalidad es obligatorio.',
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
        ];
    }
}
