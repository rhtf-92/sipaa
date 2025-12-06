<?php

namespace App\Http\Resources\Institucion;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanEstudioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'programa_estudio_id' => $this->programa_estudio_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'creditos_totales' => $this->creditos_totales,
            'horas_totales' => $this->horas_totales,
            'fecha_aprobacion' => $this->fecha_aprobacion?->format('Y-m-d'),
            'resolucion' => $this->resolucion,
            'activo' => $this->activo,
            'programa_estudio' => new ProgramaEstudioResource($this->whenLoaded('programaEstudio')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
