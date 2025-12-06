<?php

namespace App\Http\Requests\Planificacion;

use App\Models\HorarioAcademico;
use Illuminate\Foundation\Http\FormRequest;

class HorarioAcademicoRequest extends FormRequest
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
            'docente_id' => 'required|exists:docentes,id',
            'ambiente_id' => 'required|exists:ambientes,id',
            'turno_id' => 'required|exists:turnos,id',
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'ciclo' => 'required|integer|min:1|max:10',
            'seccion' => 'required|string|max:10',
            'dia_semana' => 'required|in:Lunes,Martes,Miércoles,Jueves,Viernes,Sábado,Domingo',
            'hora_inicio' => 'required|date_format:H:i:s',
            'hora_fin' => 'required|date_format:H:i:s|after:hora_inicio',
            'capacidad_maxima' => 'integer|min:1|max:100',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'periodo_clase_id.required' => 'Debe seleccionar un periodo de clases.',
            'unidad_didactica_id.required' => 'Debe seleccionar una unidad didáctica.',
            'docente_id.required' => 'Debe seleccionar un docente.',
            'ambiente_id.required' => 'Debe seleccionar un ambiente.',
            'turno_id.required' => 'Debe seleccionar un turno.',
            'programa_estudio_id.required' => 'Debe seleccionar un programa de estudio.',
            'ciclo.required' => 'El ciclo es obligatorio.',
            'seccion.required' => 'La sección es obligatoria.',
            'dia_semana.required' => 'El día de la semana es obligatorio.',
            'dia_semana.in' => 'El día de la semana no es válido.',
            'hora_inicio.required' => 'La hora de inicio es obligatoria.',
            'hora_fin.required' => 'La hora de fin es obligatoria.',
            'hora_fin.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    /**
     * Validación adicional para conflictos de horario
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any()) {
                return;
            }

            $horarioId = $this->route('horario_academico')?->id;
            $docenteId = $this->input('docente_id');
            $ambienteId = $this->input('ambiente_id');
            $dia = $this->input('dia_semana');
            $horaInicio = $this->input('hora_inicio');
            $horaFin = $this->input('hora_fin');

            // Verificar conflicto de docente
            if (HorarioAcademico::tieneConflictoDocente($docenteId, $dia, $horaInicio, $horaFin, $horarioId)) {
                $validator->errors()->add('docente_id', 'El docente ya tiene un horario asignado en ese horario.');
            }

            // Verificar conflicto de ambiente
            if (HorarioAcademico::tieneConflictoAmbiente($ambienteId, $dia, $horaInicio, $horaFin, $horarioId)) {
                $validator->errors()->add('ambiente_id', 'El ambiente ya está ocupado en ese horario.');
            }
        });
    }
}
