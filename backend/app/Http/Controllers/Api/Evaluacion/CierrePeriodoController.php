<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Resources\Evaluacion\CierrePeriodoResource;
use App\Models\ActaEvaluacion;
use App\Models\CierrePeriodo;
use App\Models\NotaFinal;
use App\Models\HorarioAcademico;
use App\Support\AcademicPeriod;
use App\Support\EvaluationRoster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CierrePeriodoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = CierrePeriodo::with(['periodoClase', 'programaEstudio']);

        if ($request->filled('periodo_clase_id')) {
            $query->where('periodo_clase_id', $request->input('periodo_clase_id'));
        }

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('ciclo')) {
            $query->where('ciclo', $request->input('ciclo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $query->withCount('actas');
        $this->sortQuery($query, $request, 'fecha_cierre', 'desc');

        return CierrePeriodoResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Iniciar cierre de periodo
     */
    public function iniciar(Request $request): JsonResponse
    {
        abort_unless(config('sipaa.cierre_habilitado'), 403, 'El cierre académico está pendiente de aprobación.');

        $request->validate([
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'ciclo' => 'required|integer|min:1|max:10',
            'seccion' => 'string|max:10',
        ]);

        $data = $request->only('periodo_clase_id', 'programa_estudio_id', 'ciclo');
        $data['seccion'] = $request->input('seccion', 'A');
        $cierre = DB::transaction(function () use ($data) {
            AcademicPeriod::lock($data['periodo_clase_id']);
            abort_if(CierrePeriodo::where($data)->exists(), 409, 'Ya existe un cierre para este grupo.');
            $cierre = CierrePeriodo::create($data + [
                'fecha_cierre' => now('America/Lima')->toDateString(),
                'estado' => 'EnProceso',
            ]);
            AcademicPeriod::record('cierre.iniciar', $cierre->id);

            return $cierre;
        });

        return response()->json([
            'message' => 'Cierre de periodo iniciado exitosamente.',
            'data' => new CierrePeriodoResource($cierre->load(['periodoClase', 'programaEstudio'])),
        ], 201);
    }

    /**
     * Procesar cierre (calcular estadísticas y generar actas)
     */
    public function procesar(CierrePeriodo $cierrePeriodo): JsonResponse
    {
        abort_unless(config('sipaa.cierre_habilitado'), 403, 'El cierre académico está pendiente de aprobación.');
        $cierrePeriodo = DB::transaction(function () use ($cierrePeriodo) {
            $period = AcademicPeriod::lock($cierrePeriodo->periodo_clase_id);
            $cierre = CierrePeriodo::query()->lockForUpdate()->findOrFail($cierrePeriodo->id);
            if ($cierre->estado === 'Cerrado') {
                return $cierre;
            }
            abort_unless($cierre->estado === 'EnProceso', 409, 'El cierre no está en proceso.');

            $expected = AcademicPeriod::details($period, $cierre->programa_estudio_id, $cierre->ciclo, $cierre->seccion);
            abort_unless($expected->exists(), 422, 'No hay matrículas con unidades habilitadas para este cierre.');
            $missing = (clone $expected)->whereNotExists(
                NotaFinal::query()->selectRaw('1')
                    ->whereColumn('notas_finales.matricula_id', 'detalle_matriculas.matricula_id')
                    ->whereColumn('notas_finales.unidad_didactica_id', 'detalle_matriculas.unidad_didactica_id')
                    ->where('periodo_clase_id', $period->id)->where('cerrado', true)->whereNotNull('nota_final')
                    ->toBase()
            )->count();
            abort_if($missing > 0, 422, "Faltan {$missing} notas finales cerradas.");
            foreach ((clone $expected)->with('matricula.estudiante')->lazyById() as $detail) {
                abort_if(EvaluationRoster::isIncomplete($detail, $period->id), 422,
                    'Hay calificaciones pendientes o faltantes. Concilie las evaluaciones antes de emitir las actas.');
            }

            $cierre->calcularEstadisticas();
            $this->generarActas($cierre, $expected->distinct()->pluck('unidad_didactica_id'));
            $cierre->update(['estado' => 'Cerrado', 'cerrado_por' => auth()->id()]);
            AcademicPeriod::record('cierre.procesar', $cierre->id);

            return $cierre;
        });

        return response()->json([
            'message' => 'Cierre de periodo procesado exitosamente.',
            'data' => new CierrePeriodoResource($cierrePeriodo->load(['periodoClase', 'programaEstudio'])),
        ]);
    }

    public function show(CierrePeriodo $cierrePeriodo): CierrePeriodoResource
    {
        $cierrePeriodo->load(['periodoClase', 'programaEstudio', 'actas.unidadDidactica']);
        $cierrePeriodo->loadCount('actas');
        return new CierrePeriodoResource($cierrePeriodo);
    }

    /**
     * Anular cierre de periodo
     */
    public function anular(CierrePeriodo $cierrePeriodo): JsonResponse
    {
        abort_unless(config('sipaa.cierre_habilitado'), 403, 'El cierre académico está pendiente de aprobación.');

        DB::transaction(function () use ($cierrePeriodo) {
            AcademicPeriod::lock($cierrePeriodo->periodo_clase_id);
            $cierre = CierrePeriodo::query()->lockForUpdate()->findOrFail($cierrePeriodo->id);
            if ($cierre->estado !== 'Anulado') {
                $cierre->update(['estado' => 'Anulado']);
                $cierre->actas()->update(['estado' => 'Anulada']);
                AcademicPeriod::record('cierre.anular', $cierre->id);
            }
        });

        return response()->json([
            'message' => 'Cierre de periodo anulado exitosamente.',
        ]);
    }

    /**
     * Estadísticas de un cierre
     */
    public function estadisticas(CierrePeriodo $cierrePeriodo): JsonResponse
    {
        return response()->json([
            'data' => [
                'total_estudiantes' => $cierrePeriodo->total_estudiantes,
                'aprobados' => $cierrePeriodo->aprobados,
                'desaprobados' => $cierrePeriodo->desaprobados,
                'retirados' => $cierrePeriodo->retirados,
                'promedio_general' => $cierrePeriodo->promedio_general,
                'porcentaje_aprobacion' => $cierrePeriodo->porcentaje_aprobacion,
                'actas_generadas' => $cierrePeriodo->actas()->count(),
            ],
        ]);
    }

    /**
     * Generar actas de evaluación
     */
    private function generarActas(CierrePeriodo $cierre, iterable $units): void
    {
        foreach ($units as $unit) {
            $teachers = HorarioAcademico::where([
                'periodo_clase_id' => $cierre->periodo_clase_id,
                'programa_estudio_id' => $cierre->programa_estudio_id,
                'unidad_didactica_id' => $unit,
                'ciclo' => $cierre->ciclo,
                'seccion' => $cierre->seccion,
                'activo' => true,
            ])->distinct()->pluck('docente_id');
            abort_unless($teachers->count() === 1, 422, "La unidad {$unit} necesita un docente inequívoco para emitir el acta.");

            $acta = $cierre->actas()->create([
                'unidad_didactica_id' => $unit,
                'docente_id' => $teachers->first(),
                'numero_acta' => ActaEvaluacion::generarNumeroActa($cierre->id),
                'fecha_generacion' => now('America/Lima')->toDateString(),
                'estado' => 'Generada',
            ]);
            $acta->generarContenido();
        }
    }
}
