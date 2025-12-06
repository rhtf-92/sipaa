<?php

namespace App\Http\Resources\Admision;

use App\Http\Resources\Institucion\ProgramaEstudioResource;
use App\Http\Resources\Institucion\SedeResource;
use App\Http\Resources\Institucion\TurnoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MetaAdmisionResource extends JsonResource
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
            'vacantes' => $this->vacantes,
            'vacantes_ocupadas' => $this->vacantes_ocupadas,
            'vacantes_disponibles' => $this->vacantes_disponibles,
            'activo' => $this->activo,
            'proceso_admision' => new ProcesoAdmisionResource($this->whenLoaded('procesoAdmision')),
            'programa_estudio' => new ProgramaEstudioResource($this->whenLoaded('programaEstudio')),
            'sede' => new SedeResource($this->whenLoaded('sede')),
            'modalidad_admision' => new ModalidadAdmisionResource($this->whenLoaded('modalidadAdmision')),
            'turno' => new TurnoResource($this->whenLoaded('turno')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
