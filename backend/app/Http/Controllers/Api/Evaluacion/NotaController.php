<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evaluacion\NotaRequest;
use App\Http\Resources\Evaluacion\NotaResource;
use App\Models\Evaluacion;
use App\Models\Nota;
use App\Models\PromedioCapacidad;
use App\Support\AcademicPeriod;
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

        $this->sortQuery($query, $request, 'created_at', 'desc');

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

        $nota = DB::transaction(function () use ($request) {
            $evaluation = Evaluacion::findOrFail($request->input('evaluacion_id'));
            $period = AcademicPeriod::lock($evaluation->periodo_clase_id);
            $evaluation->refresh();
            abort_unless($evaluation->puedeRegistrarNotas(), 422, 'La evaluación no está abierta al registro de notas.');
            $note = $evaluation->notas()->where('estudiante_id', $request->input('estudiante_id'))->firstOrFail();
            $this->writeGrade($note, $period, $request->input('nota'), $request->input('observaciones'));

            return $note;
        });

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
            'notas' => 'required|array|max:100',
            'notas.*.estudiante_id' => 'required|distinct|exists:estudiantes,id',
            'notas.*.nota' => 'required|numeric|min:0|max:20',
            'notas.*.observaciones' => 'nullable|string',
        ]);

        $actualizadas = DB::transaction(function () use ($request) {
            $evaluation = Evaluacion::findOrFail($request->input('evaluacion_id'));
            $period = AcademicPeriod::lock($evaluation->periodo_clase_id);
            $evaluation->refresh();
            abort_unless($evaluation->puedeRegistrarNotas(), 422, 'La evaluación no está abierta al registro de notas.');
            $grades = $request->input('notas');
            $notes = $evaluation->notas()->whereIn('estudiante_id', array_column($grades, 'estudiante_id'))->get()->keyBy('estudiante_id');
            abort_unless($notes->count() === count($grades), 422, 'Hay estudiantes sin registro en esta evaluación.');

            foreach ($grades as $grade) {
                $this->writeGrade($notes->get($grade['estudiante_id']), $period, $grade['nota'], $grade['observaciones'] ?? null);
            }

            return count($grades);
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

        DB::transaction(function () use ($request, $nota) {
            $period = AcademicPeriod::lock($nota->evaluacion->periodo_clase_id);
            $nota->refresh();
            abort_unless($nota->evaluacion->puedeRegistrarNotas(), 422, 'La evaluación no está abierta.');
            $this->ensureWritable($nota, $period);
            $nota->update([
                'nota' => null,
                'estado' => 'Justificada',
                'observaciones' => $request->input('observaciones'),
                'registrado_por' => auth()->id(),
                'fecha_registro' => now(),
            ]);
            $this->actualizarPromedioCapacidad($nota);
            AcademicPeriod::record('nota.justificar', $nota->id);
        });

        return response()->json([
            'message' => 'Nota justificada exitosamente.',
            'data' => new NotaResource($nota),
        ]);
    }

    private function writeGrade(Nota $note, \App\Models\PeriodoClase $period, float $value, ?string $observations): void
    {
        $this->ensureWritable($note, $period);
        abort_if($value > $note->evaluacion->nota_maxima, 422, 'La nota supera el máximo de la evaluación.');
        $note->update([
            'nota' => $value,
            'observaciones' => $observations,
            'estado' => 'Registrada',
            'registrado_por' => auth()->id(),
            'fecha_registro' => now(),
        ]);
        $this->actualizarPromedioCapacidad($note);
        AcademicPeriod::record('nota.registrar', $note->id);
    }

    private function ensureWritable(Nota $note, \App\Models\PeriodoClase $period): void
    {
        AcademicPeriod::forEnrollment($period, $note->matricula);
        abort_if(\App\Models\NotaFinal::where([
            'periodo_clase_id' => $period->id,
            'matricula_id' => $note->matricula_id,
            'unidad_didactica_id' => $note->evaluacion->unidad_didactica_id,
            'cerrado' => true,
        ])->exists(), 409, 'La nota final de esta unidad ya está cerrada.');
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
