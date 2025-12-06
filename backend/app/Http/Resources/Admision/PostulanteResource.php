<?php

namespace App\Http\Resources\Admision;

use App\Http\Resources\Institucion\ProgramaEstudioResource;
use App\Http\Resources\Institucion\SedeResource;
use App\Http\Resources\Institucion\TurnoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostulanteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'proceso_admision_id' => $this->proceso_admision_id,
            'programa_estudio_id' => $this->programa_estudio_id,
            'sede_id' => $this->sede_id,
            'modalidad_admision_id' => $this->modalidad_admision_id,
            'turno_id' => $this->turno_id,
            // Datos de identificación
            'codigo_postulante' => $this->codigo_postulante,
            'numero_documento' => $this->numero_documento,
            'tipo_documento' => $this->tipo_documento,
            // Datos personales
            'apellido_paterno' => $this->apellido_paterno,
            'apellido_materno' => $this->apellido_materno,
            'nombres' => $this->nombres,
            'nombre_completo' => $this->nombre_completo,
            'fecha_nacimiento' => $this->fecha_nacimiento?->format('Y-m-d'),
            'sexo' => $this->sexo,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'distrito' => $this->distrito,
            'provincia' => $this->provincia,
            'departamento' => $this->departamento,
            // Datos académicos
            'colegio_procedencia' => $this->colegio_procedencia,
            'anio_egreso' => $this->anio_egreso,
            // Estado
            'canal_registro' => $this->canal_registro,
            'estado' => $this->estado,
            'puntaje_examen' => $this->puntaje_examen,
            'orden_merito' => $this->orden_merito,
            'observaciones' => $this->observaciones,
            'activo' => $this->activo,
            // Relaciones
            'proceso_admision' => new ProcesoAdmisionResource($this->whenLoaded('procesoAdmision')),
            'programa_estudio' => new ProgramaEstudioResource($this->whenLoaded('programaEstudio')),
            'sede' => new SedeResource($this->whenLoaded('sede')),
            'modalidad_admision' => new ModalidadAdmisionResource($this->whenLoaded('modalidadAdmision')),
            'turno' => new TurnoResource($this->whenLoaded('turno')),
            'distribucion_evaluacion' => new DistribucionEvaluacionResource($this->whenLoaded('distribucionEvaluacion')),
            'resultados' => ResultadoAdmisionResource::collection($this->whenLoaded('resultados')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
