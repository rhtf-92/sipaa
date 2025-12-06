<?php

namespace App\Http\Controllers\Api\Planificacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planificacion\UnidadDidacticaRequest;
use App\Http\Resources\Planificacion\UnidadDidacticaResource;
use App\Models\UnidadDidactica;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UnidadDidacticaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = UnidadDidactica::with('planEstudio.programaEstudio');

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('plan_estudio_id')) {
            $query->where('plan_estudio_id', $request->input('plan_estudio_id'));
        }

        if ($request->filled('ciclo')) {
            $query->where('ciclo', $request->input('ciclo'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('codigo', 'ilike', "%{$search}%");
            });
        }

        $query->orderBy($request->input('sort_by', 'ciclo'), $request->input('sort_dir', 'asc'));

        return UnidadDidacticaResource::collection($query->paginate($request->input('per_page', 15)));
    }

    public function store(UnidadDidacticaRequest $request): JsonResponse
    {
        $unidad = UnidadDidactica::create($request->validated());

        return response()->json([
            'message' => 'Unidad didáctica creada exitosamente.',
            'data' => new UnidadDidacticaResource($unidad->load('planEstudio')),
        ], 201);
    }

    public function show(UnidadDidactica $unidadDidactica): UnidadDidacticaResource
    {
        $unidadDidactica->load('planEstudio.programaEstudio');
        return new UnidadDidacticaResource($unidadDidactica);
    }

    public function update(UnidadDidacticaRequest $request, UnidadDidactica $unidadDidactica): JsonResponse
    {
        $unidadDidactica->update($request->validated());

        return response()->json([
            'message' => 'Unidad didáctica actualizada exitosamente.',
            'data' => new UnidadDidacticaResource($unidadDidactica->load('planEstudio')),
        ]);
    }

    public function destroy(UnidadDidactica $unidadDidactica): JsonResponse
    {
        if ($unidadDidactica->horariosAcademicos()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la unidad porque tiene horarios asociados.',
            ], 422);
        }

        $unidadDidactica->delete();

        return response()->json([
            'message' => 'Unidad didáctica eliminada exitosamente.',
        ]);
    }
}
