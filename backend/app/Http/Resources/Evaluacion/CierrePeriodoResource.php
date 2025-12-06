<?php

namespace App\Http\Resources\Evaluacion;

use App\Http\Resources\Institucion\ProgramaEstudioResource;
use App\Http\Resources\Planificacion\PeriodoClaseResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CierrePeriodoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'periodo_clase_id' => $this->periodo_clase_id,
            'programa_estudio_id' => $this->programa_estudio_id,
            'ciclo' => $this->ciclo,
            'seccion' => $this->seccion,
            'fecha_cierre' => $this->fecha_cierre?->format('Y-m-d'),
            'total_estudiantes' => $this->total_estudiantes,
            'aprobados' => $this->aprobados,
            'desaprobados' => $this->desaprobados,
            'retirados' => $this->retirados,
            'promedio_general' => $this->promedio_general,
            'porcentaje_aprobacion' => $this->porcentaje_aprobacion,
            'observaciones' => $this->observaciones,
            'estado' => $this->estado,
            'periodo_clase' => new PeriodoClaseResource($this->whenLoaded('periodoClase')),
            'programa_estudio' => new ProgramaEstudioResource($this->whenLoaded('programaEstudio')),
            'actas_count' => $this->whenCounted('actas'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
