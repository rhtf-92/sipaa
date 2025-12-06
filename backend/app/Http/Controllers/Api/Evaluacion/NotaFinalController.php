<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Resources\Evaluacion\NotaFinalResource;
use App\Models\Asistencia;
use App\Models\DetalleMatricula;
use App\Models\Matricula;
use App\Models\NotaFinal;
use App\Models\PromedioCapacidad;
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

        $matricula = Matricula::with('detalles.unidadDidactica')->findOrFail($request->input('matricula_id'));
        $periodoClaseId = $request->input('periodo_clase_id');

        $calculadas = 0;
        DB::transaction(function () use ($matricula, $periodoClaseId, &$calculadas) {
            foreach ($matricula->detalles as $detalle) {
                if ($detalle->estado !== 'Matriculado')
                    continue;

                $notaFinal = NotaFinal::firstOrCreate([
                    'matricula_id' => $matricula->id,
                    'unidad_didactica_id' => $detalle->unidad_didactica_id,
                    'periodo_clase_id' => $periodoClaseId,
                ]);

                // Calcular nota de capacidades
                $promediosCapacidad = PromedioCapacidad::where('matricula_id', $matricula->id)
                    ->where('unidad_didactica_id', $detalle->unidad_didactica_id)
                    ->whereNotNull('promedio')
                    ->get();

                if ($promediosCapacidad->count() > 0) {
                    $notaFinal->nota_capacidades = round($promediosCapacidad->avg('promedio'), 2);
                }

                // Calcular nota de asistencia (porcentaje * 20 / 100)
                $totalAsistencias = Asistencia::where('matricula_id', $matricula->id)
                    ->whereHas('horarioAcademico', fn($q) => $q->where('unidad_didactica_id', $detalle->unidad_didactica_id))
                    ->count();

                $presentes = Asistencia::where('matricula_id', $matricula->id)
                    ->whereHas('horarioAcademico', fn($q) => $q->where('unidad_didactica_id', $detalle->unidad_didactica_id))
                    ->whereIn('estado', ['Presente', 'Tardanza', 'Justificado'])
                    ->count();

                if ($totalAsistencias > 0) {
                    $porcentajeAsistencia = ($presentes / $totalAsistencias) * 100;
                    $notaFinal->nota_asistencia = round(($porcentajeAsistencia * 20) / 100, 2);
                } else {
                    $notaFinal->nota_asistencia = 20.00; // 100% por defecto
                }

                $notaFinal->calcularNotaFinal();
                $calculadas++;
            }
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
        if ($notaFinal->cerrado) {
            return response()->json([
                'message' => 'Esta nota final ya está cerrada.',
            ], 422);
        }

        $notaFinal->cerrar(auth()->id());

        // Actualizar estado del detalle de matrícula
        DetalleMatricula::where('matricula_id', $notaFinal->matricula_id)
            ->where('unidad_didactica_id', $notaFinal->unidad_didactica_id)
            ->update(['estado' => $notaFinal->situacion === 'Aprobado' ? 'Aprobado' : 'Desaprobado']);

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

        $notasFinales = NotaFinal::where('periodo_clase_id', $request->input('periodo_clase_id'))
            ->where('unidad_didactica_id', $request->input('unidad_didactica_id'))
            ->where('cerrado', false)
            ->whereNotNull('nota_final')
            ->get();

        $cerradas = 0;
        DB::transaction(function () use ($notasFinales, &$cerradas) {
            foreach ($notasFinales as $notaFinal) {
                $notaFinal->cerrar(auth()->id());

                DetalleMatricula::where('matricula_id', $notaFinal->matricula_id)
                    ->where('unidad_didactica_id', $notaFinal->unidad_didactica_id)
                    ->update(['estado' => $notaFinal->situacion === 'Aprobado' ? 'Aprobado' : 'Desaprobado']);

                $cerradas++;
            }
        });

        return response()->json([
            'message' => "{$cerradas} notas finales cerradas exitosamente.",
        ]);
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
