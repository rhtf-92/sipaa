<?php

namespace App\Http\Resources\Matricula;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConstanciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estudiante_id' => $this->estudiante_id,
            'matricula_id' => $this->matricula_id,
            'tipo' => $this->tipo,
            'codigo' => $this->codigo,
            'fecha_emision' => $this->fecha_emision?->format('Y-m-d'),
            'fecha_vencimiento' => $this->fecha_vencimiento?->format('Y-m-d'),
            'contenido' => $this->contenido,
            'archivo_pdf' => $this->archivo_pdf,
            'esta_vigente' => $this->estaVigente(),
            'activo' => $this->activo,
            // Relaciones
            'estudiante' => new EstudianteResource($this->whenLoaded('estudiante')),
            'matricula' => new MatriculaResource($this->whenLoaded('matricula')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
