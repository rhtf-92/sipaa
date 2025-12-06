<?php

namespace App\Http\Controllers\Api\Institucion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institucion\AmbienteRequest;
use App\Http\Resources\Institucion\AmbienteResource;
use App\Models\Ambiente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AmbienteController extends Controller
{
    /**
     * Listar todos los ambientes.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Ambiente::with('sede');

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('sede_id')) {
            $query->where('sede_id', $request->input('sede_id'));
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

        $query->orderBy($request->input('sort_by', 'nombre'), $request->input('sort_dir', 'asc'));

        return AmbienteResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Listar tipos de ambiente disponibles.
     */
    public function tipos(): JsonResponse
    {
        return response()->json([
            'data' => ['Aula', 'Laboratorio', 'Taller', 'Auditorio', 'Biblioteca', 'Otro'],
        ]);
    }

    /**
     * Crear un nuevo ambiente.
     */
    public function store(AmbienteRequest $request): JsonResponse
    {
        $ambiente = Ambiente::create($request->validated());

        return response()->json([
            'message' => 'Ambiente creado exitosamente.',
            'data' => new AmbienteResource($ambiente->load('sede')),
        ], 201);
    }

    /**
     * Mostrar un ambiente específico.
     */
    public function show(Ambiente $ambiente): AmbienteResource
    {
        $ambiente->load('sede');
        return new AmbienteResource($ambiente);
    }

    /**
     * Actualizar un ambiente.
     */
    public function update(AmbienteRequest $request, Ambiente $ambiente): JsonResponse
    {
        $ambiente->update($request->validated());

        return response()->json([
            'message' => 'Ambiente actualizado exitosamente.',
            'data' => new AmbienteResource($ambiente->load('sede')),
        ]);
    }

    /**
     * Eliminar un ambiente.
     */
    public function destroy(Ambiente $ambiente): JsonResponse
    {
        $ambiente->delete();

        return response()->json([
            'message' => 'Ambiente eliminado exitosamente.',
        ]);
    }
}
