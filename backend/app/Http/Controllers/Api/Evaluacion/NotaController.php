<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluacion\NotaRequest;
use App\Http\Resources\Evaluacion\NotaResource;
use App\Models\Evaluacion;
use App\Models\Nota;
use App\Models\PromedioCapacidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class NotaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Nota::with(['evaluacion', 'estudiante', 'matricula']);

        if ($request->filled('evaluacion_id')) {
            $query->where('evaluacion_id', $request->input('evaluacion_id'));
        }

        if ($request->filled('estudiante_id')) {
            $query->where('estudiante_id', $request->input('estudiante_id'));
        }

        if ($request->filled('matricula_id')) {
            $query->where('matricula_id', $request->input('matricula_id'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $query->orderBy($request->input('sort_by', 'created_at'), $request->input('sort_dir', 'desc'));

        return NotaResource::collection($query->paginate($request->input('per_page', 50)));
    }

    /**
     * Obtener notas de una evaluación con datos de estudiantes
     */
    public function porEvaluacion(Request $request, Evaluacion $evaluacion): AnonymousResourceCollection
    {
        $notas = Nota::with(['estudiante', 'matricula'])
            ->where('evaluacion_id', $evaluacion->id)
            ->orderBy('estudiante_id')
            ->get();

        return NotaResource::collection($notas);
    }

    /**
     * Registrar nota individual
     */
    public function registrar(Request $request): JsonResponse
    {
        $request->validate([
            'evaluacion_id' => 'required|exists:evaluaciones,id',
            'estudiante_id' => 'required|exists:estudiantes,id',
            'nota' => 'required|numeric|min:0|max:20',
            'observaciones' => 'nullable|string',
        ]);

        $evaluacion = Evaluacion::findOrFail($request->input('evaluacion_id'));

        if (!$evaluacion->puedeRegistrarNotas()) {
            return response()->json([
                'message' => 'La evaluación no permite registro de notas en su estado actual.',
            ], 422);
        }

        $nota = Nota::where('evaluacion_id', $request->input('evaluacion_id'))
            ->where('estudiante_id', $request->input('estudiante_id'))
            ->first();

        if (!$nota) {
            return response()->json([
                'message' => 'No existe registro de nota para este estudiante en esta evaluación.',
            ], 404);
        }

        $nota->update([
            'nota' => $request->input('nota'),
            'observaciones' => $request->input('observaciones'),
            'estado' => 'Registrada',
            'registrado_por' => auth()->id(),
            'fecha_registro' => now(),
        ]);

        // Actualizar promedio de capacidad si aplica
        $this->actualizarPromedioCapacidad($nota);

        return response()->json([
            'message' => 'Nota registrada exitosamente.',
            'data' => new NotaResource($nota->load(['evaluacion', 'estudiante'])),
        ]);
    }

    /**
     * Registrar notas masivas
     */
    public function registrarMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'evaluacion_id' => 'required|exists:evaluaciones,id',
            'notas' => 'required|array',
            'notas.*.estudiante_id' => 'required|exists:estudiantes,id',
            'notas.*.nota' => 'required|numeric|min:0|max:20',
            'notas.*.observaciones' => 'nullable|string',
        ]);

        $evaluacion = Evaluacion::findOrFail($request->input('evaluacion_id'));

        if (!$evaluacion->puedeRegistrarNotas()) {
            return response()->json([
                'message' => 'La evaluación no permite registro de notas en su estado actual.',
            ], 422);
        }

        $actualizadas = 0;
        DB::transaction(function () use ($request, &$actualizadas) {
            foreach ($request->input('notas') as $notaData) {
                $nota = Nota::where('evaluacion_id', $request->input('evaluacion_id'))
                    ->where('estudiante_id', $notaData['estudiante_id'])
                    ->first();

                if ($nota) {
                    $nota->update([
                        'nota' => $notaData['nota'],
                        'observaciones' => $notaData['observaciones'] ?? null,
                        'estado' => 'Registrada',
                        'registrado_por' => auth()->id(),
                        'fecha_registro' => now(),
                    ]);
                    $this->actualizarPromedioCapacidad($nota);
                    $actualizadas++;
                }
            }
        });

        return response()->json([
            'message' => "{$actualizadas} notas registradas exitosamente.",
        ]);
    }

    /**
     * Ver nota de un estudiante
     */
    public function show(Nota $nota): NotaResource
    {
        $nota->load(['evaluacion', 'estudiante', 'matricula']);
        return new NotaResource($nota);
    }

    /**
     * Justificar ausencia
     */
    public function justificar(Request $request, Nota $nota): JsonResponse
    {
        $request->validate([
            'observaciones' => 'required|string',
        ]);

        $nota->update([
            'estado' => 'Justificada',
            'observaciones' => $request->input('observaciones'),
            'registrado_por' => auth()->id(),
            'fecha_registro' => now(),
        ]);

        return response()->json([
            'message' => 'Nota justificada exitosamente.',
            'data' => new NotaResource($nota),
        ]);
    }

    /**
     * Actualizar promedio de capacidad
     */
    private function actualizarPromedioCapacidad(Nota $nota): void
    {
        $evaluacion = $nota->evaluacion;
        if (!$evaluacion->capacidad_id)
            return;

        $promedio = PromedioCapacidad::firstOrCreate([
            'matricula_id' => $nota->matricula_id,
            'capacidad_id' => $evaluacion->capacidad_id,
        ], [
            'unidad_didactica_id' => $evaluacion->unidad_didactica_id,
        ]);

        $promedio->recalcular();
    }
}
