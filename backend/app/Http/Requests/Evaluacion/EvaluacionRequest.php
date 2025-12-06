<?php

namespace App\Http\Requests\Evaluacion;

use Illuminate\Foundation\Http\FormRequest;

class EvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
            'unidad_didactica_id' => 'required|exists:unidades_didacticas,id',
            'capacidad_id' => 'nullable|exists:capacidades,id',
            'docente_id' => 'required|exists:docentes,id',
            'nombre' => 'required|string|max:255',
            'codigo' => 'required|string|max:50',
            'tipo' => 'required|in:Examen,Practica,Trabajo,Exposicion,Proyecto,Otro',
            'fecha_programada' => 'required|date',
            'fecha_cierre' => 'nullable|date|after_or_equal:fecha_programada',
            'nota_maxima' => 'numeric|min:1|max:100',
            'peso' => 'numeric|min:0|max:100',
            'descripcion' => 'nullable|string',
            'estado' => 'in:Programada,EnCurso,Cerrada,Anulada',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'periodo_clase_id.required' => 'El periodo de clase es obligatorio.',
            'unidad_didactica_id.required' => 'La unidad didáctica es obligatoria.',
            'docente_id.required' => 'El docente es obligatorio.',
            'nombre.required' => 'El nombre de la evaluación es obligatorio.',
            'codigo.required' => 'El código es obligatorio.',
            'tipo.required' => 'El tipo de evaluación es obligatorio.',
            'fecha_programada.required' => 'La fecha programada es obligatoria.',
        ];
    }
}
