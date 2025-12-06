<?php

namespace App\Http\Resources\Evaluacion;

use App\Http\Resources\Planificacion\UnidadDidacticaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotaFinalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'matricula_id' => $this->matricula_id,
            'unidad_didactica_id' => $this->unidad_didactica_id,
            'periodo_clase_id' => $this->periodo_clase_id,
            'nota_capacidades' => $this->nota_capacidades,
            'nota_asistencia' => $this->nota_asistencia,
            'nota_final' => $this->nota_final,
            'situacion' => $this->situacion,
            'creditos_obtenidos' => $this->creditos_obtenidos,
            'observaciones' => $this->observaciones,
            'cerrado' => $this->cerrado,
            'fecha_cierre' => $this->fecha_cierre?->toISOString(),
            'unidad_didactica' => new UnidadDidacticaResource($this->whenLoaded('unidadDidactica')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
