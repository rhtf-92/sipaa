<?php

namespace App\Http\Resources\Admision;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ModalidadAdmisionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'descripcion' => $this->descripcion,
            'requiere_examen' => $this->requiere_examen,
            'es_exonerado' => $this->es_exonerado,
            'puntaje_minimo' => $this->puntaje_minimo,
            'orden' => $this->orden,
            'activo' => $this->activo,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
