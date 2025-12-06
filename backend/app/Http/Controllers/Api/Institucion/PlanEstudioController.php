<?php

namespace App\Http\Controllers\Api\Institucion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institucion\PlanEstudioRequest;
use App\Http\Resources\Institucion\PlanEstudioResource;
use App\Models\PlanEstudio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlanEstudioController extends Controller
{
    /**
     * Listar todos los planes de estudio.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = PlanEstudio::with('programaEstudio');

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('codigo', 'ilike', "%{$search}%");
            });
        }

        $query->orderBy($request->input('sort_by', 'nombre'), $request->input('sort_dir', 'asc'));

        return PlanEstudioResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Crear un nuevo plan de estudio.
     */
    public function store(PlanEstudioRequest $request): JsonResponse
    {
        $plan = PlanEstudio::create($request->validated());

        return response()->json([
            'message' => 'Plan de estudio creado exitosamente.',
            'data' => new PlanEstudioResource($plan->load('programaEstudio')),
        ], 201);
    }

    /**
     * Mostrar un plan de estudio específico.
     */
    public function show(PlanEstudio $plan): PlanEstudioResource
    {
        $plan->load('programaEstudio');
        return new PlanEstudioResource($plan);
    }

    /**
     * Actualizar un plan de estudio.
     */
    public function update(PlanEstudioRequest $request, PlanEstudio $plan): JsonResponse
    {
        $plan->update($request->validated());

        return response()->json([
            'message' => 'Plan de estudio actualizado exitosamente.',
            'data' => new PlanEstudioResource($plan->load('programaEstudio')),
        ]);
    }

    /**
     * Eliminar un plan de estudio.
     */
    public function destroy(PlanEstudio $plan): JsonResponse
    {
        $plan->delete();

        return response()->json([
            'message' => 'Plan de estudio eliminado exitosamente.',
        ]);
    }
}
