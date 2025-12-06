<?php

namespace App\Http\Resources\Planificacion;

use App\Http\Resources\Institucion\PeriodoLectivoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodoClaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'periodo_lectivo_id' => $this->periodo_lectivo_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'fecha_inicio' => $this->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $this->fecha_fin?->format('Y-m-d'),
            'numero_orden' => $this->numero_orden,
            'activo' => $this->activo,
            'periodo_lectivo' => new PeriodoLectivoResource($this->whenLoaded('periodoLectivo')),
            'horarios_count' => $this->whenCounted('horariosAcademicos'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
