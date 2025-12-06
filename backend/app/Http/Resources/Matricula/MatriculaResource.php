<?php

namespace App\Http\Resources\Matricula;

use App\Http\Resources\Institucion\PeriodoLectivoResource;
use App\Http\Resources\Institucion\TurnoResource;
use App\Http\Resources\Planificacion\PeriodoClaseResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatriculaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'estudiante_id' => $this->estudiante_id,
            'periodo_lectivo_id' => $this->periodo_lectivo_id,
            'periodo_clase_id' => $this->periodo_clase_id,
            'turno_id' => $this->turno_id,
            'codigo_matricula' => $this->codigo_matricula,
            'ciclo' => $this->ciclo,
            'seccion' => $this->seccion,
            'fecha_matricula' => $this->fecha_matricula?->format('Y-m-d'),
            'tipo' => $this->tipo,
            'condicion' => $this->condicion,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
            'monto_matricula' => $this->monto_matricula,
            'pago_verificado' => $this->pago_verificado,
            'numero_comprobante' => $this->numero_comprobante,
            'total_creditos' => $this->total_creditos,
            'activo' => $this->activo,
            // Relaciones
            'estudiante' => new EstudianteResource($this->whenLoaded('estudiante')),
            'periodo_lectivo' => new PeriodoLectivoResource($this->whenLoaded('periodoLectivo')),
            'periodo_clase' => new PeriodoClaseResource($this->whenLoaded('periodoClase')),
            'turno' => new TurnoResource($this->whenLoaded('turno')),
            'detalles' => DetalleMatriculaResource::collection($this->whenLoaded('detalles')),
            'detalles_count' => $this->whenCounted('detalles'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
