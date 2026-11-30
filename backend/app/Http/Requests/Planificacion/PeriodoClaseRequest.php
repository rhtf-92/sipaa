<?php

namespace App\Http\Requests\Planificacion;

use Illuminate\Foundation\Http\FormRequest;

class PeriodoClaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $periodoClaseId = $this->route('periodo_clase')?->getKey();

        return [
            'periodo_lectivo_id' => 'required|exists:periodos_lectivos,id',
            'nombre' => 'required|string|max:100',
            'codigo' => 'required|string|max:50|unique:periodos_clases,codigo,' . $periodoClaseId,
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after:fecha_inicio',
            'numero_orden' => 'integer|min:1|max:10',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'periodo_lectivo_id.required' => 'Debe seleccionar un periodo lectivo.',
            'periodo_lectivo_id.exists' => 'El periodo lectivo seleccionado no existe.',
            'nombre.required' => 'El nombre del periodo de clases es obligatorio.',
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
        ];
    }
}
