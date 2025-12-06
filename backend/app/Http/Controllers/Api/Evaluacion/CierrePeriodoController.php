<?php

namespace App\Http\Controllers\Api\Evaluacion;

use App\Http\Controllers\Controller;
use App\Http\Resources\Evaluacion\CierrePeriodoResource;
use App\Models\ActaEvaluacion;
use App\Models\CierrePeriodo;
use App\Models\NotaFinal;
use App\Models\UnidadDidactica;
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
        $query->orderBy($request->input('sort_by', 'fecha_cierre'), $request->input('sort_dir', 'desc'));

        return CierrePeriodoResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Iniciar cierre de periodo
     */
    public function iniciar(Request $request): JsonResponse
    {
        $request->validate([
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'ciclo' => 'required|integer|min:1|max:10',
            'seccion' => 'string|max:10',
        ]);

        // Verificar si ya existe
        $existe = CierrePeriodo::where('periodo_clase_id', $request->input('periodo_clase_id'))
            ->where('programa_estudio_id', $request->input('programa_estudio_id'))
            ->where('ciclo', $request->input('ciclo'))
            ->where('seccion', $request->input('seccion', 'A'))
            ->exists();

        if ($existe) {
            return response()->json([
                'message' => 'Ya existe un cierre de periodo para esta combinación.',
            ], 422);
        }

        $cierre = CierrePeriodo::create([
            'periodo_clase_id' => $request->input('periodo_clase_id'),
            'programa_estudio_id' => $request->input('programa_estudio_id'),
            'ciclo' => $request->input('ciclo'),
            'seccion' => $request->input('seccion', 'A'),
            'fecha_cierre' => now(),
            'estado' => 'EnProceso',
        ]);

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
        if ($cierrePeriodo->estado === 'Cerrado') {
            return response()->json([
                'message' => 'Este cierre de periodo ya está finalizado.',
            ], 422);
        }

        // Verificar que todas las notas estén cerradas
        $notasPendientes = NotaFinal::where('periodo_clase_id', $cierrePeriodo->periodo_clase_id)
            ->where('cerrado', false)
            ->whereHas('matricula', function ($q) use ($cierrePeriodo) {
                $q->where('ciclo', $cierrePeriodo->ciclo)
                    ->where('seccion', $cierrePeriodo->seccion)
                    ->whereHas('estudiante', fn($e) => $e->where('programa_estudio_id', $cierrePeriodo->programa_estudio_id));
            })
            ->count();

        if ($notasPendientes > 0) {
            return response()->json([
                'message' => "Hay {$notasPendientes} notas finales pendientes de cerrar.",
            ], 422);
        }

        DB::transaction(function () use ($cierrePeriodo) {
            // Calcular estadísticas
            $cierrePeriodo->calcularEstadisticas();

            // Generar actas de evaluación
            $this->generarActas($cierrePeriodo);

            $cierrePeriodo->update([
                'estado' => 'Cerrado',
                'cerrado_por' => auth()->id(),
            ]);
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
        if ($cierrePeriodo->estado === 'Anulado') {
            return response()->json([
                'message' => 'Este cierre ya está anulado.',
            ], 422);
        }

        $cierrePeriodo->update(['estado' => 'Anulado']);
        $cierrePeriodo->actas()->update(['estado' => 'Anulada']);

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
    private function generarActas(CierrePeriodo $cierrePeriodo): void
    {
        // Obtener unidades didácticas del ciclo
        $unidades = UnidadDidactica::whereHas('planEstudio', function ($q) use ($cierrePeriodo) {
            $q->where('programa_estudio_id', $cierrePeriodo->programa_estudio_id)->where('activo', true);
        })
            ->where('ciclo', $cierrePeriodo->ciclo)
            ->where('activo', true)
            ->get();

        foreach ($unidades as $unidad) {
            // Obtener docente asignado (del horario)
            $horario = $unidad->horariosAcademicos()
                ->where('ciclo', $cierrePeriodo->ciclo)
                ->where('seccion', $cierrePeriodo->seccion)
                ->first();

            if (!$horario)
                continue;

            $acta = ActaEvaluacion::create([
                'cierre_periodo_id' => $cierrePeriodo->id,
                'unidad_didactica_id' => $unidad->id,
                'docente_id' => $horario->docente_id,
                'numero_acta' => ActaEvaluacion::generarNumeroActa($cierrePeriodo->id, $unidad->id),
                'fecha_generacion' => now(),
                'estado' => 'Generada',
            ]);

            $acta->generarContenido();
        }
    }
}
