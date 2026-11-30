<?php

namespace App\Http\Controllers\Api\Reportes;

use App\Http\Controllers\Controller;
use App\Models\ActaEvaluacion;
use App\Models\Asistencia;
use App\Models\CierrePeriodo;
use App\Models\Evaluacion;
use App\Models\Nota;
use App\Models\NotaFinal;
use App\Models\UnidadDidactica;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReporteEvaluacionController extends Controller
{
    /**
     * Resumen general de evaluación académica
     */
    public function resumenGeneral(Request $request): JsonResponse
    {
        $periodoClaseId = $request->input('periodo_clase_id');

        $query = NotaFinal::query()
            ->when($periodoClaseId, fn ($q) => $q->where('periodo_clase_id', $periodoClaseId))
            ->where('cerrado', true);
        $states = (clone $query)->groupBy('situacion')->selectRaw('situacion, COUNT(*) AS total')->pluck('total', 'situacion');
        $metrics = $query->selectRaw('AVG(nota_final) AS promedio, COALESCE(SUM(creditos_obtenidos), 0) AS creditos')->first();
        $total = $states->sum();
        $passed = $states['Aprobado'] ?? 0;

        return response()->json(['data' => [
            'total_notas_finales' => $total,
            'por_situacion' => [
                'aprobados' => $passed,
                'desaprobados' => $states['Desaprobado'] ?? 0,
                'recuperacion' => $states['Recuperacion'] ?? 0,
                'retirados' => $states['Retirado'] ?? 0,
            ],
            'promedio_general' => $metrics->promedio === null ? null : round((float) $metrics->promedio, 2),
            'tasa_aprobacion' => $total > 0 ? round($passed * 100 / $total, 2) : 0,
            'creditos_totales' => (int) $metrics->creditos,
        ]]);
    }

    /**
     * Reporte de rendimiento por unidad didáctica
     */
    public function porUnidadDidactica(Request $request): JsonResponse
    {
        $periodoClaseId = $request->input('periodo_clase_id');

        $unidades = UnidadDidactica::where('activo', true)->get();

        $resultado = $unidades->map(function ($unidad) use ($periodoClaseId) {
            $notasFinales = NotaFinal::where('unidad_didactica_id', $unidad->id)
                ->when($periodoClaseId, fn($q) => $q->where('periodo_clase_id', $periodoClaseId))
                ->where('cerrado', true)
                ->get();

            if ($notasFinales->count() == 0)
                return null;

            return [
                'unidad_didactica_id' => $unidad->id,
                'nombre' => $unidad->nombre,
                'codigo' => $unidad->codigo,
                'ciclo' => $unidad->ciclo,
                'creditos' => $unidad->creditos,
                'total_estudiantes' => $notasFinales->count(),
                'aprobados' => $notasFinales->where('situacion', 'Aprobado')->count(),
                'desaprobados' => $notasFinales->where('situacion', 'Desaprobado')->count(),
                'promedio' => round($notasFinales->whereNotNull('nota_final')->avg('nota_final'), 2),
                'nota_maxima' => $notasFinales->max('nota_final'),
                'nota_minima' => $notasFinales->whereNotNull('nota_final')->min('nota_final'),
                'tasa_aprobacion' => round(($notasFinales->where('situacion', 'Aprobado')->count() / $notasFinales->count()) * 100, 2),
            ];
        })->filter()->values();

        return response()->json(['data' => $resultado]);
    }

    /**
     * Reporte de asistencia general
     */
    public function asistenciaGeneral(Request $request): JsonResponse
    {
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');

        $query = Asistencia::query();

        if ($fechaInicio) {
            $query->whereDate('fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('fecha', '<=', $fechaFin);
        }

        $asistencias = $query->get();

        return response()->json([
            'data' => [
                'total_registros' => $asistencias->count(),
                'por_estado' => [
                    'presentes' => $asistencias->where('estado', 'Presente')->count(),
                    'ausentes' => $asistencias->where('estado', 'Ausente')->count(),
                    'tardanzas' => $asistencias->where('estado', 'Tardanza')->count(),
                    'justificados' => $asistencias->where('estado', 'Justificado')->count(),
                ],
                'porcentaje_asistencia' => $asistencias->count() > 0
                    ? round(($asistencias->where('estado', 'Presente')->count() / $asistencias->count()) * 100, 2)
                    : 0,
            ],
        ]);
    }

    /**
     * Reporte de evaluaciones por docente
     */
    public function evaluacionesPorDocente(Request $request): JsonResponse
    {
        $periodoClaseId = $request->input('periodo_clase_id');

        $evaluaciones = Evaluacion::with(['docente.user'])
            ->when($periodoClaseId, fn($q) => $q->where('periodo_clase_id', $periodoClaseId))
            ->where('activo', true)
            ->get();

        $resultado = $evaluaciones->groupBy('docente_id')->map(function ($grupo) {
            $docente = $grupo->first()->docente;
            $notasRegistradas = Nota::whereIn('evaluacion_id', $grupo->pluck('id'))
                ->where('estado', 'Registrada')
                ->count();
            $notasTotales = Nota::whereIn('evaluacion_id', $grupo->pluck('id'))->count();

            return [
                'docente_id' => $docente->id,
                'docente' => $docente->user->name ?? 'Sin nombre',
                'total_evaluaciones' => $grupo->count(),
                'evaluaciones_cerradas' => $grupo->where('estado', 'Cerrada')->count(),
                'evaluaciones_pendientes' => $grupo->where('estado', 'Programada')->count(),
                'notas_registradas' => $notasRegistradas,
                'notas_pendientes' => $notasTotales - $notasRegistradas,
                'porcentaje_avance' => $notasTotales > 0
                    ? round(($notasRegistradas / $notasTotales) * 100, 2)
                    : 0,
            ];
        })->values();

        return response()->json(['data' => $resultado]);
    }

    /**
     * Reporte de cierres de periodo
     */
    public function cierresPeriodo(Request $request): JsonResponse
    {
        $periodoClaseId = $request->input('periodo_clase_id');

        $cierres = CierrePeriodo::with(['periodoClase', 'programaEstudio'])
            ->when($periodoClaseId, fn($q) => $q->where('periodo_clase_id', $periodoClaseId))
            ->get();

        $resultado = $cierres->map(function ($cierre) {
            return [
                'cierre_id' => $cierre->id,
                'periodo' => $cierre->periodoClase->nombre ?? '',
                'programa' => $cierre->programaEstudio->nombre ?? '',
                'ciclo' => $cierre->ciclo,
                'seccion' => $cierre->seccion,
                'fecha_cierre' => $cierre->fecha_cierre?->format('d/m/Y'),
                'total_estudiantes' => $cierre->total_estudiantes,
                'aprobados' => $cierre->aprobados,
                'desaprobados' => $cierre->desaprobados,
                'promedio_general' => $cierre->promedio_general,
                'porcentaje_aprobacion' => $cierre->porcentaje_aprobacion,
                'estado' => $cierre->estado,
                'actas_generadas' => $cierre->actas()->count(),
            ];
        });

        return response()->json(['data' => $resultado]);
    }

    /**
     * Generar reporte consolidado en formato para PDF
     */
    public function consolidado(Request $request): JsonResponse
    {
        $request->validate([
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'ciclo' => 'required|integer|min:1|max:10',
        ]);

        $notes = NotaFinal::where('periodo_clase_id', $request->input('periodo_clase_id'))
            ->where('cerrado', true)
            ->whereHas('matricula', fn ($query) => $query->where('ciclo', $request->input('ciclo'))
                ->whereHas('estudiante', fn ($student) => $student->where('programa_estudio_id', $request->input('programa_estudio_id'))));
        $average = (clone $notes)->avg('nota_final');
        $students = (clone $notes)->select('matricula_id')->groupBy('matricula_id')
            ->orderBy('matricula_id')->paginate($request->integer('per_page', 50));
        $notasFinales = $notes->with(['matricula.estudiante', 'unidadDidactica'])
            ->whereIn('matricula_id', $students->pluck('matricula_id'))->get();

        // Agrupar por estudiante
        $consolidado = $notasFinales->groupBy('matricula_id')->map(function ($notas) {
            $estudiante = $notas->first()->matricula->estudiante;
            return [
                'estudiante_codigo' => $estudiante->codigo,
                'estudiante_nombre' => $estudiante->nombre_completo,
                'notas' => $notas->map(fn($n) => [
                    'unidad' => $n->unidadDidactica->nombre,
                    'codigo' => $n->unidadDidactica->codigo,
                    'nota_final' => $n->nota_final,
                    'situacion' => $n->situacion,
                    'creditos' => $n->creditos_obtenidos,
                ])->toArray(),
                'promedio_general' => round($notas->whereNotNull('nota_final')->avg('nota_final'), 2),
                'creditos_totales' => $notas->sum('creditos_obtenidos'),
                'unidades_aprobadas' => $notas->where('situacion', 'Aprobado')->count(),
                'unidades_desaprobadas' => $notas->where('situacion', 'Desaprobado')->count(),
            ];
        })->values();

        return response()->json([
            'data' => $consolidado,
            'meta' => [
                'total_estudiantes' => $students->total(),
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'promedio_general' => $average === null ? null : round((float) $average, 2),
            ],
        ]);
    }
}
