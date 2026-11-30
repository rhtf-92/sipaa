<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Resources\Evaluacion\NotaFinalResource;
use App\Models\Asistencia;
use App\Models\DetalleMatricula;
use App\Models\Matricula;
use App\Models\NotaFinal;
use App\Models\Nota;
use App\Support\AcademicPeriod;
use App\Support\EvaluationRoster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class NotaFinalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = NotaFinal::with(['matricula.estudiante', 'unidadDidactica', 'periodoClase']);

        if ($request->filled('periodo_clase_id')) {
            $query->where('periodo_clase_id', $request->input('periodo_clase_id'));
        }

        if ($request->filled('matricula_id')) {
            $query->where('matricula_id', $request->input('matricula_id'));
        }

        if ($request->filled('unidad_didactica_id')) {
            $query->where('unidad_didactica_id', $request->input('unidad_didactica_id'));
        }

        if ($request->filled('situacion')) {
            $query->where('situacion', $request->input('situacion'));
        }

        if ($request->has('cerrado')) {
            $query->where('cerrado', $request->boolean('cerrado'));
        }

        $query->orderBy('matricula_id');

        return NotaFinalResource::collection($query->paginate($request->input('per_page', 50)));
    }

    /**
     * Calcular notas finales de una matrícula
     */
    public function calcular(Request $request): JsonResponse
    {
        $request->validate([
            'matricula_id' => 'required|exists:matriculas,id',
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
        ]);

        $calculadas = DB::transaction(function () use ($request) {
            $period = AcademicPeriod::lock($request->input('periodo_clase_id'));
            $enrollment = Matricula::with(['estudiante', 'detalles.horarioAcademico'])->findOrFail($request->input('matricula_id'));
            AcademicPeriod::forEnrollment($period, $enrollment);
            $count = 0;
            foreach ($enrollment->detalles->where('estado', 'Matriculado') as $detail) {
                if ($detail->horarioAcademico && $detail->horarioAcademico->periodo_clase_id != $period->id) {
                    continue;
                }
                $detail->setRelation('matricula', $enrollment);
                $final = NotaFinal::firstOrCreate([
                    'matricula_id' => $enrollment->id,
                    'unidad_didactica_id' => $detail->unidad_didactica_id,
                    'periodo_clase_id' => $period->id,
                ]);
                if ($final->cerrado) {
                    continue;
                }
                $grades = Nota::where('matricula_id', $enrollment->id)
                    ->whereHas('evaluacion', fn ($query) => $query
                        ->where('periodo_clase_id', $period->id)
                        ->where('unidad_didactica_id', $detail->unidad_didactica_id)
                        ->where('estado', '!=', 'Anulada')->where('activo', true));
                $pending = EvaluationRoster::isIncomplete($detail, $period->id)
                    || (clone $grades)->where('estado', 'Pendiente')->exists();
                $capacityGrades = $grades->join('evaluaciones', 'evaluaciones.id', '=', 'notas.evaluacion_id')
                    ->where('notas.estado', 'Registrada')
                    ->whereNotNull('notas.nota')->groupBy('evaluaciones.capacidad_id')
                    ->selectRaw('AVG(notas.nota) AS promedio')->pluck('promedio');
                $final->nota_capacidades = !$pending && $capacityGrades->isNotEmpty() ? round($capacityGrades->avg(), 2) : null;

                $attendance = Asistencia::where('matricula_id', $enrollment->id)
                    ->whereHas('horarioAcademico', fn ($query) => $query
                        ->where('periodo_clase_id', $period->id)->where('unidad_didactica_id', $detail->unidad_didactica_id));
                $total = (clone $attendance)->count();
                $present = $attendance->whereIn('estado', ['Presente', 'Tardanza', 'Justificado'])->count();
                $final->nota_asistencia = $total > 0 ? round(20 * $present / $total, 2) : 20;
                if ($final->nota_capacidades === null) {
                    $final->nota_final = null;
                    $final->creditos_obtenidos = 0;
                    $final->situacion = 'Pendiente';
                }
                $final->calcularNotaFinal();
                AcademicPeriod::record('nota_final.calcular', $final->id);
                $count++;
            }

            return $count;
        });

        return response()->json([
            'message' => "{$calculadas} notas finales calculadas exitosamente.",
        ]);
    }

    /**
     * Cerrar nota final
     */
    public function cerrar(Request $request, NotaFinal $notaFinal): JsonResponse
    {
        abort_unless(config('sipaa.cierre_habilitado'), 403, 'El cierre académico está pendiente de aprobación.');
        DB::transaction(function () use ($notaFinal) {
            $period = AcademicPeriod::lock($notaFinal->periodo_clase_id);
            $notaFinal->refresh();
            if (!$notaFinal->cerrado) {
                $this->closeGrade($notaFinal, $period);
            }
        });

        return response()->json([
            'message' => 'Nota final cerrada exitosamente.',
            'data' => new NotaFinalResource($notaFinal),
        ]);
    }

    /**
     * Cerrar notas finales masivamente
     */
    public function cerrarMasivo(Request $request): JsonResponse
    {
        $request->validate([
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
            'unidad_didactica_id' => 'required|exists:unidades_didacticas,id',
        ]);

        abort_unless(config('sipaa.cierre_habilitado'), 403, 'El cierre académico está pendiente de aprobación.');
        $cerradas = DB::transaction(function () use ($request) {
            $period = AcademicPeriod::lock($request->input('periodo_clase_id'));
            $grades = NotaFinal::where('periodo_clase_id', $period->id)
                ->where('unidad_didactica_id', $request->input('unidad_didactica_id'))
                ->where('cerrado', false)->whereNotNull('nota_final')->orderBy('id');
            $count = 0;
            foreach ($grades->lazyById() as $grade) {
                $this->closeGrade($grade, $period);
                $count++;
            }

            return $count;
        });

        return response()->json([
            'message' => "{$cerradas} notas finales cerradas exitosamente.",
        ]);
    }

    private function closeGrade(NotaFinal $grade, \App\Models\PeriodoClase $period): void
    {
        AcademicPeriod::forEnrollment($period, $grade->matricula);
        $detail = $grade->matricula->detalles()->where('unidad_didactica_id', $grade->unidad_didactica_id)
            ->where('estado', 'Matriculado')->where(fn ($query) => $query->whereNull('horario_academico_id')
                ->orWhereHas('horarioAcademico', fn ($schedule) => $schedule->where('periodo_clase_id', $period->id)))->first();
        abort_unless($detail, 422, 'La unidad ya no está matriculada en el periodo.');
        abort_if(EvaluationRoster::isIncomplete($detail->setRelation('matricula', $grade->matricula), $period->id),
            422, 'Hay calificaciones pendientes o faltantes para cerrar la nota final.');
        abort_if($grade->nota_final === null, 422, 'La nota final todavía no está calculada.');
        $grade->cerrar(auth()->id());
        DetalleMatricula::where('matricula_id', $grade->matricula_id)
            ->where('unidad_didactica_id', $grade->unidad_didactica_id)
            ->update(['estado' => $grade->situacion === 'Aprobado' ? 'Aprobado' : 'Desaprobado']);
        AcademicPeriod::record('nota_final.cerrar', $grade->id);
    }

    public function show(NotaFinal $notaFinal): NotaFinalResource
    {
        $notaFinal->load(['matricula.estudiante', 'unidadDidactica', 'periodoClase']);
        return new NotaFinalResource($notaFinal);
    }

    /**
     * Reporte de notas finales por unidad didáctica
     */
    public function reporte(Request $request): JsonResponse
    {
        $request->validate([
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
            'unidad_didactica_id' => 'required|exists:unidades_didacticas,id',
        ]);

        $notasFinales = NotaFinal::with(['matricula.estudiante'])
            ->where('periodo_clase_id', $request->input('periodo_clase_id'))
            ->where('unidad_didactica_id', $request->input('unidad_didactica_id'))
            ->orderBy('matricula_id')
            ->get();

        $stats = [
            'total' => $notasFinales->count(),
            'cerradas' => $notasFinales->where('cerrado', true)->count(),
            'pendientes' => $notasFinales->where('cerrado', false)->count(),
            'aprobados' => $notasFinales->where('situacion', 'Aprobado')->count(),
            'desaprobados' => $notasFinales->where('situacion', 'Desaprobado')->count(),
            'promedio_general' => round($notasFinales->whereNotNull('nota_final')->avg('nota_final'), 2),
            'nota_maxima' => $notasFinales->max('nota_final'),
            'nota_minima' => $notasFinales->whereNotNull('nota_final')->min('nota_final'),
        ];

        return response()->json([
            'data' => [
                'estadisticas' => $stats,
                'notas' => NotaFinalResource::collection($notasFinales),
            ],
        ]);
    }
}
