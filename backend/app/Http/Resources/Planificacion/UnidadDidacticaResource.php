<?php

namespace App\Http\Resources\Planificacion;

use App\Http\Resources\Institucion\PlanEstudioResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadDidacticaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plan_estudio_id' => $this->plan_estudio_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'creditos' => $this->creditos,
            'horas_teoria' => $this->horas_teoria,
            'horas_practica' => $this->horas_practica,
            'total_horas' => $this->total_horas,
            'ciclo' => $this->ciclo,
            'tipo' => $this->tipo,
            'activo' => $this->activo,
            'plan_estudio' => new PlanEstudioResource($this->whenLoaded('planEstudio')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
