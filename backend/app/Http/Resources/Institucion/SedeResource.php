<?php

namespace App\Http\Resources\Institucion;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SedeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'direccion' => $this->direccion,
            'telefono' => $this->telefono,
            'responsable' => $this->when(!$request->is('api/public/*'), $this->responsable),
            'activo' => $this->activo,
            'ambientes_count' => $this->whenCounted('ambientes'),
            'ambientes' => AmbienteResource::collection($this->whenLoaded('ambientes')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
