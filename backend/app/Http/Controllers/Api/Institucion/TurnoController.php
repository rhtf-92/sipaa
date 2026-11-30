<?php

namespace App\Http\Controllers\Api\Institucion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institucion\TurnoRequest;
use App\Http\Resources\Institucion\TurnoResource;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TurnoController extends Controller
{
    /**
     * Listar todos los turnos.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Turno::query();

        if ($request->is('api/public/*')) {
            $query->where('activo', true);
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('search')) {
            $query->where('nombre', 'ilike', '%'.$request->input('search').'%');
        }

        $this->sortQuery($query, $request, 'hora_inicio', 'asc');

        return TurnoResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Crear un nuevo turno.
     */
    public function store(TurnoRequest $request): JsonResponse
    {
        $turno = Turno::create($request->validated());

        return response()->json([
            'message' => 'Turno creado exitosamente.',
            'data' => new TurnoResource($turno),
        ], 201);
    }

    /**
     * Mostrar un turno específico.
     */
    public function show(Turno $turno): TurnoResource
    {
        return new TurnoResource($turno);
    }

    /**
     * Actualizar un turno.
     */
    public function update(TurnoRequest $request, Turno $turno): JsonResponse
    {
        $turno->update($request->validated());

        return response()->json([
            'message' => 'Turno actualizado exitosamente.',
            'data' => new TurnoResource($turno),
        ]);
    }

    /**
     * Eliminar un turno.
     */
    public function destroy(Turno $turno): JsonResponse
    {
        $turno->delete();

        return response()->json([
            'message' => 'Turno eliminado exitosamente.',
        ]);
    }
}
