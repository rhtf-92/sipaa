<?php

namespace App\Http\Controllers\Api\Admision;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admision\PostulanteRequest;
use App\Http\Resources\Admision\PostulanteResource;
use App\Models\MetaAdmision;
use App\Models\Postulante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PostulanteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Postulante::with([
            'procesoAdmision',
            'programaEstudio',
            'sede',
            'modalidadAdmision',
            'turno'
        ]);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('proceso_admision_id')) {
            $query->where('proceso_admision_id', $request->input('proceso_admision_id'));
        }

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('sede_id')) {
            $query->where('sede_id', $request->input('sede_id'));
        }

        if ($request->filled('modalidad_admision_id')) {
            $query->where('modalidad_admision_id', $request->input('modalidad_admision_id'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('canal_registro')) {
            $query->where('canal_registro', $request->input('canal_registro'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo_postulante', 'ilike', "%{$search}%")
                    ->orWhere('numero_documento', 'ilike', "%{$search}%")
                    ->orWhere('apellido_paterno', 'ilike', "%{$search}%")
                    ->orWhere('apellido_materno', 'ilike', "%{$search}%")
                    ->orWhere('nombres', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        $query->orderBy($request->input('sort_by', 'created_at'), $request->input('sort_dir', 'desc'));

        return PostulanteResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener estados disponibles
     */
    public function estados(): JsonResponse
    {
        return response()->json([
            'data' => ['Inscrito', 'Evaluado', 'Aprobado', 'Desaprobado', 'Ingresante', 'Anulado'],
        ]);
    }

    /**
     * Estadísticas de postulantes por proceso
     */
    public function estadisticas(Request $request): JsonResponse
    {
        $request->validate([
            'proceso_admision_id' => 'required|exists:procesos_admision,id',
        ]);

        $procesoId = $request->input('proceso_admision_id');

        $stats = [
            'total' => Postulante::where('proceso_admision_id', $procesoId)->count(),
            'por_estado' => Postulante::where('proceso_admision_id', $procesoId)
                ->selectRaw('estado, COUNT(*) as total')
                ->groupBy('estado')
                ->pluck('total', 'estado'),
            'por_programa' => Postulante::where('proceso_admision_id', $procesoId)
                ->join('programas_estudio', 'postulantes.programa_estudio_id', '=', 'programas_estudio.id')
                ->selectRaw('programas_estudio.nombre, COUNT(*) as total')
                ->groupBy('programas_estudio.nombre')
                ->pluck('total', 'nombre'),
            'por_modalidad' => Postulante::where('proceso_admision_id', $procesoId)
                ->join('modalidades_admision', 'postulantes.modalidad_admision_id', '=', 'modalidades_admision.id')
                ->selectRaw('modalidades_admision.nombre, COUNT(*) as total')
                ->groupBy('modalidades_admision.nombre')
                ->pluck('total', 'nombre'),
            'por_canal' => Postulante::where('proceso_admision_id', $procesoId)
                ->selectRaw('canal_registro, COUNT(*) as total')
                ->groupBy('canal_registro')
                ->pluck('total', 'canal_registro'),
        ];

        return response()->json(['data' => $stats]);
    }

    public function store(PostulanteRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();

            // Generar código de postulante
            $data['codigo_postulante'] = Postulante::generarCodigo($data['proceso_admision_id']);

            $postulante = Postulante::create($data);

            // Actualizar vacantes ocupadas
            MetaAdmision::where('proceso_admision_id', $data['proceso_admision_id'])
                ->where('programa_estudio_id', $data['programa_estudio_id'])
                ->where('sede_id', $data['sede_id'])
                ->where('modalidad_admision_id', $data['modalidad_admision_id'])
                ->where('turno_id', $data['turno_id'])
                ->increment('vacantes_ocupadas');

            return response()->json([
                'message' => 'Postulante registrado exitosamente.',
                'data' => new PostulanteResource($postulante->load([
                    'procesoAdmision',
                    'programaEstudio',
                    'sede',
                    'modalidadAdmision',
                    'turno'
                ])),
            ], 201);
        });
    }

    public function show(Postulante $postulante): PostulanteResource
    {
        $postulante->load([
            'procesoAdmision',
            'programaEstudio',
            'sede',
            'modalidadAdmision',
            'turno',
            'distribucionEvaluacion.ambiente',
            'resultados'
        ]);
        return new PostulanteResource($postulante);
    }

    /**
     * Buscar postulante por código o documento
     */
    public function buscar(Request $request): JsonResponse
    {
        $request->validate([
            'codigo' => 'required_without:documento|string',
            'documento' => 'required_without:codigo|string',
        ]);

        $query = Postulante::with([
            'procesoAdmision',
            'programaEstudio',
            'sede',
            'modalidadAdmision',
            'turno'
        ]);

        if ($request->filled('codigo')) {
            $query->where('codigo_postulante', $request->input('codigo'));
        }

        if ($request->filled('documento')) {
            $query->where('numero_documento', $request->input('documento'));
        }

        $postulante = $query->first();

        if (!$postulante) {
            return response()->json([
                'message' => 'Postulante no encontrado.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'data' => new PostulanteResource($postulante),
        ]);
    }

    public function update(PostulanteRequest $request, Postulante $postulante): JsonResponse
    {
        $postulante->update($request->validated());

        return response()->json([
            'message' => 'Postulante actualizado exitosamente.',
            'data' => new PostulanteResource($postulante->load([
                'procesoAdmision',
                'programaEstudio',
                'sede',
                'modalidadAdmision',
                'turno'
            ])),
        ]);
    }

    /**
     * Cambiar estado del postulante
     */
    public function cambiarEstado(Request $request, Postulante $postulante): JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:Inscrito,Evaluado,Aprobado,Desaprobado,Ingresante,Anulado',
            'puntaje_examen' => 'nullable|numeric|min:0|max:100',
            'orden_merito' => 'nullable|integer|min:1',
            'observaciones' => 'nullable|string',
        ]);

        $postulante->update($request->only(['estado', 'puntaje_examen', 'orden_merito', 'observaciones']));

        return response()->json([
            'message' => 'Estado del postulante actualizado a: ' . $request->input('estado'),
            'data' => new PostulanteResource($postulante),
        ]);
    }

    public function destroy(Postulante $postulante): JsonResponse
    {
        return DB::transaction(function () use ($postulante) {
            // Decrementar vacantes ocupadas
            MetaAdmision::where('proceso_admision_id', $postulante->proceso_admision_id)
                ->where('programa_estudio_id', $postulante->programa_estudio_id)
                ->where('sede_id', $postulante->sede_id)
                ->where('modalidad_admision_id', $postulante->modalidad_admision_id)
                ->where('turno_id', $postulante->turno_id)
                ->decrement('vacantes_ocupadas');

            $postulante->delete();

            return response()->json([
                'message' => 'Postulante eliminado exitosamente.',
            ]);
        });
    }
}
