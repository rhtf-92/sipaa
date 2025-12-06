<?php

namespace App\Http\Resources\Planificacion;

use App\Http\Resources\Institucion\AmbienteResource;
use App\Http\Resources\Institucion\ProgramaEstudioResource;
use App\Http\Resources\Institucion\TurnoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HorarioAcademicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'periodo_clase_id' => $this->periodo_clase_id,
            'unidad_didactica_id' => $this->unidad_didactica_id,
            'docente_id' => $this->docente_id,
            'ambiente_id' => $this->ambiente_id,
            'turno_id' => $this->turno_id,
            'programa_estudio_id' => $this->programa_estudio_id,
            'ciclo' => $this->ciclo,
            'seccion' => $this->seccion,
            'dia_semana' => $this->dia_semana,
            'hora_inicio' => $this->hora_inicio,
            'hora_fin' => $this->hora_fin,
            'capacidad_maxima' => $this->capacidad_maxima,
            'activo' => $this->activo,
            // Relaciones
            'periodo_clase' => new PeriodoClaseResource($this->whenLoaded('periodoClase')),
            'unidad_didactica' => new UnidadDidacticaResource($this->whenLoaded('unidadDidactica')),
            'docente' => new DocenteResource($this->whenLoaded('docente')),
            'ambiente' => new AmbienteResource($this->whenLoaded('ambiente')),
            'turno' => new TurnoResource($this->whenLoaded('turno')),
            'programa_estudio' => new ProgramaEstudioResource($this->whenLoaded('programaEstudio')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
