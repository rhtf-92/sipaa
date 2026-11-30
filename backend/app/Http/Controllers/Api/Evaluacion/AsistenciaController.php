<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluacion\AsistenciaRequest;
use App\Http\Resources\Evaluacion\AsistenciaResource;
use App\Models\Asistencia;
use App\Models\NotaFinal;
use App\Models\PeriodoClase;
use App\Support\AcademicPeriod;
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

        $this->sortQuery($query, $request, 'fecha', 'desc');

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
            'fecha' => 'required|date_format:Y-m-d',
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
        $asistencia = DB::transaction(function () use ($request) {
            $data = $request->validated();
            [$period, $schedule] = $this->lockSchedule($data['horario_academico_id']);

            return $this->writeAttendance($period, $schedule, $data['fecha'], $data);
        });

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
            'fecha' => 'required|date_format:Y-m-d',
            'asistencias' => 'required|array|max:100',
            'asistencias.*.estudiante_id' => 'required|distinct|exists:estudiantes,id',
            'asistencias.*.matricula_id' => 'required|exists:matriculas,id',
            'asistencias.*.estado' => 'required|in:Presente,Ausente,Tardanza,Justificado',
            'asistencias.*.observaciones' => 'nullable|string',
        ]);

        $registradas = DB::transaction(function () use ($request) {
            [$period, $schedule] = $this->lockSchedule($request->input('horario_academico_id'));
            $items = $request->input('asistencias');
            foreach ($items as $item) {
                $this->writeAttendance($period, $schedule, $request->input('fecha'), $item);
            }

            return count($items);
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
            'fecha' => 'required|date_format:Y-m-d',
        ]);

        $asistenciasCreadas = DB::transaction(function () use ($request) {
            [$period, $schedule] = $this->lockSchedule($request->input('horario_academico_id'));
            $count = 0;
            $date = $request->input('fecha');
            foreach (AcademicPeriod::scheduleDetails($period, $schedule)->with('matricula')->lazyById() as $detail) {
                if (!Asistencia::where([
                    'horario_academico_id' => $schedule->id,
                    'estudiante_id' => $detail->matricula->estudiante_id,
                    'fecha' => $date,
                ])->exists()) {
                    $this->writeAttendance($period, $schedule, $date, [
                        'estudiante_id' => $detail->matricula->estudiante_id,
                        'matricula_id' => $detail->matricula_id,
                        'estado' => 'Presente',
                    ]);
                    $count++;
                }
            }

            return $count;
        });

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
        DB::transaction(function () use ($request, $asistencia) {
            [$period, $schedule] = $this->lockSchedule($asistencia->horario_academico_id);
            $asistencia->refresh();
            $data = $request->validated();
            abort_if($data['horario_academico_id'] != $asistencia->horario_academico_id
                || $data['estudiante_id'] != $asistencia->estudiante_id
                || $data['matricula_id'] != $asistencia->matricula_id
                || $data['fecha'] !== $asistencia->fecha->toDateString(), 422, 'La identificación de la asistencia es inmutable.');
            $this->writeAttendance($period, $schedule, $data['fecha'], $data);
            $asistencia->refresh();
        });

        return response()->json([
            'message' => 'Asistencia actualizada exitosamente.',
            'data' => new AsistenciaResource($asistencia->load(['horarioAcademico', 'estudiante'])),
        ]);
    }

    public function destroy(Asistencia $asistencia): JsonResponse
    {
        DB::transaction(function () use ($asistencia) {
            [$period, $schedule] = $this->lockSchedule($asistencia->horario_academico_id);
            $this->ensureWritable($period, $schedule, $asistencia->matricula_id);
            $asistencia->delete();
            AcademicPeriod::record('asistencia.eliminar', $asistencia->id);
        });

        return response()->json([
            'message' => 'Asistencia eliminada exitosamente.',
        ]);
    }
    private function lockSchedule(int $id): array
    {
        $schedule = HorarioAcademico::findOrFail($id);
        $period = AcademicPeriod::lock($schedule->periodo_clase_id);
        $schedule->refresh();
        abort_unless($schedule->periodo_clase_id === $period->id && $schedule->activo, 409, 'El horario ya no está habilitado.');
        AcademicPeriod::requireOpen($period->id, $schedule->programa_estudio_id, $schedule->ciclo, $schedule->seccion);

        return [$period, $schedule];
    }

    private function ensureWritable(PeriodoClase $period, HorarioAcademico $schedule, int $enrollment): void
    {
        abort_if(NotaFinal::where([
            'matricula_id' => $enrollment,
            'periodo_clase_id' => $period->id,
            'unidad_didactica_id' => $schedule->unidad_didactica_id,
            'cerrado' => true,
        ])->exists(), 409, 'La nota final de esta unidad ya está cerrada.');
    }

    private function writeAttendance(PeriodoClase $period, HorarioAcademico $schedule, string $date, array $data): Asistencia
    {
        $valid = AcademicPeriod::scheduleDetails($period, $schedule)->where('matricula_id', $data['matricula_id'])
            ->whereHas('matricula', fn ($query) => $query->where('estudiante_id', $data['estudiante_id']))->exists();
        abort_unless($valid, 422, 'El estudiante y la matrícula deben pertenecer al horario.');
        $this->ensureWritable($period, $schedule, $data['matricula_id']);
        $attendance = Asistencia::updateOrCreate([
            'horario_academico_id' => $schedule->id,
            'estudiante_id' => $data['estudiante_id'],
            'fecha' => $date,
        ], [
            'matricula_id' => $data['matricula_id'],
            'estado' => $data['estado'],
            'observaciones' => $data['observaciones'] ?? null,
            'registrado_por' => auth()->id(),
        ]);
        AcademicPeriod::record('asistencia.registrar', $attendance->id);

        return $attendance;
    }
}
