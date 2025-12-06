<?php

namespace App\Http\Controllers\Api\Institucion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institucion\PeriodoLectivoRequest;
use App\Http\Resources\Institucion\PeriodoLectivoResource;
use App\Models\PeriodoLectivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeriodoLectivoController extends Controller
{
    /**
     * Listar todos los periodos lectivos.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = PeriodoLectivo::query();

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('search')) {
            $query->where('nombre', 'ilike', "%{$request->input('search')}%");
        }

        $query->orderBy($request->input('sort_by', 'fecha_inicio'), $request->input('sort_dir', 'desc'));

        return PeriodoLectivoResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener el periodo lectivo activo actual.
     */
    public function actual(): JsonResponse
    {
        $periodo = PeriodoLectivo::activo()->first();

        if (!$periodo) {
            return response()->json([
                'message' => 'No hay un periodo lectivo activo.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'data' => new PeriodoLectivoResource($periodo),
        ]);
    }

    /**
     * Crear un nuevo periodo lectivo.
     */
    public function store(PeriodoLectivoRequest $request): JsonResponse
    {
        // Si el nuevo periodo es activo, desactivar los demás
        if ($request->boolean('activo')) {
            PeriodoLectivo::where('activo', true)->update(['activo' => false]);
        }

        $periodo = PeriodoLectivo::create($request->validated());

        return response()->json([
            'message' => 'Periodo lectivo creado exitosamente.',
            'data' => new PeriodoLectivoResource($periodo),
        ], 201);
    }

    /**
     * Mostrar un periodo lectivo específico.
     */
    public function show(PeriodoLectivo $periodo): PeriodoLectivoResource
    {
        return new PeriodoLectivoResource($periodo);
    }

    /**
     * Actualizar un periodo lectivo.
     */
    public function update(PeriodoLectivoRequest $request, PeriodoLectivo $periodo): JsonResponse
    {
        // Si se está activando este periodo, desactivar los demás
        if ($request->boolean('activo') && !$periodo->activo) {
            PeriodoLectivo::where('activo', true)->update(['activo' => false]);
        }

        $periodo->update($request->validated());

        return response()->json([
            'message' => 'Periodo lectivo actualizado exitosamente.',
            'data' => new PeriodoLectivoResource($periodo),
        ]);
    }

    /**
     * Eliminar un periodo lectivo.
     */
    public function destroy(PeriodoLectivo $periodo): JsonResponse
    {
        if ($periodo->activo) {
            return response()->json([
                'message' => 'No se puede eliminar el periodo lectivo activo.',
            ], 422);
        }

        $periodo->delete();

        return response()->json([
            'message' => 'Periodo lectivo eliminado exitosamente.',
        ]);
    }
}
