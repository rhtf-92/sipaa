<?php

namespace App\Http\Requests\Institucion;

use Illuminate\Foundation\Http\FormRequest;

class AmbienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ambienteId = $this->route('ambiente')?->getKey();

        return [
            'sede_id' => 'required|exists:sedes,id',
            'nombre' => 'required|string|max:255',
            'codigo' => 'required|string|max:50|unique:ambientes,codigo,' . $ambienteId,
            'tipo' => 'required|string|in:Aula,Laboratorio,Taller,Auditorio,Biblioteca,Otro',
            'aforo' => 'required|integer|min:1|max:500',
            'ubicacion' => 'nullable|string|max:255',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'sede_id.required' => 'Debe seleccionar una sede.',
            'sede_id.exists' => 'La sede seleccionada no existe.',
            'nombre.required' => 'El nombre del ambiente es obligatorio.',
            'codigo.required' => 'El código del ambiente es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'tipo.required' => 'El tipo de ambiente es obligatorio.',
            'tipo.in' => 'El tipo de ambiente debe ser: Aula, Laboratorio, Taller, Auditorio, Biblioteca u Otro.',
            'aforo.required' => 'El aforo es obligatorio.',
            'aforo.min' => 'El aforo debe ser al menos 1.',
        ];
    }
}
