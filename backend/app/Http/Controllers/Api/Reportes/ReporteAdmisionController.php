<?php

namespace App\Http\Controllers\Api\Reportes;

use App\Http\Controllers\Controller;
use App\Models\Postulante;
use App\Models\ProcesoAdmision;
use App\Models\MetaAdmision;
use App\Models\ModalidadAdmision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReporteAdmisionController extends Controller
{
    /**
     * Resumen general de admisión
     */
    public function resumenGeneral(Request $request): JsonResponse
    {
        $procesoId = $request->input('proceso_admision_id');

        $query = Postulante::query();
        if ($procesoId) {
            $query->where('proceso_admision_id', $procesoId);
        }

        $postulantes = $query->get();

        return response()->json([
            'data' => [
                'total_postulantes' => $postulantes->count(),
                'por_estado' => [
                    'inscritos' => $postulantes->where('estado', 'Inscrito')->count(),
                    'evaluados' => $postulantes->where('estado', 'Evaluado')->count(),
                    'aprobados' => $postulantes->where('estado', 'Aprobado')->count(),
                    'desaprobados' => $postulantes->where('estado', 'Desaprobado')->count(),
                    'ingresantes' => $postulantes->where('estado', 'Ingresante')->count(),
                    'anulados' => $postulantes->where('estado', 'Anulado')->count(),
                ],
                'por_canal' => [
                    'web' => $postulantes->where('canal_inscripcion', 'Web')->count(),
                    'presencial' => $postulantes->where('canal_inscripcion', 'Presencial')->count(),
                ],
                'por_sexo' => [
                    'masculino' => $postulantes->where('sexo', 'M')->count(),
                    'femenino' => $postulantes->where('sexo', 'F')->count(),
                ],
            ],
        ]);
    }

    /**
     * Reporte de admisión por modalidad
     */
    public function porModalidad(Request $request): JsonResponse
    {
        $procesoId = $request->input('proceso_admision_id');

        $modalidades = ModalidadAdmision::where('activo', true)->get();

        $resultado = $modalidades->map(function ($modalidad) use ($procesoId) {
            $postulantes = Postulante::where('modalidad_admision_id', $modalidad->id)
                ->when($procesoId, fn($q) => $q->where('proceso_admision_id', $procesoId))
                ->get();

            return [
                'modalidad_id' => $modalidad->id,
                'modalidad' => $modalidad->nombre,
                'codigo' => $modalidad->codigo,
                'total_postulantes' => $postulantes->count(),
                'ingresantes' => $postulantes->where('estado', 'Ingresante')->count(),
                'tasa_ingreso' => $postulantes->count() > 0
                    ? round(($postulantes->where('estado', 'Ingresante')->count() / $postulantes->count()) * 100, 2)
                    : 0,
            ];
        });

        return response()->json(['data' => $resultado]);
    }

    /**
     * Reporte de admisión por programa
     */
    public function porPrograma(Request $request): JsonResponse
    {
        $procesoId = $request->input('proceso_admision_id');

        $metas = MetaAdmision::with(['programaEstudio', 'modalidadAdmision'])
            ->when($procesoId, fn($q) => $q->where('proceso_admision_id', $procesoId))
            ->get();

        $resultado = $metas->groupBy('programa_estudio_id')->map(function ($grupo) {
            $programa = $grupo->first()->programaEstudio;
            return [
                'programa_id' => $programa->id,
                'programa' => $programa->nombre,
                'codigo' => $programa->codigo,
                'vacantes_totales' => $grupo->sum('vacantes'),
                'vacantes_ocupadas' => $grupo->sum('vacantes_ocupadas'),
                'vacantes_disponibles' => $grupo->sum('vacantes') - $grupo->sum('vacantes_ocupadas'),
                'porcentaje_ocupacion' => $grupo->sum('vacantes') > 0
                    ? round(($grupo->sum('vacantes_ocupadas') / $grupo->sum('vacantes')) * 100, 2)
                    : 0,
            ];
        })->values();

        return response()->json(['data' => $resultado]);
    }

    /**
     * Cuadro de mérito (ranking de ingresantes)
     */
    public function cuadroMerito(Request $request): JsonResponse
    {
        $request->validate([
            'proceso_admision_id' => 'required|exists:procesos_admision,id',
        ]);

        $query = Postulante::with(['programaEstudio', 'modalidadAdmision'])
            ->where('proceso_admision_id', $request->input('proceso_admision_id'))
            ->where('estado', 'Ingresante')
            ->whereNotNull('puntaje_final');

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('modalidad_admision_id')) {
            $query->where('modalidad_admision_id', $request->input('modalidad_admision_id'));
        }

        $ingresantes = $query->orderByDesc('puntaje_final')->get();

        $merito = $ingresantes->map(function ($p, $index) {
            return [
                'puesto' => $index + 1,
                'codigo_postulante' => $p->codigo_postulante,
                'nombre_completo' => "{$p->apellido_paterno} {$p->apellido_materno}, {$p->nombres}",
                'documento' => $p->numero_documento,
                'programa' => $p->programaEstudio->nombre ?? '',
                'modalidad' => $p->modalidadAdmision->nombre ?? '',
                'puntaje_final' => $p->puntaje_final,
            ];
        });

        return response()->json([
            'data' => $merito,
            'meta' => [
                'total_ingresantes' => $merito->count(),
            ],
        ]);
    }

    /**
     * Estadísticas comparativas por proceso
     */
    public function comparativoProcesos(Request $request): JsonResponse
    {
        $procesos = ProcesoAdmision::orderByDesc('created_at')->limit(5)->get();

        $resultado = $procesos->map(function ($proceso) {
            $postulantes = Postulante::where('proceso_admision_id', $proceso->id)->get();

            return [
                'proceso_id' => $proceso->id,
                'proceso' => $proceso->nombre,
                'codigo' => $proceso->codigo,
                'total_postulantes' => $postulantes->count(),
                'total_ingresantes' => $postulantes->where('estado', 'Ingresante')->count(),
                'tasa_ingreso' => $postulantes->count() > 0
                    ? round(($postulantes->where('estado', 'Ingresante')->count() / $postulantes->count()) * 100, 2)
                    : 0,
            ];
        });

        return response()->json(['data' => $resultado]);
    }
}
