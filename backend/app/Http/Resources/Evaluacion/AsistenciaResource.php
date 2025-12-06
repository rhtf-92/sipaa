<?php

namespace App\Http\Resources\Evaluacion;

use App\Http\Resources\Matricula\EstudianteResource;
use App\Http\Resources\Planificacion\HorarioAcademicoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AsistenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'horario_academico_id' => $this->horario_academico_id,
            'estudiante_id' => $this->estudiante_id,
            'matricula_id' => $this->matricula_id,
            'fecha' => $this->fecha?->format('Y-m-d'),
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'horario_academico' => new HorarioAcademicoResource($this->whenLoaded('horarioAcademico')),
            'estudiante' => new EstudianteResource($this->whenLoaded('estudiante')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
