<?php

namespace App\Http\Resources\Planificacion;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocenteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'codigo' => $this->codigo,
            'nombre_completo' => $this->nombre_completo,
            'email' => $this->email,
            'especialidad' => $this->especialidad,
            'grado_academico' => $this->grado_academico,
            'condicion' => $this->condicion,
            'activo' => $this->activo,
            'horarios_count' => $this->whenCounted('horariosAcademicos'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
