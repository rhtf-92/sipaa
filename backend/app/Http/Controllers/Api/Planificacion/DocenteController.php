<?php

namespace App\Http\Controllers\Api\Planificacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planificacion\DocenteRequest;
use App\Http\Resources\Planificacion\DocenteResource;
use App\Models\Docente;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DocenteController extends Controller
{
    public function cuentas(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('crear_docentes') || $request->user()->can('editar_docentes'), 403);
        $accounts = User::role('Docente')->select('id', 'name')
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'ilike', '%'.$request->input('search').'%'))
            ->orderBy('name')->orderBy('id')
            ->paginate($request->integer('per_page', 20));

        return response()->json($accounts);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Docente::with('user');

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('condicion')) {
            $query->where('condicion', $request->input('condicion'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'ilike', "%{$search}%")
                    ->orWhere('especialidad', 'ilike', "%{$search}%")
                    ->orWhereHas('user', function ($q2) use ($search) {
                        $q2->where('name', 'ilike', "%{$search}%")
                            ->orWhere('email', 'ilike', "%{$search}%");
                    });
            });
        }

        $query->withCount('horariosAcademicos');
        $this->sortQuery($query, $request, 'codigo', 'asc');

        return DocenteResource::collection($query->paginate($request->input('per_page', 15)));
    }

    public function store(DocenteRequest $request): JsonResponse
    {
        $docente = Docente::create($request->validated());

        // Asignar rol de docente al usuario
        $docente->user->assignRole('Docente');

        return response()->json([
            'message' => 'Docente creado exitosamente.',
            'data' => new DocenteResource($docente->load('user')),
        ], 201);
    }

    public function show(Docente $docente): DocenteResource
    {
        $docente->load('user');
        $docente->loadCount('horariosAcademicos');
        return new DocenteResource($docente);
    }

    public function update(DocenteRequest $request, Docente $docente): JsonResponse
    {
        $docente->update($request->validated());

        return response()->json([
            'message' => 'Docente actualizado exitosamente.',
            'data' => new DocenteResource($docente->load('user')),
        ]);
    }

    public function destroy(Docente $docente): JsonResponse
    {
        if ($docente->horariosAcademicos()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el docente porque tiene horarios asociados.',
            ], 422);
        }

        $docente->delete();

        return response()->json([
            'message' => 'Docente eliminado exitosamente.',
        ]);
    }

    /**
     * Obtener horarios del docente
     */
    public function horarios(Docente $docente, Request $request): AnonymousResourceCollection
    {
        $query = $docente->horariosAcademicos()
            ->with(['unidadDidactica', 'ambiente', 'periodoClase', 'programaEstudio'])
            ->activo();

        if ($request->filled('dia_semana')) {
            $query->where('dia_semana', $request->input('dia_semana'));
        }

        $horarios = $query->orderBy('dia_semana')->orderBy('hora_inicio')->get();

        return \App\Http\Resources\Planificacion\HorarioAcademicoResource::collection($horarios);
    }
}
