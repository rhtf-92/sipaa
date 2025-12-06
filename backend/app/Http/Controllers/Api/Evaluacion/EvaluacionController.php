<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluacion\EvaluacionRequest;
use App\Http\Resources\Evaluacion\EvaluacionResource;
use App\Models\Evaluacion;
use App\Models\Nota;
use App\Models\DetalleMatricula;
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
        $query->orderBy($request->input('sort_by', 'fecha_programada'), $request->input('sort_dir', 'desc'));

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
        $evaluacion = Evaluacion::create($request->validated());

        // Crear notas pendientes para todos los estudiantes matriculados
        $this->crearNotasPendientes($evaluacion);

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
        $evaluacion->update($request->validated());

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

        $evaluacion->update([
            'estado' => $request->input('estado'),
            'fecha_cierre' => $request->input('estado') === 'Cerrada' ? now() : $evaluacion->fecha_cierre,
        ]);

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
        if ($evaluacion->estado === 'Cerrada') {
            return response()->json([
                'message' => 'No se puede eliminar una evaluación cerrada.',
            ], 422);
        }

        $evaluacion->notas()->delete();
        $evaluacion->delete();

        return response()->json([
            'message' => 'Evaluación eliminada exitosamente.',
        ]);
    }

    /**
     * Crear notas pendientes para estudiantes matriculados
     */
    private function crearNotasPendientes(Evaluacion $evaluacion): void
    {
        $detalles = DetalleMatricula::where('unidad_didactica_id', $evaluacion->unidad_didactica_id)
            ->where('estado', 'Matriculado')
            ->with('matricula')
            ->get();

        foreach ($detalles as $detalle) {
            Nota::firstOrCreate([
                'evaluacion_id' => $evaluacion->id,
                'estudiante_id' => $detalle->matricula->estudiante_id,
            ], [
                'matricula_id' => $detalle->matricula_id,
                'estado' => 'Pendiente',
            ]);
        }
    }
}
