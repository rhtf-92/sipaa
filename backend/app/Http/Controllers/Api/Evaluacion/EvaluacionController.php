<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluacion\EvaluacionRequest;
use App\Http\Resources\Evaluacion\EvaluacionResource;
use App\Models\Evaluacion;
use App\Models\Nota;
use App\Models\HorarioAcademico;
use App\Models\UnidadDidactica;
use App\Models\PeriodoClase;
use App\Support\AcademicPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EvaluacionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Evaluacion::with(['periodoClase', 'unidadDidactica', 'capacidad', 'docente.user']);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('periodo_clase_id')) {
            $query->where('periodo_clase_id', $request->input('periodo_clase_id'));
        }

        if ($request->filled('unidad_didactica_id')) {
            $query->where('unidad_didactica_id', $request->input('unidad_didactica_id'));
        }

        if ($request->filled('docente_id')) {
            $query->where('docente_id', $request->input('docente_id'));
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

        $query->withCount('notas');
        $this->sortQuery($query, $request, 'fecha_programada', 'desc');

        return EvaluacionResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener tipos y estados disponibles
     */
    public function opciones(): JsonResponse
    {
        return response()->json([
            'data' => [
                'tipos' => ['Examen', 'Practica', 'Trabajo', 'Exposicion', 'Proyecto', 'Otro'],
                'estados' => ['Programada', 'EnCurso', 'Cerrada', 'Anulada'],
            ],
        ]);
    }

    public function store(EvaluacionRequest $request): JsonResponse
    {
        $evaluacion = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $period = AcademicPeriod::lock($data['periodo_clase_id']);
            $unit = $this->validateAssignment($data, $period);
            $evaluation = Evaluacion::create($data + ['estado' => 'Programada']);
            $this->crearNotasPendientes($evaluation, $period, $unit);

            return $evaluation;
        });

        return response()->json([
            'message' => 'Evaluación creada exitosamente.',
            'data' => new EvaluacionResource($evaluacion->load([
                'periodoClase',
                'unidadDidactica',
                'capacidad',
                'docente.user'
            ])),
        ], 201);
    }

    public function show(Evaluacion $evaluacion): EvaluacionResource
    {
        $evaluacion->load(['periodoClase', 'unidadDidactica', 'capacidad', 'docente.user']);
        $evaluacion->loadCount('notas');
        return new EvaluacionResource($evaluacion);
    }

    public function update(EvaluacionRequest $request, Evaluacion $evaluacion): JsonResponse
    {
        DB::transaction(function () use ($request, $evaluacion) {
            $period = AcademicPeriod::lock($evaluacion->periodo_clase_id);
            $evaluacion->refresh();
            $data = $request->validated();
            foreach (['periodo_clase_id', 'unidad_didactica_id', 'docente_id', 'capacidad_id'] as $field) {
                abort_if(array_key_exists($field, $data) && $data[$field] != $evaluacion->{$field}, 422, 'La asignación de una evaluación existente es inmutable.');
            }
            $this->validateAssignment($evaluacion->getAttributes(), $period);
            abort_if(in_array($evaluacion->estado, ['Cerrada', 'Anulada'], true), 409, 'La evaluación ya está finalizada.');
            abort_if(isset($data['estado']) && $data['estado'] !== $evaluacion->estado, 422, 'Use la operación de cambio de estado.');
            abort_if(isset($data['nota_maxima']) && $evaluacion->notas()->where('nota', '>', $data['nota_maxima'])->exists(), 422, 'Hay notas superiores al nuevo máximo.');
            $evaluacion->update($data);
        });

        return response()->json([
            'message' => 'Evaluación actualizada exitosamente.',
            'data' => new EvaluacionResource($evaluacion->load([
                'periodoClase',
                'unidadDidactica',
                'capacidad',
                'docente.user'
            ])),
        ]);
    }

    /**
     * Cambiar estado de la evaluación
     */
    public function cambiarEstado(Request $request, Evaluacion $evaluacion): JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:Programada,EnCurso,Cerrada,Anulada',
        ]);

        DB::transaction(function () use ($request, $evaluacion) {
            $period = AcademicPeriod::lock($evaluacion->periodo_clase_id);
            $evaluacion->refresh();
            $state = $request->input('estado');
            if ($state === $evaluacion->estado) {
                return;
            }
            $this->validateAssignment($evaluacion->getAttributes(), $period);
            $allowed = match ($evaluacion->estado) {
                'Programada' => ['EnCurso', 'Anulada'],
                'EnCurso' => ['Cerrada', 'Anulada'],
                default => [],
            };
            abort_unless(in_array($state, $allowed, true), 409, 'La transición de evaluación no está permitida.');
            abort_if($state === 'Cerrada' && $evaluacion->notas()->where('estado', 'Pendiente')->exists(), 422, 'Hay notas pendientes de registro.');
            $evaluacion->update([
                'estado' => $state,
                'fecha_cierre' => $state === 'Cerrada' ? now() : $evaluacion->fecha_cierre,
            ]);
            AcademicPeriod::record('evaluacion.estado', $evaluacion->id, ['estado' => $state]);
        });

        return response()->json([
            'message' => 'Estado de la evaluación actualizado a: ' . $request->input('estado'),
            'data' => new EvaluacionResource($evaluacion),
        ]);
    }

    /**
     * Obtener estadísticas de la evaluación
     */
    public function estadisticas(Evaluacion $evaluacion): JsonResponse
    {
        $notas = $evaluacion->notas()->where('estado', 'Registrada')->get();

        $stats = [
            'total_estudiantes' => $evaluacion->notas()->count(),
            'notas_registradas' => $notas->count(),
            'notas_pendientes' => $evaluacion->notas()->where('estado', 'Pendiente')->count(),
            'promedio' => $notas->avg('nota'),
            'nota_maxima' => $notas->max('nota'),
            'nota_minima' => $notas->min('nota'),
            'aprobados' => $notas->where('nota', '>=', $evaluacion->nota_maxima * 0.55)->count(),
            'desaprobados' => $notas->where('nota', '<', $evaluacion->nota_maxima * 0.55)->count(),
        ];

        return response()->json(['data' => $stats]);
    }

    public function destroy(Evaluacion $evaluacion): JsonResponse
    {
        DB::transaction(function () use ($evaluacion) {
            $period = AcademicPeriod::lock($evaluacion->periodo_clase_id);
            $evaluacion->refresh();
            $this->validateAssignment($evaluacion->getAttributes(), $period);
            abort_if($evaluacion->estado !== 'Programada' || $evaluacion->notas()->where('estado', '!=', 'Pendiente')->exists(), 409, 'Solo se puede eliminar una evaluación programada sin calificaciones.');
            $evaluacion->delete();
        });

        return response()->json([
            'message' => 'Evaluación eliminada exitosamente.',
        ]);
    }

    /**
     * Crear notas pendientes para estudiantes matriculados
     */
    private function validateAssignment(array $data, PeriodoClase $period): UnidadDidactica
    {
        $unit = UnidadDidactica::with('planEstudio')->findOrFail($data['unidad_didactica_id']);
        abort_unless(HorarioAcademico::where([
            'periodo_clase_id' => $period->id,
            'unidad_didactica_id' => $unit->id,
            'docente_id' => $data['docente_id'],
            'activo' => true,
        ])->exists(), 422, 'El docente no tiene la unidad asignada en este periodo.');
        abort_if(isset($data['capacidad_id']) && !$unit->capacidades()->whereKey($data['capacidad_id'])->exists(), 422, 'La capacidad no pertenece a la unidad.');
        AcademicPeriod::requireOpen($period->id, $unit->planEstudio->programa_estudio_id, $unit->ciclo);

        return $unit;
    }

    private function crearNotasPendientes(Evaluacion $evaluation, PeriodoClase $period, UnidadDidactica $unit): void
    {
        $schedules = HorarioAcademico::where([
            'periodo_clase_id' => $period->id,
            'unidad_didactica_id' => $unit->id,
            'docente_id' => $evaluation->docente_id,
            'activo' => true,
        ])->get();

        foreach ($schedules as $schedule) {
            foreach (AcademicPeriod::scheduleDetails($period, $schedule)->with('matricula')->lazyById() as $detail) {
                $evaluation->notas()->firstOrCreate([
                    'estudiante_id' => $detail->matricula->estudiante_id,
                ], ['matricula_id' => $detail->matricula_id, 'estado' => 'Pendiente']);
            }
        }
    }
}
