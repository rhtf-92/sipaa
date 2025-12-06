<?php

namespace App\Http\Controllers\Api\Planificacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planificacion\PeriodoClaseRequest;
use App\Http\Resources\Planificacion\PeriodoClaseResource;
use App\Models\PeriodoClase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeriodoClaseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = PeriodoClase::with('periodoLectivo');

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('periodo_lectivo_id')) {
            $query->where('periodo_lectivo_id', $request->input('periodo_lectivo_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('codigo', 'ilike', "%{$search}%");
            });
        }

        $query->withCount('horariosAcademicos');
        $query->orderBy($request->input('sort_by', 'numero_orden'), $request->input('sort_dir', 'asc'));

        return PeriodoClaseResource::collection($query->paginate($request->input('per_page', 15)));
    }

    public function store(PeriodoClaseRequest $request): JsonResponse
    {
        $periodoClase = PeriodoClase::create($request->validated());

        return response()->json([
            'message' => 'Periodo de clases creado exitosamente.',
            'data' => new PeriodoClaseResource($periodoClase->load('periodoLectivo')),
        ], 201);
    }

    public function show(PeriodoClase $periodoClase): PeriodoClaseResource
    {
        $periodoClase->load('periodoLectivo');
        $periodoClase->loadCount('horariosAcademicos');
        return new PeriodoClaseResource($periodoClase);
    }

    public function update(PeriodoClaseRequest $request, PeriodoClase $periodoClase): JsonResponse
    {
        $periodoClase->update($request->validated());

        return response()->json([
            'message' => 'Periodo de clases actualizado exitosamente.',
            'data' => new PeriodoClaseResource($periodoClase->load('periodoLectivo')),
        ]);
    }

    public function destroy(PeriodoClase $periodoClase): JsonResponse
    {
        if ($periodoClase->horariosAcademicos()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el periodo porque tiene horarios asociados.',
            ], 422);
        }

        $periodoClase->delete();

        return response()->json([
            'message' => 'Periodo de clases eliminado exitosamente.',
        ]);
    }
}
