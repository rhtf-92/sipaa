<?php

namespace App\Http\Requests\Planificacion;

use Illuminate\Foundation\Http\FormRequest;

class UnidadDidacticaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unidadId = $this->route('unidad_didactica')?->getKey();

        return [
            'plan_estudio_id' => 'required|exists:planes_estudio,id',
            'nombre' => 'required|string|max:255',
            'codigo' => 'required|string|max:50|unique:unidades_didacticas,codigo,' . $unidadId,
            'creditos' => 'required|integer|min:0|max:20',
            'horas_teoria' => 'required|integer|min:0|max:100',
            'horas_practica' => 'required|integer|min:0|max:100',
            'ciclo' => 'required|integer|min:1|max:10',
            'tipo' => 'required|string|in:Obligatorio,Electivo',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'plan_estudio_id.required' => 'Debe seleccionar un plan de estudio.',
            'plan_estudio_id.exists' => 'El plan de estudio seleccionado no existe.',
            'nombre.required' => 'El nombre de la unidad didáctica es obligatorio.',
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'creditos.required' => 'Los créditos son obligatorios.',
            'horas_teoria.required' => 'Las horas de teoría son obligatorias.',
            'horas_practica.required' => 'Las horas de práctica son obligatorias.',
            'ciclo.required' => 'El ciclo es obligatorio.',
            'tipo.required' => 'El tipo de unidad es obligatorio.',
            'tipo.in' => 'El tipo debe ser Obligatorio o Electivo.',
        ];
    }
}
