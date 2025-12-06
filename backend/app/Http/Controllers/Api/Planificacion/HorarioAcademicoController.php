<?php

namespace App\Http\Controllers\Api\Planificacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planificacion\HorarioAcademicoRequest;
use App\Http\Resources\Planificacion\HorarioAcademicoResource;
use App\Models\HorarioAcademico;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HorarioAcademicoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = HorarioAcademico::with([
            'periodoClase',
            'unidadDidactica',
            'docente.user',
            'ambiente',
            'turno',
            'programaEstudio'
        ]);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('periodo_clase_id')) {
            $query->where('periodo_clase_id', $request->input('periodo_clase_id'));
        }

        if ($request->filled('docente_id')) {
            $query->where('docente_id', $request->input('docente_id'));
        }

        if ($request->filled('ambiente_id')) {
            $query->where('ambiente_id', $request->input('ambiente_id'));
        }

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('ciclo')) {
            $query->where('ciclo', $request->input('ciclo'));
        }

        if ($request->filled('dia_semana')) {
            $query->where('dia_semana', $request->input('dia_semana'));
        }

        $query->orderBy('dia_semana')
            ->orderBy('hora_inicio');

        return HorarioAcademicoResource::collection($query->paginate($request->input('per_page', 50)));
    }

    /**
     * Obtener días de la semana disponibles
     */
    public function diasSemana(): JsonResponse
    {
        return response()->json([
            'data' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'],
        ]);
    }

    public function store(HorarioAcademicoRequest $request): JsonResponse
    {
        $horario = HorarioAcademico::create($request->validated());

        return response()->json([
            'message' => 'Horario académico creado exitosamente.',
            'data' => new HorarioAcademicoResource($horario->load([
                'periodoClase',
                'unidadDidactica',
                'docente.user',
                'ambiente',
                'turno',
                'programaEstudio'
            ])),
        ], 201);
    }

    public function show(HorarioAcademico $horarioAcademico): HorarioAcademicoResource
    {
        $horarioAcademico->load([
            'periodoClase',
            'unidadDidactica',
            'docente.user',
            'ambiente',
            'turno',
            'programaEstudio'
        ]);
        return new HorarioAcademicoResource($horarioAcademico);
    }

    public function update(HorarioAcademicoRequest $request, HorarioAcademico $horarioAcademico): JsonResponse
    {
        $horarioAcademico->update($request->validated());

        return response()->json([
            'message' => 'Horario académico actualizado exitosamente.',
            'data' => new HorarioAcademicoResource($horarioAcademico->load([
                'periodoClase',
                'unidadDidactica',
                'docente.user',
                'ambiente',
                'turno',
                'programaEstudio'
            ])),
        ]);
    }

    public function destroy(HorarioAcademico $horarioAcademico): JsonResponse
    {
        $horarioAcademico->delete();

        return response()->json([
            'message' => 'Horario académico eliminado exitosamente.',
        ]);
    }

    /**
     * Obtener horario por programa y ciclo (para estudiantes)
     */
    public function porProgramaCiclo(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'ciclo' => 'required|integer',
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
        ]);

        $horarios = HorarioAcademico::with([
            'unidadDidactica',
            'docente.user',
            'ambiente',
            'turno'
        ])
            ->where('programa_estudio_id', $request->input('programa_estudio_id'))
            ->where('ciclo', $request->input('ciclo'))
            ->where('periodo_clase_id', $request->input('periodo_clase_id'))
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();

        return HorarioAcademicoResource::collection($horarios);
    }
}
