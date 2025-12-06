<?php

namespace App\Http\Resources\Admision;

use App\Http\Resources\Institucion\AmbienteResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistribucionEvaluacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'proceso_admision_id' => $this->proceso_admision_id,
            'postulante_id' => $this->postulante_id,
            'ambiente_id' => $this->ambiente_id,
            'numero_asiento' => $this->numero_asiento,
            'fecha_evaluacion' => $this->fecha_evaluacion?->format('Y-m-d'),
            'hora_inicio' => $this->hora_inicio,
            'hora_fin' => $this->hora_fin,
            'asistio' => $this->asistio,
            'postulante' => new PostulanteResource($this->whenLoaded('postulante')),
            'ambiente' => new AmbienteResource($this->whenLoaded('ambiente')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
