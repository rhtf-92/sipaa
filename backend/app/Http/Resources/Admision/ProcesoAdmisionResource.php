<?php

namespace App\Http\Resources\Admision;

use App\Http\Resources\Institucion\PeriodoLectivoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProcesoAdmisionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'periodo_lectivo_id' => $this->periodo_lectivo_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'fecha_inicio_inscripcion' => $this->fecha_inicio_inscripcion?->format('Y-m-d'),
            'fecha_fin_inscripcion' => $this->fecha_fin_inscripcion?->format('Y-m-d'),
            'fecha_examen' => $this->fecha_examen?->format('Y-m-d'),
            'fecha_publicacion_resultados' => $this->fecha_publicacion_resultados?->format('Y-m-d'),
            'estado' => $this->estado,
            'activo' => $this->activo,
            'total_vacantes' => $this->total_vacantes,
            'vacantes_disponibles' => $this->vacantes_disponibles,
            'esta_en_inscripciones' => $this->estaEnInscripciones(),
            'periodo_lectivo' => new PeriodoLectivoResource($this->whenLoaded('periodoLectivo')),
            'metas_count' => $this->whenCounted('metasAdmision'),
            'postulantes_count' => $this->whenCounted('postulantes'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
