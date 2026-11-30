<?php

namespace App\Http\Controllers\Api\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\MatriculaRequest;
use App\Http\Resources\Matricula\MatriculaResource;
use App\Models\DetalleMatricula;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\PeriodoClase;
use App\Models\UnidadDidactica;
use App\Models\HorarioAcademico;
use App\Models\NotaFinal;
use App\Support\AcademicPeriod;
use App\Support\EvaluationRoster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MatriculaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Matricula::with(['estudiante', 'periodoLectivo', 'turno']);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('periodo_lectivo_id')) {
            $query->where('periodo_lectivo_id', $request->input('periodo_lectivo_id'));
        }

        if ($request->filled('estudiante_id')) {
            $query->where('estudiante_id', $request->input('estudiante_id'));
        }

        if ($request->filled('ciclo')) {
            $query->where('ciclo', $request->input('ciclo'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        if ($request->filled('condicion')) {
            $query->where('condicion', $request->input('condicion'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo_matricula', 'ilike', "%{$search}%")
                    ->orWhereHas('estudiante', function ($q) use ($search) {
                        $q->where('codigo', 'ilike', "%{$search}%")
                            ->orWhere('numero_documento', 'ilike', "%{$search}%")
                            ->orWhere('apellido_paterno', 'ilike', "%{$search}%")
                            ->orWhere('nombres', 'ilike', "%{$search}%");
                    });
            });
        }

        $query->withCount('detalles');
        $this->sortQuery($query, $request, 'fecha_matricula', 'desc');

        return MatriculaResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener tipos y condiciones disponibles
     */
    public function opciones(): JsonResponse
    {
        return response()->json([
            'data' => [
                'tipos' => ['Regular', 'Extemporanea', 'Reingreso', 'Traslado'],
                'condiciones' => ['Nuevo', 'Promovido', 'Repitente', 'Reingresante'],
                'estados' => ['Pendiente', 'Matriculado', 'Anulado', 'Reservado'],
            ],
        ]);
    }

    /**
     * Estadísticas de matrículas por periodo
     */
    public function estadisticas(Request $request): JsonResponse
    {
        $periodoId = $request->input('periodo_lectivo_id');

        $query = Matricula::query();
        if ($periodoId) {
            $query->where('periodo_lectivo_id', $periodoId);
        }

        $stats = [
            'total' => (clone $query)->count(),
            'por_estado' => (clone $query)->selectRaw('estado, COUNT(*) as total')
                ->groupBy('estado')
                ->pluck('total', 'estado'),
            'por_tipo' => (clone $query)->selectRaw('tipo, COUNT(*) as total')
                ->groupBy('tipo')
                ->pluck('total', 'tipo'),
            'por_condicion' => (clone $query)->selectRaw('condicion, COUNT(*) as total')
                ->groupBy('condicion')
                ->pluck('total', 'condicion'),
            'por_ciclo' => (clone $query)->selectRaw('ciclo, COUNT(*) as total')
                ->groupBy('ciclo')
                ->orderBy('ciclo')
                ->pluck('total', 'ciclo'),
        ];

        return response()->json(['data' => $stats]);
    }

    public function store(MatriculaRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();
            $estudiante = Estudiante::query()->lockForUpdate()->findOrFail($data['estudiante_id']);
            abort_unless($estudiante->activo && $estudiante->estado === 'Activo', 422, 'El estudiante no está activo.');
            $this->requireOpen($data['periodo_lectivo_id'], $data['periodo_clase_id'] ?? null, $estudiante->programa_estudio_id, $data['ciclo'], $data['seccion'] ?? 'A');

            // Verificar si ya existe matrícula para este estudiante en este periodo
            $existe = Matricula::where('estudiante_id', $data['estudiante_id'])
                ->where('periodo_lectivo_id', $data['periodo_lectivo_id'])
                ->exists();

            if ($existe) {
                return response()->json([
                    'message' => 'El estudiante ya tiene una matrícula en este periodo.',
                ], 422);
            }

            // Generar código de matrícula
            $data['codigo_matricula'] = Matricula::generarCodigo(
                $data['periodo_lectivo_id'],
                $data['estudiante_id']
            );

            $matricula = Matricula::create($data)->refresh();

            // Crear detalles si vienen incluidos
            if (isset($data['unidades_didacticas']) && is_array($data['unidades_didacticas'])) {
                foreach ($data['unidades_didacticas'] as $unidad) {
                    $this->addUnit($matricula, $unidad['unidad_didactica_id'], $unidad['horario_academico_id'] ?? null);
                }
            }

            // Actualizar ciclo actual del estudiante
            if ($data['ciclo'] > $estudiante->ciclo_actual) {
                $estudiante->update(['ciclo_actual' => $data['ciclo']]);
            }

            AcademicPeriod::record('matricula.registrar', $matricula->id);

            return response()->json([
                'message' => 'Matrícula registrada exitosamente.',
                'data' => new MatriculaResource($matricula->load([
                    'estudiante',
                    'periodoLectivo',
                    'turno',
                    'detalles.unidadDidactica'
                ])),
            ], 201);
        });
    }

    public function show(Matricula $matricula): MatriculaResource
    {
        $matricula->load([
            'estudiante.programaEstudio',
            'periodoLectivo',
            'periodoClase',
            'turno',
            'detalles.unidadDidactica',
            'detalles.horarioAcademico'
        ]);
        $matricula->loadCount('detalles');
        return new MatriculaResource($matricula);
    }

    public function update(MatriculaRequest $request, Matricula $matricula): JsonResponse
    {
        $matricula = $this->writeEnrollment($matricula, function (Matricula $enrollment) use ($request) {
            $data = $request->validated();
            foreach (['estudiante_id', 'periodo_lectivo_id', 'periodo_clase_id', 'turno_id', 'ciclo', 'seccion', 'estado'] as $field) {
                abort_if(array_key_exists($field, $data) && $data[$field] != $enrollment->{$field}, 422, 'Use la operación específica para cambiar el estado. La asignación de la matrícula es inmutable.');
            }
            abort_if(!empty($data['unidades_didacticas']), 422, 'Use la operación para agregar unidades.');
            $activating = !$enrollment->activo && ($data['activo'] ?? false);
            $enrollment->update($data);
            if ($activating) {
                $this->synchronizeEvaluationRoster($enrollment);
            }
            AcademicPeriod::record('matricula.editar', $enrollment->id);
        });

        return response()->json([
            'message' => 'Matrícula actualizada exitosamente.',
            'data' => new MatriculaResource($matricula->load([
                'estudiante',
                'periodoLectivo',
                'turno',
                'detalles.unidadDidactica'
            ])),
        ]);
    }

    /**
     * Agregar unidad didáctica a la matrícula
     */
    public function agregarUnidad(Request $request, Matricula $matricula): JsonResponse
    {
        $request->validate([
            'unidad_didactica_id' => 'required|exists:unidades_didacticas,id',
            'horario_academico_id' => 'nullable|exists:horarios_academicos,id',
        ]);

        $matricula = $this->writeEnrollment($matricula, function (Matricula $enrollment) use ($request) {
            $this->addUnit($enrollment, $request->input('unidad_didactica_id'), $request->input('horario_academico_id'));
            AcademicPeriod::record('matricula.agregar_unidad', $enrollment->id);
        });

        return response()->json([
            'message' => 'Unidad didáctica agregada exitosamente.',
            'data' => new MatriculaResource($matricula->load('detalles.unidadDidactica')),
        ]);
    }

    /**
     * Retirar unidad didáctica de la matrícula
     */
    public function retirarUnidad(Request $request, Matricula $matricula): JsonResponse
    {
        $request->validate([
            'detalle_id' => 'required|exists:detalle_matriculas,id',
        ]);

        $matricula = $this->writeEnrollment($matricula, function (Matricula $enrollment) use ($request) {
            $detalle = $enrollment->detalles()->findOrFail($request->input('detalle_id'));
            abort_if(NotaFinal::where(['matricula_id' => $enrollment->id, 'unidad_didactica_id' => $detalle->unidad_didactica_id, 'cerrado' => true])->exists(), 409, 'La unidad tiene notas finales cerradas.');
            $detalle->update(['estado' => 'Retirado']);
            AcademicPeriod::record('matricula.retirar_unidad', $enrollment->id);
        });

        return response()->json([
            'message' => 'Unidad didáctica retirada exitosamente.',
            'data' => new MatriculaResource($matricula->load('detalles.unidadDidactica')),
        ]);
    }

    /**
     * Cambiar estado de la matrícula
     */
    public function cambiarEstado(Request $request, Matricula $matricula): JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:Pendiente,Matriculado,Anulado,Reservado',
            'observaciones' => 'nullable|string',
        ]);

        $matricula = $this->writeEnrollment($matricula, function (Matricula $enrollment) use ($request) {
            $state = $request->input('estado');
            if ($state === $enrollment->estado) {
                return;
            }
            abort_if($enrollment->estado === 'Anulado' || NotaFinal::where('matricula_id', $enrollment->id)->where('cerrado', true)->exists(), 409, 'La matrícula no admite este cambio de estado.');
            $enrollment->update($request->only(['estado', 'observaciones']));
            if ($state === 'Matriculado') {
                $this->synchronizeEvaluationRoster($enrollment);
            }
            AcademicPeriod::record('matricula.estado', $enrollment->id, ['estado' => $state]);
        });

        return response()->json([
            'message' => 'Estado de la matrícula actualizado a: ' . $request->input('estado'),
            'data' => new MatriculaResource($matricula),
        ]);
    }

    public function destroy(Matricula $matricula): JsonResponse
    {
        $this->writeEnrollment($matricula, function (Matricula $enrollment) {
            abort_if($enrollment->estado === 'Matriculado' || NotaFinal::where('matricula_id', $enrollment->id)->exists(), 409, 'La matrícula conserva resultados académicos o permanece activa.');
            $enrollment->delete();
            AcademicPeriod::record('matricula.eliminar', $enrollment->id);
        });

        return response()->json([
            'message' => 'Matrícula eliminada exitosamente.',
        ]);
    }

    private function requireOpen(int $yearPeriod, ?int $classPeriod, int $program, int $cycle, string $section): void
    {
        $periods = PeriodoClase::where('periodo_lectivo_id', $yearPeriod)
            ->when($classPeriod, fn ($q) => $q->whereKey($classPeriod))
            ->orderBy('id')->lockForUpdate()->pluck('id');
        abort_if($classPeriod && $periods->isEmpty(), 422, 'El periodo de clase no pertenece al periodo lectivo.');
        foreach ($periods as $period) {
            AcademicPeriod::requireOpen($period, $program, $cycle, $section);
        }
    }

    private function writeEnrollment(Matricula $enrollment, \Closure $operation): Matricula
    {
        return DB::transaction(function () use ($enrollment, $operation) {
            $this->requireOpen($enrollment->periodo_lectivo_id, $enrollment->periodo_clase_id, $enrollment->estudiante->programa_estudio_id, $enrollment->ciclo, $enrollment->seccion);
            $enrollment = Matricula::query()->lockForUpdate()->findOrFail($enrollment->id);
            $operation($enrollment);

            return $enrollment;
        });
    }

    private function addUnit(Matricula $enrollment, int $unitId, ?int $scheduleId): void
    {
        abort_if($enrollment->estado === 'Anulado', 409, 'La matrícula está anulada.');
        $unit = UnidadDidactica::with('planEstudio')->findOrFail($unitId);
        abort_unless($unit->activo && $unit->planEstudio->activo
            && $unit->planEstudio->programa_estudio_id == $enrollment->estudiante->programa_estudio_id,
            422, 'La unidad no pertenece a un plan activo del programa.');
        if ($scheduleId) {
            $schedule = HorarioAcademico::with('periodoClase')->lockForUpdate()->findOrFail($scheduleId);
            abort_unless($schedule->activo && $schedule->unidad_didactica_id == $unitId
                && $schedule->periodoClase->periodo_lectivo_id == $enrollment->periodo_lectivo_id
                && (!$enrollment->periodo_clase_id || $schedule->periodo_clase_id == $enrollment->periodo_clase_id)
                && $schedule->turno_id == $enrollment->turno_id && $schedule->seccion === $enrollment->seccion
                && $schedule->ciclo == $unit->ciclo, 422, 'El horario no corresponde al grupo de la matrícula.');
            $registered = DetalleMatricula::where('horario_academico_id', $scheduleId)->where('estado', '!=', 'Retirado')->count();
            abort_if($registered >= $schedule->capacidad_maxima, 422, 'El horario alcanzó su capacidad.');
        }
        abort_if($enrollment->detalles()->where('unidad_didactica_id', $unitId)->exists(), 409, 'La unidad ya pertenece a la matrícula.');
        $detail = $enrollment->detalles()->create([
            'unidad_didactica_id' => $unitId,
            'horario_academico_id' => $scheduleId,
            'numero_vez' => 1,
            'estado' => 'Matriculado',
        ]);
        EvaluationRoster::synchronize($detail->setRelation('matricula', $enrollment));
    }

    private function synchronizeEvaluationRoster(Matricula $enrollment): void
    {
        foreach ($enrollment->detalles()->where('estado', 'Matriculado')->lazyById() as $detail) {
            EvaluationRoster::synchronize($detail->setRelation('matricula', $enrollment));
        }
    }
}
