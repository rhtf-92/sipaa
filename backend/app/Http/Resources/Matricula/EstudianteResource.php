<?php

namespace App\Http\Resources\Matricula;

use App\Http\Resources\Institucion\ProgramaEstudioResource;
use App\Http\Resources\Institucion\SedeResource;
use App\Http\Resources\Institucion\TurnoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EstudianteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $showPersonalDetails = $request->attributes->get('academic_access') !== 'docente';

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'programa_estudio_id' => $this->programa_estudio_id,
            'sede_id' => $this->sede_id,
            'turno_id' => $this->turno_id,
            'postulante_id' => $this->postulante_id,
            'codigo' => $this->codigo,
            // Datos personales
            'numero_documento' => $this->when($showPersonalDetails, fn () => $this->numero_documento),
            'tipo_documento' => $this->when($showPersonalDetails, fn () => $this->tipo_documento),
            'apellido_paterno' => $this->apellido_paterno,
            'apellido_materno' => $this->apellido_materno,
            'nombres' => $this->nombres,
            'nombre_completo' => $this->nombre_completo,
            'fecha_nacimiento' => $this->when($showPersonalDetails, fn () => $this->fecha_nacimiento?->format('Y-m-d')),
            'sexo' => $this->sexo,
            'email' => $this->when($showPersonalDetails, fn () => $this->email),
            'telefono' => $this->when($showPersonalDetails, fn () => $this->telefono),
            'direccion' => $this->when($showPersonalDetails, fn () => $this->direccion),
            'distrito' => $this->when($showPersonalDetails, fn () => $this->distrito),
            'provincia' => $this->when($showPersonalDetails, fn () => $this->provincia),
            'departamento' => $this->when($showPersonalDetails, fn () => $this->departamento),
            // Datos académicos
            'ciclo_actual' => $this->ciclo_actual,
            'seccion' => $this->seccion,
            'fecha_ingreso' => $this->fecha_ingreso?->format('Y-m-d'),
            'anio_ingreso' => $this->anio_ingreso,
            'estado' => $this->estado,
            'observaciones' => $this->when($showPersonalDetails, fn () => $this->observaciones),
            'activo' => $this->activo,
            // Relaciones
            'programa_estudio' => new ProgramaEstudioResource($this->whenLoaded('programaEstudio')),
            'sede' => new SedeResource($this->whenLoaded('sede')),
            'turno' => new TurnoResource($this->whenLoaded('turno')),
            'matriculas_count' => $this->whenCounted('matriculas'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
