<?php

namespace App\Http\Controllers\Api\Institucion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institucion\SedeRequest;
use App\Http\Resources\Institucion\SedeResource;
use App\Models\Sede;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SedeController extends Controller
{
    /**
     * Listar todas las sedes con paginación y filtros.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Sede::query();

        // Filtro por estado activo
        if ($request->is('api/public/*')) {
            $query->where('activo', true);
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        // Búsqueda por nombre o código
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('codigo', 'ilike', "%{$search}%");
            });
        }

        // Incluir conteo de ambientes
        $query->withCount('ambientes');

        // Ordenamiento
        $this->sortQuery($query, $request, 'nombre', 'asc', 'sort_dir');

        // Paginación
        $perPage = $request->input('per_page', 15);
        $sedes = $query->paginate($perPage);

        return SedeResource::collection($sedes);
    }

    /**
     * Crear una nueva sede.
     */
    public function store(SedeRequest $request): JsonResponse
    {
        $sede = Sede::create($request->validated());

        return response()->json([
            'message' => 'Sede creada exitosamente.',
            'data' => new SedeResource($sede),
        ], 201);
    }

    /**
     * Mostrar una sede específica.
     */
    public function show(Sede $sede): SedeResource
    {
        $sede->loadCount('ambientes');
        return new SedeResource($sede);
    }

    /**
     * Actualizar una sede existente.
     */
    public function update(SedeRequest $request, Sede $sede): JsonResponse
    {
        $sede->update($request->validated());

        return response()->json([
            'message' => 'Sede actualizada exitosamente.',
            'data' => new SedeResource($sede),
        ]);
    }

    /**
     * Eliminar una sede.
     */
    public function destroy(Sede $sede): JsonResponse
    {
        // Verificar si tiene ambientes asociados
        if ($sede->ambientes()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la sede porque tiene ambientes asociados.',
            ], 422);
        }

        $sede->delete();

        return response()->json([
            'message' => 'Sede eliminada exitosamente.',
        ]);
    }

    /**
     * Listar ambientes de una sede específica.
     */
    public function ambientes(Sede $sede): AnonymousResourceCollection
    {
        $ambientes = $sede->ambientes()->activo()->get();
        return \App\Http\Resources\Institucion\AmbienteResource::collection($ambientes);
    }
}
