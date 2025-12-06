<?php

namespace App\Http\Resources\Evaluacion;

use App\Http\Resources\Planificacion\UnidadDidacticaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CapacidadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unidad_didactica_id' => $this->unidad_didactica_id,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'descripcion' => $this->descripcion,
            'peso' => $this->peso,
            'orden' => $this->orden,
            'activo' => $this->activo,
            'unidad_didactica' => new UnidadDidacticaResource($this->whenLoaded('unidadDidactica')),
            'indicadores' => IndicadorLogroResource::collection($this->whenLoaded('indicadores')),
            'indicadores_count' => $this->whenCounted('indicadores'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
