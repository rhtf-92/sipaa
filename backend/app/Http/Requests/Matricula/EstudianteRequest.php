<?php

namespace App\Http\Requests\Matricula;

use Illuminate\Foundation\Http\FormRequest;

class EstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $estudianteId = $this->route('estudiante')?->getKey();

        return [
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'sede_id' => 'required|exists:sedes,id',
            'turno_id' => 'required|exists:turnos,id',
            'postulante_id' => 'nullable|exists:postulantes,id',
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
            'ciclo_actual' => 'integer|min:1|max:10',
            'seccion' => 'string|max:10',
            'fecha_ingreso' => 'required|date',
            'anio_ingreso' => 'required|integer|min:2000|max:' . (date('Y') + 1),
            // Estado
            'estado' => 'in:Activo,Egresado,Retirado,Licencia,Trasladado',
            'observaciones' => 'nullable|string',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'programa_estudio_id.required' => 'El programa de estudio es obligatorio.',
            'sede_id.required' => 'La sede es obligatoria.',
            'turno_id.required' => 'El turno es obligatorio.',
            'numero_documento.required' => 'El número de documento es obligatorio.',
            'apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'apellido_materno.required' => 'El apellido materno es obligatorio.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'sexo.required' => 'El sexo es obligatorio.',
            'email.required' => 'El email es obligatorio.',
            'fecha_ingreso.required' => 'La fecha de ingreso es obligatoria.',
            'anio_ingreso.required' => 'El año de ingreso es obligatorio.',
        ];
    }
}
