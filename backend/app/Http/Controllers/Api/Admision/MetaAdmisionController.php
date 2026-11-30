<?php

namespace App\Http\Controllers\Api\Admision;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admision\MetaAdmisionRequest;
use App\Http\Resources\Admision\MetaAdmisionResource;
use App\Models\MetaAdmision;
use App\Models\Postulante;
use App\Support\AdmissionQuota;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MetaAdmisionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = MetaAdmision::with([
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

        if ($request->has('con_vacantes')) {
            $query->conVacantes();
        }

        $query->orderBy('programa_estudio_id')->orderBy('sede_id');

        return MetaAdmisionResource::collection($query->paginate($request->input('per_page', 50)));
    }

    /**
     * Obtener metas con vacantes disponibles para un proceso
     */
    public function disponibles(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'proceso_admision_id' => 'required|exists:procesos_admision,id',
        ]);

        $metas = MetaAdmision::with([
            'programaEstudio',
            'sede',
            'modalidadAdmision',
            'turno'
        ])
            ->where('proceso_admision_id', $request->input('proceso_admision_id'))
            ->where('activo', true)
            ->conVacantes()
            ->when($request->is('api/public/*'), fn ($q) => $q->whereHas('procesoAdmision', fn ($process) => $process->enInscripciones()))
            ->orderBy('programa_estudio_id')
            ->get();

        return MetaAdmisionResource::collection($metas);
    }

    public function store(MetaAdmisionRequest $request): JsonResponse
    {
        // Verificar si ya existe esta combinación
        $existe = MetaAdmision::where('proceso_admision_id', $request->input('proceso_admision_id'))
            ->where('programa_estudio_id', $request->input('programa_estudio_id'))
            ->where('sede_id', $request->input('sede_id'))
            ->where('modalidad_admision_id', $request->input('modalidad_admision_id'))
            ->where('turno_id', $request->input('turno_id'))
            ->exists();

        if ($existe) {
            return response()->json([
                'message' => 'Ya existe una meta para esta combinación de programa, sede, modalidad y turno.',
            ], 422);
        }

        $meta = MetaAdmision::create($request->validated());

        return response()->json([
            'message' => 'Meta de admisión creada exitosamente.',
            'data' => new MetaAdmisionResource($meta->load([
                'procesoAdmision',
                'programaEstudio',
                'sede',
                'modalidadAdmision',
                'turno'
            ])),
        ], 201);
    }

    public function show(MetaAdmision $meta): MetaAdmisionResource
    {
        $meta->load(['procesoAdmision', 'programaEstudio', 'sede', 'modalidadAdmision', 'turno']);
        return new MetaAdmisionResource($meta);
    }

    public function update(MetaAdmisionRequest $request, MetaAdmision $meta): JsonResponse
    {
        $meta = DB::transaction(function () use ($request, $meta) {
            $meta = MetaAdmision::query()->lockForUpdate()->findOrFail($meta->id);
            $data = $request->validated();
            foreach (AdmissionQuota::FIELDS as $field) {
                abort_if($data[$field] != $meta->{$field}, 422, 'La asignación del cupo es inmutable.');
            }
            abort_if($data['vacantes'] < $meta->vacantes_ocupadas, 422, 'Las vacantes son inferiores a las inscripciones vigentes.');
            $meta->update($data);

            return $meta;
        });

        return response()->json([
            'message' => 'Meta de admisión actualizada exitosamente.',
            'data' => new MetaAdmisionResource($meta->load([
                'procesoAdmision',
                'programaEstudio',
                'sede',
                'modalidadAdmision',
                'turno'
            ])),
        ]);
    }

    public function destroy(MetaAdmision $meta): JsonResponse
    {
        DB::transaction(function () use ($meta) {
            $meta = MetaAdmision::query()->lockForUpdate()->findOrFail($meta->id);
            abort_if(Postulante::where($meta->only(AdmissionQuota::FIELDS))->exists(), 409, 'La meta conserva inscripciones.');
            $meta->delete();
        });

        return response()->json([
            'message' => 'Meta de admisión eliminada exitosamente.',
        ]);
    }
}
