<?php

namespace App\Http\Resources\Admision;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResultadoAdmisionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'postulante_id' => $this->postulante_id,
            'criterio' => $this->criterio,
            'puntaje_maximo' => $this->puntaje_maximo,
            'puntaje_obtenido' => $this->puntaje_obtenido,
            'porcentaje' => $this->porcentaje,
            'observaciones' => $this->observaciones,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
