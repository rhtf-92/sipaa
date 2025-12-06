<?php

namespace App\Http\Resources\Evaluacion;

use App\Http\Resources\Planificacion\DocenteResource;
use App\Http\Resources\Planificacion\PeriodoClaseResource;
use App\Http\Resources\Planificacion\UnidadDidacticaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'periodo_clase_id' => $this->periodo_clase_id,
            'unidad_didactica_id' => $this->unidad_didactica_id,
            'capacidad_id' => $this->capacidad_id,
            'docente_id' => $this->docente_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'tipo' => $this->tipo,
            'fecha_programada' => $this->fecha_programada?->format('Y-m-d'),
            'fecha_cierre' => $this->fecha_cierre?->format('Y-m-d'),
            'nota_maxima' => $this->nota_maxima,
            'peso' => $this->peso,
            'descripcion' => $this->descripcion,
            'estado' => $this->estado,
            'promedio' => $this->promedio,
            'notas_registradas' => $this->notas_registradas,
            'activo' => $this->activo,
            'periodo_clase' => new PeriodoClaseResource($this->whenLoaded('periodoClase')),
            'unidad_didactica' => new UnidadDidacticaResource($this->whenLoaded('unidadDidactica')),
            'capacidad' => new CapacidadResource($this->whenLoaded('capacidad')),
            'docente' => new DocenteResource($this->whenLoaded('docente')),
            'notas_count' => $this->whenCounted('notas'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
