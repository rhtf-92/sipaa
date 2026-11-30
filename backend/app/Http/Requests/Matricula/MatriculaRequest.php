<?php

namespace App\Http\Requests\Matricula;

use Illuminate\Foundation\Http\FormRequest;

class MatriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estudiante_id' => 'required|exists:estudiantes,id',
            'periodo_lectivo_id' => 'required|exists:periodos_lectivos,id',
            'periodo_clase_id' => 'nullable|exists:periodos_clases,id',
            'turno_id' => 'required|exists:turnos,id',
            'ciclo' => 'required|integer|min:1|max:10',
            'seccion' => 'string|max:10',
            'fecha_matricula' => 'required|date',
            'tipo' => 'in:Regular,Extemporanea,Reingreso,Traslado',
            'condicion' => 'in:Nuevo,Promovido,Repitente,Reingresante',
            'estado' => 'in:Pendiente,Matriculado,Anulado,Reservado',
            'observaciones' => 'nullable|string',
            'monto_matricula' => 'numeric|min:0',
            'pago_verificado' => 'boolean',
            'numero_comprobante' => 'nullable|string|max:50',
            'activo' => 'boolean',
            // Detalle de matrícula (opcional, para crear con detalle)
            'unidades_didacticas' => 'nullable|array|max:100',
            'unidades_didacticas.*.unidad_didactica_id' => 'required_with:unidades_didacticas|distinct|exists:unidades_didacticas,id',
            'unidades_didacticas.*.horario_academico_id' => 'nullable|exists:horarios_academicos,id',
        ];
    }

    public function messages(): array
    {
        return [
            'estudiante_id.required' => 'El estudiante es obligatorio.',
            'periodo_lectivo_id.required' => 'El periodo lectivo es obligatorio.',
            'turno_id.required' => 'El turno es obligatorio.',
            'ciclo.required' => 'El ciclo es obligatorio.',
            'fecha_matricula.required' => 'La fecha de matrícula es obligatoria.',
        ];
    }
}
