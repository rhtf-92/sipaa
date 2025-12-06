<?php

namespace App\Http\Controllers\Api\Admision;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admision\ProcesoAdmisionRequest;
use App\Http\Resources\Admision\ProcesoAdmisionResource;
use App\Models\ProcesoAdmision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProcesoAdmisionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = ProcesoAdmision::with('periodoLectivo');

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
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

        $query->withCount(['metasAdmision', 'postulantes']);
        $query->orderBy($request->input('sort_by', 'fecha_inicio_inscripcion'), $request->input('sort_dir', 'desc'));

        return ProcesoAdmisionResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener proceso de admisión activo (en inscripciones)
     */
    public function activo(): JsonResponse
    {
        $proceso = ProcesoAdmision::with('periodoLectivo')
            ->where('activo', true)
            ->where('estado', 'Inscripciones')
            ->first();

        if (!$proceso) {
            return response()->json([
                'message' => 'No hay proceso de admisión activo actualmente.',
                'data' => null,
            ]);
        }

        return response()->json([
            'data' => new ProcesoAdmisionResource($proceso),
        ]);
    }

    /**
     * Obtener estados disponibles
     */
    public function estados(): JsonResponse
    {
        return response()->json([
            'data' => ['Planificado', 'Inscripciones', 'EnExamen', 'Evaluando', 'Publicado', 'Cerrado'],
        ]);
    }

    public function store(ProcesoAdmisionRequest $request): JsonResponse
    {
        $proceso = ProcesoAdmision::create($request->validated());

        return response()->json([
            'message' => 'Proceso de admisión creado exitosamente.',
            'data' => new ProcesoAdmisionResource($proceso->load('periodoLectivo')),
        ], 201);
    }

    public function show(ProcesoAdmision $proceso): ProcesoAdmisionResource
    {
        $proceso->load('periodoLectivo');
        $proceso->loadCount(['metasAdmision', 'postulantes']);
        return new ProcesoAdmisionResource($proceso);
    }

    public function update(ProcesoAdmisionRequest $request, ProcesoAdmision $proceso): JsonResponse
    {
        $proceso->update($request->validated());

        return response()->json([
            'message' => 'Proceso de admisión actualizado exitosamente.',
            'data' => new ProcesoAdmisionResource($proceso->load('periodoLectivo')),
        ]);
    }

    /**
     * Cambiar estado del proceso
     */
    public function cambiarEstado(Request $request, ProcesoAdmision $proceso): JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:Planificado,Inscripciones,EnExamen,Evaluando,Publicado,Cerrado',
        ]);

        $proceso->update(['estado' => $request->input('estado')]);

        return response()->json([
            'message' => 'Estado del proceso actualizado a: ' . $request->input('estado'),
            'data' => new ProcesoAdmisionResource($proceso),
        ]);
    }

    public function destroy(ProcesoAdmision $proceso): JsonResponse
    {
        if ($proceso->postulantes()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el proceso porque tiene postulantes registrados.',
            ], 422);
        }

        $proceso->delete();

        return response()->json([
            'message' => 'Proceso de admisión eliminado exitosamente.',
        ]);
    }
}
