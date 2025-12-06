<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluacion\AsistenciaRequest;
use App\Http\Resources\Evaluacion\AsistenciaResource;
use App\Models\Asistencia;
use App\Models\DetalleMatricula;
use App\Models\HorarioAcademico;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AsistenciaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Asistencia::with(['horarioAcademico', 'estudiante', 'matricula']);

        if ($request->filled('horario_academico_id')) {
            $query->where('horario_academico_id', $request->input('horario_academico_id'));
        }

        if ($request->filled('estudiante_id')) {
            $query->where('estudiante_id', $request->input('estudiante_id'));
        }

        if ($request->filled('matricula_id')) {
            $query->where('matricula_id', $request->input('matricula_id'));
        }

        if ($request->filled('fecha')) {
            $query->whereDate('fecha', $request->input('fecha'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $query->orderBy($request->input('sort_by', 'fecha'), $request->input('sort_dir', 'desc'));

        return AsistenciaResource::collection($query->paginate($request->input('per_page', 50)));
    }

    /**
     * Obtener estados disponibles
     */
    public function estados(): JsonResponse
    {
        return response()->json([
            'data' => ['Presente', 'Ausente', 'Tardanza', 'Justificado'],
        ]);
    }

    /**
     * Obtener asistencias de un horario en una fecha
     */
    public function porHorarioFecha(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'horario_academico_id' => 'required|exists:horarios_academicos,id',
            'fecha' => 'required|date',
        ]);

        $asistencias = Asistencia::with(['estudiante'])
            ->where('horario_academico_id', $request->input('horario_academico_id'))
            ->whereDate('fecha', $request->input('fecha'))
            ->orderBy('estudiante_id')
            ->get();

        return AsistenciaResource::collection($asistencias);
    }

    /**
     * Registrar asistencia individual
     */
    public function store(AsistenciaRequest $request): JsonResponse
    {
        $asistencia = Asistencia::updateOrCreate(
            [
                'horario_academico_id' => $request->input('horario_academico_id'),
                'estudiante_id' => $request->input('estudiante_id'),
                'fecha' => $request->input('fecha'),
            ],
            [
                'matricula_id' => $request->input('matricula_id'),
                'estado' => $request->input('estado'),
                'observaciones' => $request->input('observaciones'),
                'registrado_por' => auth()->id(),
            ]
        );

        return response()->json([
            'message' => 'Asistencia registrada exitosamente.',
            'data' => new AsistenciaResource($asistencia->load(['horarioAcademico', 'estudiante'])),
        ], 201);
    }

    /**
     * Registrar asistencias masivas
     */
    public function registrarMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'horario_academico_id' => 'required|exists:horarios_academicos,id',
            'fecha' => 'required|date',
            'asistencias' => 'required|array',
            'asistencias.*.estudiante_id' => 'required|exists:estudiantes,id',
            'asistencias.*.matricula_id' => 'required|exists:matriculas,id',
            'asistencias.*.estado' => 'required|in:Presente,Ausente,Tardanza,Justificado',
            'asistencias.*.observaciones' => 'nullable|string',
        ]);

        $registradas = 0;
        DB::transaction(function () use ($request, &$registradas) {
            foreach ($request->input('asistencias') as $asistenciaData) {
                Asistencia::updateOrCreate(
                    [
                        'horario_academico_id' => $request->input('horario_academico_id'),
                        'estudiante_id' => $asistenciaData['estudiante_id'],
                        'fecha' => $request->input('fecha'),
                    ],
                    [
                        'matricula_id' => $asistenciaData['matricula_id'],
                        'estado' => $asistenciaData['estado'],
                        'observaciones' => $asistenciaData['observaciones'] ?? null,
                        'registrado_por' => auth()->id(),
                    ]
                );
                $registradas++;
            }
        });

        return response()->json([
            'message' => "{$registradas} asistencias registradas exitosamente.",
        ]);
    }

    /**
     * Generar lista de asistencia para un horario
     */
    public function generarLista(Request $request): JsonResponse
    {
        $request->validate([
            'horario_academico_id' => 'required|exists:horarios_academicos,id',
            'fecha' => 'required|date',
        ]);

        $horario = HorarioAcademico::with(['unidadDidactica'])->findOrFail($request->input('horario_academico_id'));

        // Obtener estudiantes matriculados en la unidad didáctica
        $detalles = DetalleMatricula::where('unidad_didactica_id', $horario->unidad_didactica_id)
            ->where('estado', 'Matriculado')
            ->with(['matricula.estudiante'])
            ->get();

        $asistenciasCreadas = 0;
        foreach ($detalles as $detalle) {
            Asistencia::firstOrCreate([
                'horario_academico_id' => $request->input('horario_academico_id'),
                'estudiante_id' => $detalle->matricula->estudiante_id,
                'fecha' => $request->input('fecha'),
            ], [
                'matricula_id' => $detalle->matricula_id,
                'estado' => 'Presente', // Por defecto presente
                'registrado_por' => auth()->id(),
            ]);
            $asistenciasCreadas++;
        }

        return response()->json([
            'message' => "Lista de asistencia generada con {$asistenciasCreadas} estudiantes.",
        ]);
    }

    /**
     * Estadísticas de asistencia de un estudiante
     */
    public function estadisticasEstudiante(Request $request): JsonResponse
    {
        $request->validate([
            'matricula_id' => 'required|exists:matriculas,id',
        ]);

        $asistencias = Asistencia::where('matricula_id', $request->input('matricula_id'))->get();

        $stats = [
            'total' => $asistencias->count(),
            'presentes' => $asistencias->where('estado', 'Presente')->count(),
            'ausentes' => $asistencias->where('estado', 'Ausente')->count(),
            'tardanzas' => $asistencias->where('estado', 'Tardanza')->count(),
            'justificados' => $asistencias->where('estado', 'Justificado')->count(),
            'porcentaje_asistencia' => $asistencias->count() > 0
                ? round(($asistencias->where('estado', 'Presente')->count() / $asistencias->count()) * 100, 2)
                : 100,
        ];

        return response()->json(['data' => $stats]);
    }

    public function show(Asistencia $asistencia): AsistenciaResource
    {
        $asistencia->load(['horarioAcademico', 'estudiante', 'matricula']);
        return new AsistenciaResource($asistencia);
    }

    public function update(AsistenciaRequest $request, Asistencia $asistencia): JsonResponse
    {
        $asistencia->update($request->validated() + ['registrado_por' => auth()->id()]);

        return response()->json([
            'message' => 'Asistencia actualizada exitosamente.',
            'data' => new AsistenciaResource($asistencia->load(['horarioAcademico', 'estudiante'])),
        ]);
    }

    public function destroy(Asistencia $asistencia): JsonResponse
    {
        $asistencia->delete();

        return response()->json([
            'message' => 'Asistencia eliminada exitosamente.',
        ]);
    }
}
