<?php

namespace App\Http\Controllers\Api\Admision;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admision\ModalidadAdmisionRequest;
use App\Http\Resources\Admision\ModalidadAdmisionResource;
use App\Models\ModalidadAdmision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ModalidadAdmisionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ModalidadAdmision::query();

        if ($request->is('api/public/*')) {
            $query->where('activo', true);
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->has('requiere_examen')) {
            $query->where('requiere_examen', $request->boolean('requiere_examen'));
        }

        if ($request->has('es_exonerado')) {
            $query->where('es_exonerado', $request->boolean('es_exonerado'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('codigo', 'ilike', "%{$search}%");
            });
        }

        $this->sortQuery($query, $request, 'orden', 'asc');

        return ModalidadAdmisionResource::collection($query->paginate($request->input('per_page', 15)));
    }

    public function store(ModalidadAdmisionRequest $request): JsonResponse
    {
        $modalidad = ModalidadAdmision::create($request->validated());

        return response()->json([
            'message' => 'Modalidad de admisión creada exitosamente.',
            'data' => new ModalidadAdmisionResource($modalidad),
        ], 201);
    }

    public function show(ModalidadAdmision $modalidad): ModalidadAdmisionResource
    {
        return new ModalidadAdmisionResource($modalidad);
    }

    public function update(ModalidadAdmisionRequest $request, ModalidadAdmision $modalidad): JsonResponse
    {
        $modalidad->update($request->validated());

        return response()->json([
            'message' => 'Modalidad de admisión actualizada exitosamente.',
            'data' => new ModalidadAdmisionResource($modalidad),
        ]);
    }

    public function destroy(ModalidadAdmision $modalidad): JsonResponse
    {
        if ($modalidad->metasAdmision()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la modalidad porque tiene metas de admisión asociadas.',
            ], 422);
        }

        $modalidad->delete();

        return response()->json([
            'message' => 'Modalidad de admisión eliminada exitosamente.',
        ]);
    }
}
