<?php

namespace App\Http\Requests\Evaluacion;

use Illuminate\Foundation\Http\FormRequest;

class NotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'evaluacion_id' => 'required|exists:evaluaciones,id',
            'estudiante_id' => 'required|exists:estudiantes,id',
            'matricula_id' => 'required|exists:matriculas,id',
            'nota' => 'nullable|numeric|min:0|max:20',
            'observaciones' => 'nullable|string',
            'estado' => 'in:Pendiente,Registrada,Justificada,Recuperada',
        ];
    }

    public function messages(): array
    {
        return [
            'evaluacion_id.required' => 'La evaluación es obligatoria.',
            'estudiante_id.required' => 'El estudiante es obligatorio.',
            'matricula_id.required' => 'La matrícula es obligatoria.',
            'nota.min' => 'La nota no puede ser menor a 0.',
            'nota.max' => 'La nota no puede ser mayor a 20.',
        ];
    }
}
