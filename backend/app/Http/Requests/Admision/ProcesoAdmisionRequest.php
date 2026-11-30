<?php

namespace App\Http\Requests\Admision;

use Illuminate\Foundation\Http\FormRequest;

class ProcesoAdmisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $procesoId = $this->route('proceso')?->getKey();

        return [
            'periodo_lectivo_id' => 'required|exists:periodos_lectivos,id',
            'nombre' => 'required|string|max:150',
            'codigo' => 'required|string|max:50|unique:procesos_admision,codigo,' . $procesoId,
            'fecha_inicio_inscripcion' => 'required|date',
            'fecha_fin_inscripcion' => 'required|date|after_or_equal:fecha_inicio_inscripcion',
            'fecha_examen' => 'nullable|date|after:fecha_fin_inscripcion',
            'fecha_publicacion_resultados' => 'nullable|date|after_or_equal:fecha_examen',
            'estado' => 'in:Planificado,Inscripciones,EnExamen,Evaluando,Publicado,Cerrado',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'periodo_lectivo_id.required' => 'Debe seleccionar un periodo lectivo.',
            'nombre.required' => 'El nombre del proceso es obligatorio.',
            'codigo.required' => 'El código es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'fecha_inicio_inscripcion.required' => 'La fecha de inicio de inscripción es obligatoria.',
            'fecha_fin_inscripcion.required' => 'La fecha de fin de inscripción es obligatoria.',
            'fecha_fin_inscripcion.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'fecha_examen.after' => 'La fecha de examen debe ser posterior a la fecha de fin de inscripción.',
        ];
    }
}
