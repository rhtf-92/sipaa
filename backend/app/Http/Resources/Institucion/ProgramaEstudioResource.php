<?php

namespace App\Http\Resources\Institucion;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramaEstudioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'nivel_formativo' => $this->nivel_formativo,
            'resolucion_autorizacion' => $this->resolucion_autorizacion,
            'activo' => $this->activo,
            'planes_estudio_count' => $this->whenCounted('planesEstudio'),
            'planes_estudio' => PlanEstudioResource::collection($this->whenLoaded('planesEstudio')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
