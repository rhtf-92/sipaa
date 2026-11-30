<?php

namespace App\Http\Requests\Evaluacion;

use Illuminate\Foundation\Http\FormRequest;

class AsistenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'horario_academico_id' => 'required|exists:horarios_academicos,id',
            'estudiante_id' => 'required|exists:estudiantes,id',
            'matricula_id' => 'required|exists:matriculas,id',
            'fecha' => 'required|date_format:Y-m-d',
            'estado' => 'required|in:Presente,Ausente,Tardanza,Justificado',
            'observaciones' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'horario_academico_id.required' => 'El horario académico es obligatorio.',
            'estudiante_id.required' => 'El estudiante es obligatorio.',
            'matricula_id.required' => 'La matrícula es obligatoria.',
            'fecha.required' => 'La fecha es obligatoria.',
            'estado.required' => 'El estado de asistencia es obligatorio.',
        ];
    }
}
