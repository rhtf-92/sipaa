<?php

namespace App\Http\Requests\Institucion;

use Illuminate\Foundation\Http\FormRequest;

class SedeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sedeId = $this->route('sede')?->getKey();
        
        return [
            'nombre' => 'required|string|max:255',
            'codigo' => 'required|string|max:50|unique:sedes,codigo,' . $sedeId,
            'direccion' => 'nullable|string|max:500',
            'telefono' => 'nullable|string|max:20',
            'responsable' => 'nullable|string|max:255',
            'activo' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la sede es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder 255 caracteres.',
            'codigo.required' => 'El código de la sede es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado por otra sede.',
            'codigo.max' => 'El código no puede exceder 50 caracteres.',
            'direccion.max' => 'La dirección no puede exceder 500 caracteres.',
            'telefono.max' => 'El teléfono no puede exceder 20 caracteres.',
            'responsable.max' => 'El nombre del responsable no puede exceder 255 caracteres.',
        ];
    }
}
