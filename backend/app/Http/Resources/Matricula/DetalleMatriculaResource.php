<?php

namespace App\Http\Resources\Matricula;

use App\Http\Resources\Planificacion\HorarioAcademicoResource;
use App\Http\Resources\Planificacion\UnidadDidacticaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DetalleMatriculaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricula_id' => $this->matricula_id,
            'unidad_didactica_id' => $this->unidad_didactica_id,
            'horario_academico_id' => $this->horario_academico_id,
            'numero_vez' => $this->numero_vez,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            // Relaciones
            'unidad_didactica' => new UnidadDidacticaResource($this->whenLoaded('unidadDidactica')),
            'horario_academico' => new HorarioAcademicoResource($this->whenLoaded('horarioAcademico')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
