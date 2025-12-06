<?php

namespace App\Http\Controllers\Api\Reportes;

use App\Http\Controllers\Controller;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\DetalleMatricula;
use App\Models\NotaFinal;
use App\Models\PeriodoLectivo;
use App\Models\ProgramaEstudio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReporteMatriculaController extends Controller
{
    /**
     * Resumen general de matrícula
     */
    public function resumenGeneral(Request $request): JsonResponse
    {
        $periodoId = $request->input('periodo_lectivo_id');

        $query = Matricula::query();
        if ($periodoId) {
            $query->where('periodo_lectivo_id', $periodoId);
        }

        $matriculas = $query->get();

        return response()->json([
            'data' => [
                'total_matriculas' => $matriculas->count(),
                'por_estado' => [
                    'matriculados' => $matriculas->where('estado', 'Matriculado')->count(),
                    'pendientes' => $matriculas->where('estado', 'Pendiente')->count(),
                    'anulados' => $matriculas->where('estado', 'Anulado')->count(),
                    'reservados' => $matriculas->where('estado', 'Reservado')->count(),
                ],
                'por_tipo' => [
                    'regular' => $matriculas->where('tipo', 'Regular')->count(),
                    'extemporanea' => $matriculas->where('tipo', 'Extemporanea')->count(),
                    'reingreso' => $matriculas->where('tipo', 'Reingreso')->count(),
                    'traslado' => $matriculas->where('tipo', 'Traslado')->count(),
                ],
                'por_condicion' => [
                    'nuevos' => $matriculas->where('condicion', 'Nuevo')->count(),
                    'promovidos' => $matriculas->where('condicion', 'Promovido')->count(),
                    'repitentes' => $matriculas->where('condicion', 'Repitente')->count(),
                    'reingresantes' => $matriculas->where('condicion', 'Reingresante')->count(),
                ],
            ],
        ]);
    }

    /**
     * Reporte de matrícula por programa
     */
    public function porPrograma(Request $request): JsonResponse
    {
        $periodoId = $request->input('periodo_lectivo_id');

        $programas = ProgramaEstudio::where('activo', true)
            ->withCount([
                'estudiantes as matriculados_count' => function ($q) use ($periodoId) {
                    $q->whereHas('matriculas', function ($m) use ($periodoId) {
                        $m->where('estado', 'Matriculado');
                        if ($periodoId)
                            $m->where('periodo_lectivo_id', $periodoId);
                    });
                }
            ])
            ->get();

        $resultado = $programas->map(function ($programa) use ($periodoId) {
            $matriculas = Matricula::where('estado', 'Matriculado')
                ->whereHas('estudiante', fn($q) => $q->where('programa_estudio_id', $programa->id))
                ->when($periodoId, fn($q) => $q->where('periodo_lectivo_id', $periodoId))
                ->get();

            return [
                'programa_id' => $programa->id,
                'programa' => $programa->nombre,
                'codigo' => $programa->codigo,
                'total_matriculados' => $matriculas->count(),
                'por_ciclo' => $matriculas->groupBy('ciclo')->map->count(),
                'por_turno' => $matriculas->groupBy('turno_id')->map->count(),
            ];
        });

        return response()->json(['data' => $resultado]);
    }

    /**
     * Reporte de matrícula por ciclo
     */
    public function porCiclo(Request $request): JsonResponse
    {
        $periodoId = $request->input('periodo_lectivo_id');

        $matriculas = Matricula::where('estado', 'Matriculado')
            ->when($periodoId, fn($q) => $q->where('periodo_lectivo_id', $periodoId))
            ->get();

        $porCiclo = [];
        for ($i = 1; $i <= 6; $i++) {
            $cicloMatriculas = $matriculas->where('ciclo', $i);
            $porCiclo["ciclo_{$i}"] = [
                'total' => $cicloMatriculas->count(),
                'nuevos' => $cicloMatriculas->where('condicion', 'Nuevo')->count(),
                'promovidos' => $cicloMatriculas->where('condicion', 'Promovido')->count(),
                'repitentes' => $cicloMatriculas->where('condicion', 'Repitente')->count(),
            ];
        }

        return response()->json(['data' => $porCiclo]);
    }

    /**
     * Nómina de estudiantes matriculados
     */
    public function nominaEstudiantes(Request $request): JsonResponse
    {
        $request->validate([
            'periodo_lectivo_id' => 'required|exists:periodos_lectivos,id',
        ]);

        $query = Matricula::with(['estudiante.programaEstudio', 'turno'])
            ->where('periodo_lectivo_id', $request->input('periodo_lectivo_id'))
            ->where('estado', 'Matriculado');

        if ($request->filled('programa_estudio_id')) {
            $query->whereHas('estudiante', fn($q) => $q->where('programa_estudio_id', $request->input('programa_estudio_id')));
        }

        if ($request->filled('ciclo')) {
            $query->where('ciclo', $request->input('ciclo'));
        }

        if ($request->filled('seccion')) {
            $query->where('seccion', $request->input('seccion'));
        }

        $matriculas = $query->orderBy('ciclo')->orderBy('seccion')->get();

        $nomina = $matriculas->map(function ($m) {
            return [
                'codigo_matricula' => $m->codigo_matricula,
                'estudiante_codigo' => $m->estudiante->codigo,
                'estudiante_nombre' => $m->estudiante->nombre_completo,
                'documento' => $m->estudiante->numero_documento,
                'programa' => $m->estudiante->programaEstudio->nombre ?? '',
                'ciclo' => $m->ciclo,
                'seccion' => $m->seccion,
                'turno' => $m->turno->nombre ?? '',
                'condicion' => $m->condicion,
                'fecha_matricula' => $m->fecha_matricula?->format('d/m/Y'),
            ];
        });

        return response()->json([
            'data' => $nomina,
            'meta' => [
                'total' => $nomina->count(),
            ],
        ]);
    }

    /**
     * Reporte de unidades didácticas más matriculadas
     */
    public function unidadesPopulares(Request $request): JsonResponse
    {
        $periodoId = $request->input('periodo_lectivo_id');

        $detalles = DetalleMatricula::where('estado', 'Matriculado')
            ->when($periodoId, function ($q) use ($periodoId) {
                $q->whereHas('matricula', fn($m) => $m->where('periodo_lectivo_id', $periodoId));
            })
            ->selectRaw('unidad_didactica_id, count(*) as total')
            ->groupBy('unidad_didactica_id')
            ->orderByDesc('total')
            ->limit(20)
            ->with('unidadDidactica')
            ->get();

        $resultado = $detalles->map(function ($d) {
            return [
                'unidad_didactica_id' => $d->unidad_didactica_id,
                'nombre' => $d->unidadDidactica->nombre ?? '',
                'codigo' => $d->unidadDidactica->codigo ?? '',
                'creditos' => $d->unidadDidactica->creditos ?? 0,
                'total_matriculados' => $d->total,
            ];
        });

        return response()->json(['data' => $resultado]);
    }

    /**
     * Estadísticas de estudiantes
     */
    public function estadisticasEstudiantes(Request $request): JsonResponse
    {
        $estudiantes = Estudiante::where('activo', true)->get();

        $porCiclo = $estudiantes->groupBy('ciclo_actual')
            ->map(fn($group) => $group->count())
            ->toArray();

        return response()->json([
            'data' => [
                'total' => $estudiantes->count(),
                'por_estado' => [
                    'activos' => $estudiantes->where('estado', 'Activo')->count(),
                    'egresados' => $estudiantes->where('estado', 'Egresado')->count(),
                    'retirados' => $estudiantes->where('estado', 'Retirado')->count(),
                    'licencia' => $estudiantes->where('estado', 'Licencia')->count(),
                    'trasladados' => $estudiantes->where('estado', 'Trasladado')->count(),
                ],
                'por_sexo' => [
                    'masculino' => $estudiantes->where('sexo', 'M')->count(),
                    'femenino' => $estudiantes->where('sexo', 'F')->count(),
                ],
                'por_ciclo' => $porCiclo,
            ],
        ]);
    }
}
