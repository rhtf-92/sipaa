<?php

namespace App\Http\Resources\Evaluacion;

use App\Http\Resources\Matricula\EstudianteResource;
use App\Http\Resources\Matricula\MatriculaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'evaluacion_id' => $this->evaluacion_id,
            'estudiante_id' => $this->estudiante_id,
            'matricula_id' => $this->matricula_id,
            'nota' => $this->nota,
            'porcentaje' => $this->porcentaje,
            'observaciones' => $this->observaciones,
            'estado' => $this->estado,
            'fecha_registro' => $this->fecha_registro?->toISOString(),
            'evaluacion' => new EvaluacionResource($this->whenLoaded('evaluacion')),
            'estudiante' => new EstudianteResource($this->whenLoaded('estudiante')),
            'matricula' => new MatriculaResource($this->whenLoaded('matricula')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
