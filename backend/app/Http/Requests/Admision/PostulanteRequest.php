<?php

namespace App\Http\Requests\Admision;

use App\Models\MetaAdmision;
use Illuminate\Foundation\Http\FormRequest;

class PostulanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $postulanteId = $this->route('postulante')?->getKey();

        $rules = [
            'proceso_admision_id' => 'required|exists:procesos_admision,id',
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'sede_id' => 'required|exists:sedes,id',
            'modalidad_admision_id' => 'required|exists:modalidades_admision,id',
            'turno_id' => 'required|exists:turnos,id',
            // Datos personales
            'numero_documento' => 'required|string|max:20',
            'tipo_documento' => 'required|string|in:DNI,CE,Pasaporte',
            'apellido_paterno' => 'required|string|max:100',
            'apellido_materno' => 'required|string|max:100',
            'nombres' => 'required|string|max:150',
            'fecha_nacimiento' => 'required|date|before:today',
            'sexo' => 'required|in:M,F',
            'email' => 'required|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'distrito' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'departamento' => 'nullable|string|max:100',
            // Datos académicos
            'colegio_procedencia' => 'nullable|string|max:255',
            'anio_egreso' => 'nullable|integer|min:1990|max:' . (date('Y') + 1),
            // Estado
            'canal_registro' => 'in:Web,Presencial',
            'estado' => 'in:Inscrito,Evaluado,Aprobado,Desaprobado,Ingresante,Anulado',
            'puntaje_examen' => 'nullable|numeric|min:0|max:100',
            'orden_merito' => 'nullable|integer|min:1',
            'observaciones' => 'nullable|string',
            'activo' => 'boolean',
        ];

        if ($this->routeIs('public.postulantes.store')) {
            foreach (['canal_registro', 'estado', 'puntaje_examen', 'orden_merito', 'observaciones', 'activo'] as $field) {
                $rules[$field] = ['prohibited'];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'proceso_admision_id.required' => 'El proceso de admisión es obligatorio.',
            'programa_estudio_id.required' => 'El programa de estudio es obligatorio.',
            'sede_id.required' => 'La sede es obligatoria.',
            'modalidad_admision_id.required' => 'La modalidad de admisión es obligatoria.',
            'turno_id.required' => 'El turno es obligatorio.',
            'numero_documento.required' => 'El número de documento es obligatorio.',
            'tipo_documento.required' => 'El tipo de documento es obligatorio.',
            'apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'apellido_materno.required' => 'El apellido materno es obligatorio.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'sexo.required' => 'El sexo es obligatorio.',
            'email.required' => 'El email es obligatorio.',
            'email.email' => 'El email debe ser válido.',
        ];
    }

    /**
     * Validación adicional para verificar vacantes disponibles
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any() || $this->route('postulante')) {
                return; // Skip si hay errores o es actualización
            }

            // Verificar si hay vacantes disponibles
            $meta = MetaAdmision::where('proceso_admision_id', $this->input('proceso_admision_id'))
                ->where('programa_estudio_id', $this->input('programa_estudio_id'))
                ->where('sede_id', $this->input('sede_id'))
                ->where('modalidad_admision_id', $this->input('modalidad_admision_id'))
                ->where('turno_id', $this->input('turno_id'))
                ->where('activo', true)
                ->first();

            if (!$meta) {
                $validator->errors()->add('programa_estudio_id', 'No existe meta de admisión para esta combinación de programa, sede, modalidad y turno.');
                return;
            }

            if (!$meta->tieneVacantes()) {
                $validator->errors()->add('programa_estudio_id', 'No hay vacantes disponibles para esta opción.');
            }
        });
    }
}
