<?php

namespace App\Http\Controllers\Api\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\MatriculaRequest;
use App\Http\Resources\Matricula\MatriculaResource;
use App\Models\DetalleMatricula;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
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
        $query->orderBy($request->input('sort_by', 'fecha_matricula'), $request->input('sort_dir', 'desc'));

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

            $matricula = Matricula::create($data);

            // Crear detalles si vienen incluidos
            if (isset($data['unidades_didacticas']) && is_array($data['unidades_didacticas'])) {
                foreach ($data['unidades_didacticas'] as $unidad) {
                    DetalleMatricula::create([
                        'matricula_id' => $matricula->id,
                        'unidad_didactica_id' => $unidad['unidad_didactica_id'],
                        'horario_academico_id' => $unidad['horario_academico_id'] ?? null,
                        'numero_vez' => 1,
                        'estado' => 'Matriculado',
                    ]);
                }
            }

            // Actualizar ciclo actual del estudiante
            $estudiante = Estudiante::find($data['estudiante_id']);
            if ($estudiante && $data['ciclo'] > $estudiante->ciclo_actual) {
                $estudiante->update(['ciclo_actual' => $data['ciclo']]);
            }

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
        $matricula->update($request->validated());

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

        // Verificar si ya está matriculado en esa unidad
        $existe = $matricula->detalles()
            ->where('unidad_didactica_id', $request->input('unidad_didactica_id'))
            ->exists();

        if ($existe) {
            return response()->json([
                'message' => 'El estudiante ya está matriculado en esta unidad didáctica.',
            ], 422);
        }

        $detalle = DetalleMatricula::create([
            'matricula_id' => $matricula->id,
            'unidad_didactica_id' => $request->input('unidad_didactica_id'),
            'horario_academico_id' => $request->input('horario_academico_id'),
            'numero_vez' => 1,
            'estado' => 'Matriculado',
        ]);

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

        $detalle = $matricula->detalles()->find($request->input('detalle_id'));

        if (!$detalle) {
            return response()->json([
                'message' => 'El detalle no pertenece a esta matrícula.',
            ], 422);
        }

        $detalle->update(['estado' => 'Retirado']);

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

        $matricula->update([
            'estado' => $request->input('estado'),
            'observaciones' => $request->input('observaciones'),
        ]);

        return response()->json([
            'message' => 'Estado de la matrícula actualizado a: ' . $request->input('estado'),
            'data' => new MatriculaResource($matricula),
        ]);
    }

    public function destroy(Matricula $matricula): JsonResponse
    {
        if ($matricula->estado === 'Matriculado') {
            return response()->json([
                'message' => 'No se puede eliminar una matrícula con estado Matriculado. Primero anúlela.',
            ], 422);
        }

        $matricula->detalles()->delete();
        $matricula->delete();

        return response()->json([
            'message' => 'Matrícula eliminada exitosamente.',
        ]);
    }
}
