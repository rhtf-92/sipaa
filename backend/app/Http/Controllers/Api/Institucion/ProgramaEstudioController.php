<?php

namespace App\Http\Controllers\Api\Institucion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institucion\ProgramaEstudioRequest;
use App\Http\Resources\Institucion\ProgramaEstudioResource;
use App\Models\ProgramaEstudio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProgramaEstudioController extends Controller
{
    /**
     * Listar todos los programas de estudio.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ProgramaEstudio::query();

        if ($request->is('api/public/*')) {
            $query->where('activo', true);
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('codigo', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('nivel_formativo')) {
            $query->where('nivel_formativo', $request->input('nivel_formativo'));
        }

        $query->withCount('planesEstudio');
        $this->sortQuery($query, $request, 'nombre', 'asc');

        return ProgramaEstudioResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Crear un nuevo programa de estudio.
     */
    public function store(ProgramaEstudioRequest $request): JsonResponse
    {
        $programa = ProgramaEstudio::create($request->validated());

        return response()->json([
            'message' => 'Programa de estudio creado exitosamente.',
            'data' => new ProgramaEstudioResource($programa),
        ], 201);
    }

    /**
     * Mostrar un programa de estudio específico.
     */
    public function show(ProgramaEstudio $programa): ProgramaEstudioResource
    {
        $programa->loadCount('planesEstudio');
        $programa->load('planesEstudio');
        return new ProgramaEstudioResource($programa);
    }

    /**
     * Actualizar un programa de estudio.
     */
    public function update(ProgramaEstudioRequest $request, ProgramaEstudio $programa): JsonResponse
    {
        $programa->update($request->validated());

        return response()->json([
            'message' => 'Programa de estudio actualizado exitosamente.',
            'data' => new ProgramaEstudioResource($programa),
        ]);
    }

    /**
     * Eliminar un programa de estudio.
     */
    public function destroy(ProgramaEstudio $programa): JsonResponse
    {
        if ($programa->planesEstudio()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el programa porque tiene planes de estudio asociados.',
            ], 422);
        }

        $programa->delete();

        return response()->json([
            'message' => 'Programa de estudio eliminado exitosamente.',
        ]);
    }
}
