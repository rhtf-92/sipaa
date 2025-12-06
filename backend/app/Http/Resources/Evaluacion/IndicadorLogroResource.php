<?php

namespace App\Http\Resources\Evaluacion;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndicadorLogroResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'capacidad_id' => $this->capacidad_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'descripcion' => $this->descripcion,
            'peso' => $this->peso,
            'orden' => $this->orden,
            'activo' => $this->activo,
            'capacidad' => new CapacidadResource($this->whenLoaded('capacidad')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
