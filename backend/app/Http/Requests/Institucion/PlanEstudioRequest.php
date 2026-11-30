<?php

namespace App\Http\Requests\Institucion;

use Illuminate\Foundation\Http\FormRequest;

class PlanEstudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $planId = $this->route('plan')?->getKey();

        return [
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'nombre' => 'required|string|max:255',
            'codigo' => 'required|string|max:50|unique:planes_estudio,codigo,' . $planId,
            'creditos_totales' => 'required|integer|min:1|max:500',
            'horas_totales' => 'required|integer|min:1|max:10000',
            'fecha_aprobacion' => 'required|date',
            'resolucion' => 'nullable|string|max:100',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'programa_estudio_id.required' => 'Debe seleccionar un programa de estudio.',
            'programa_estudio_id.exists' => 'El programa de estudio seleccionado no existe.',
            'nombre.required' => 'El nombre del plan es obligatorio.',
            'codigo.required' => 'El código del plan es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'creditos_totales.required' => 'Los créditos totales son obligatorios.',
            'creditos_totales.min' => 'Los créditos deben ser al menos 1.',
            'horas_totales.required' => 'Las horas totales son obligatorias.',
            'fecha_aprobacion.required' => 'La fecha de aprobación es obligatoria.',
            'fecha_aprobacion.date' => 'La fecha de aprobación debe ser una fecha válida.',
        ];
    }
}
