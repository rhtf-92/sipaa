<?php

namespace App\Http\Requests\Admision;

use Illuminate\Foundation\Http\FormRequest;

class MetaAdmisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'proceso_admision_id' => 'required|exists:procesos_admision,id',
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'sede_id' => 'required|exists:sedes,id',
            'modalidad_admision_id' => 'required|exists:modalidades_admision,id',
            'turno_id' => 'required|exists:turnos,id',
            'vacantes' => 'required|integer|min:1|max:500',
            'vacantes_ocupadas' => 'integer|min:0',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'proceso_admision_id.required' => 'El proceso de admisión es obligatorio.',
            'programa_estudio_id.required' => 'El programa de estudio es obligatorio.',
            'sede_id.required' => 'La sede es obligatoria.',
            'modalidad_admision_id.required' => 'La modalidad de admisión es obligatoria.',
            'turno_id.required' => 'El turno es obligatorio.',
            'vacantes.required' => 'El número de vacantes es obligatorio.',
            'vacantes.min' => 'Debe haber al menos 1 vacante.',
        ];
    }
}
