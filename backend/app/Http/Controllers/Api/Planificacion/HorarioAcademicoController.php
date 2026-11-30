<?php

namespace App\Http\Controllers\Api\Planificacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planificacion\HorarioAcademicoRequest;
use App\Http\Resources\Planificacion\HorarioAcademicoResource;
use App\Models\HorarioAcademico;
use App\Models\Ambiente;
use App\Models\Docente;
use App\Models\ProgramaEstudio;
use App\Models\UnidadDidactica;
use App\Support\AcademicPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HorarioAcademicoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = HorarioAcademico::with([
            'periodoClase',
            'unidadDidactica',
            'docente.user',
            'ambiente',
            'turno',
            'programaEstudio'
        ]);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('periodo_clase_id')) {
            $query->where('periodo_clase_id', $request->input('periodo_clase_id'));
        }

        if ($request->filled('docente_id')) {
            $query->where('docente_id', $request->input('docente_id'));
        }

        if ($request->filled('ambiente_id')) {
            $query->where('ambiente_id', $request->input('ambiente_id'));
        }

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('ciclo')) {
            $query->where('ciclo', $request->input('ciclo'));
        }

        if ($request->filled('dia_semana')) {
            $query->where('dia_semana', $request->input('dia_semana'));
        }

        if ($request->filled('seccion')) {
            $query->where('seccion', $request->input('seccion'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->input('search').'%';
            $query->where(fn ($match) => $match->where('dia_semana', 'ilike', $search)
                ->orWhere('seccion', 'ilike', $search)
                ->orWhereHas('unidadDidactica', fn ($unit) => $unit->where('nombre', 'ilike', $search))
                ->orWhereHas('ambiente', fn ($room) => $room->where('nombre', 'ilike', $search)));
        }

        $query->orderBy('dia_semana')
            ->orderBy('hora_inicio')->orderBy('id');

        return HorarioAcademicoResource::collection($query->paginate($request->input('per_page', 50)));
    }

    /**
     * Obtener días de la semana disponibles
     */
    public function diasSemana(): JsonResponse
    {
        return response()->json([
            'data' => ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'],
        ]);
    }

    public function store(HorarioAcademicoRequest $request): JsonResponse
    {
        $horario = $this->saveSchedule($request->validated());

        return response()->json([
            'message' => 'Horario académico creado exitosamente.',
            'data' => new HorarioAcademicoResource($horario->load([
                'periodoClase',
                'unidadDidactica',
                'docente.user',
                'ambiente',
                'turno',
                'programaEstudio'
            ])),
        ], 201);
    }

    public function show(HorarioAcademico $horarioAcademico): HorarioAcademicoResource
    {
        $horarioAcademico->load([
            'periodoClase',
            'unidadDidactica',
            'docente.user',
            'ambiente',
            'turno',
            'programaEstudio'
        ]);
        return new HorarioAcademicoResource($horarioAcademico);
    }

    public function update(HorarioAcademicoRequest $request, HorarioAcademico $horarioAcademico): JsonResponse
    {
        $horarioAcademico = $this->saveSchedule($request->validated(), $horarioAcademico);

        return response()->json([
            'message' => 'Horario académico actualizado exitosamente.',
            'data' => new HorarioAcademicoResource($horarioAcademico->load([
                'periodoClase',
                'unidadDidactica',
                'docente.user',
                'ambiente',
                'turno',
                'programaEstudio'
            ])),
        ]);
    }

    public function destroy(HorarioAcademico $horarioAcademico): JsonResponse
    {
        DB::transaction(function () use ($horarioAcademico) {
            $period = AcademicPeriod::lock($horarioAcademico->periodo_clase_id);
            $horarioAcademico->refresh();
            AcademicPeriod::requireOpen($period->id, $horarioAcademico->programa_estudio_id, $horarioAcademico->ciclo, $horarioAcademico->seccion);
            abort_if($horarioAcademico->asistencias()->exists(), 409, 'El horario tiene asistencias registradas.');
            $horarioAcademico->delete();
        });

        return response()->json([
            'message' => 'Horario académico eliminado exitosamente.',
        ]);
    }

    /**
     * Obtener horario por programa y ciclo (para estudiantes)
     */
    public function porProgramaCiclo(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'programa_estudio_id' => 'required|exists:programas_estudio,id',
            'ciclo' => 'required|integer',
            'periodo_clase_id' => 'required|exists:periodos_clases,id',
        ]);

        $horarios = HorarioAcademico::with([
            'unidadDidactica',
            'docente.user',
            'ambiente',
            'turno'
        ])
            ->where('programa_estudio_id', $request->input('programa_estudio_id'))
            ->where('ciclo', $request->input('ciclo'))
            ->where('periodo_clase_id', $request->input('periodo_clase_id'))
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();

        return HorarioAcademicoResource::collection($horarios);
    }

    private function saveSchedule(array $data, ?HorarioAcademico $schedule = null): HorarioAcademico
    {
        return DB::transaction(function () use ($data, $schedule) {
            $period = AcademicPeriod::lock($data['periodo_clase_id']);
            if ($schedule) {
                $schedule->refresh();
                abort_if($schedule->periodo_clase_id !== $period->id, 422, 'No se puede mover un horario a otro periodo.');
                AcademicPeriod::requireOpen($period->id, $schedule->programa_estudio_id, $schedule->ciclo, $schedule->seccion);
                if ($schedule->asistencias()->exists()) {
                    foreach (['unidad_didactica_id', 'docente_id', 'turno_id', 'programa_estudio_id', 'ciclo', 'seccion'] as $field) {
                        abort_if($schedule->{$field} != $data[$field], 409, 'El horario tiene asistencias registradas.');
                    }
                }
            }
            AcademicPeriod::requireOpen($period->id, $data['programa_estudio_id'], $data['ciclo'], $data['seccion']);
            Docente::query()->lockForUpdate()->findOrFail($data['docente_id']);
            $room = Ambiente::query()->lockForUpdate()->findOrFail($data['ambiente_id']);
            ProgramaEstudio::query()->lockForUpdate()->findOrFail($data['programa_estudio_id']);
            $unit = UnidadDidactica::with('planEstudio')->findOrFail($data['unidad_didactica_id']);
            abort_unless($unit->planEstudio->programa_estudio_id == $data['programa_estudio_id'] && $unit->ciclo == $data['ciclo'], 422, 'La unidad no pertenece al programa y ciclo.');
            abort_if(isset($data['capacidad_maxima']) && $data['capacidad_maxima'] > $room->aforo, 422, 'La capacidad del horario supera el aforo.');

            if ($data['activo'] ?? $schedule?->activo ?? true) {
                $overlaps = HorarioAcademico::where('activo', true)->where('dia_semana', $data['dia_semana'])
                    ->where('hora_inicio', '<', $data['hora_fin'])->where('hora_fin', '>', $data['hora_inicio'])
                    ->whereHas('periodoClase', fn ($q) => $q->where('fecha_inicio', '<=', $period->fecha_fin)
                        ->where('fecha_fin', '>=', $period->fecha_inicio))
                    ->when($schedule, fn ($q) => $q->whereKeyNot($schedule->id))
                    ->where(fn ($q) => $q->where('docente_id', $data['docente_id'])
                        ->orWhere('ambiente_id', $data['ambiente_id'])
                        ->orWhere(fn ($cohort) => $cohort->where(collect($data)->only([
                            'programa_estudio_id', 'ciclo', 'seccion', 'turno_id',
                        ])->all())))
                    ->exists();
                abort_if($overlaps, 409, 'El docente, ambiente o grupo ya está ocupado en ese horario.');
            }
            $schedule ??= new HorarioAcademico;
            $schedule->fill($data)->save();

            return $schedule;
        });
    }
}
