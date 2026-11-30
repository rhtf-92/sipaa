<?php

namespace App\Support;

use App\Models\DetalleMatricula;
use App\Models\Evaluacion;
use App\Models\HorarioAcademico;
use Illuminate\Database\Eloquent\Builder;

class EvaluationRoster
{
    public static function evaluations(DetalleMatricula $detail, ?int $periodId = null): Builder
    {
        $enrollment = $detail->matricula;
        $schedules = HorarioAcademico::query()->selectRaw('1')
            ->whereColumn('horarios_academicos.periodo_clase_id', 'evaluaciones.periodo_clase_id')
            ->whereColumn('horarios_academicos.docente_id', 'evaluaciones.docente_id')
            ->whereColumn('horarios_academicos.unidad_didactica_id', 'evaluaciones.unidad_didactica_id')
            ->where([
                'programa_estudio_id' => $enrollment->estudiante->programa_estudio_id,
                'ciclo' => $enrollment->ciclo,
                'seccion' => $enrollment->seccion,
                'turno_id' => $enrollment->turno_id,
                'activo' => true,
            ])
            ->when($detail->horario_academico_id, fn (Builder $query, int $id) => $query->whereKey($id));

        return Evaluacion::query()
            ->where('unidad_didactica_id', $detail->unidad_didactica_id)
            ->where('activo', true)->where('estado', '!=', 'Anulada')
            ->when($periodId, fn (Builder $query, int $id) => $query->where('periodo_clase_id', $id))
            ->when($enrollment->periodo_clase_id, fn (Builder $query, int $id) => $query->where('periodo_clase_id', $id))
            ->whereHas('periodoClase', fn (Builder $query) => $query->where('periodo_lectivo_id', $enrollment->periodo_lectivo_id))
            ->whereExists($schedules->toBase());
    }

    public static function synchronize(DetalleMatricula $detail): void
    {
        $enrollment = $detail->matricula;
        if (!$enrollment->activo || $enrollment->estado !== 'Matriculado' || $detail->estado !== 'Matriculado') {
            return;
        }

        $evaluations = self::evaluations($detail)
            ->with(['notas' => fn ($query) => $query->where('estudiante_id', $enrollment->estudiante_id)]);
        foreach ($evaluations->lazyById() as $evaluation) {
            $note = $evaluation->notas->first();
            if ($note) {
                abort_unless((int) $note->matricula_id === (int) $enrollment->id, 409, 'La evaluación ya tiene un registro de otra matrícula.');
                continue;
            }

            abort_if($evaluation->estado === 'Cerrada', 409, 'La evaluación ya cerró. Solicite una rectificación académica.');
            $evaluation->notas()->firstOrCreate(
                ['estudiante_id' => $enrollment->estudiante_id],
                ['matricula_id' => $enrollment->id, 'estado' => 'Pendiente'],
            );
        }
    }

    public static function missingNotes(DetalleMatricula $detail, int $periodId): Builder
    {
        return self::evaluations($detail, $periodId)->whereDoesntHave('notas', fn (Builder $query) => self::enrollmentNotes($query, $detail));
    }

    public static function isIncomplete(DetalleMatricula $detail, int $periodId): bool
    {
        return self::evaluations($detail, $periodId)->whereDoesntHave('notas', fn (Builder $query) =>
            self::enrollmentNotes($query, $detail)->where(fn (Builder $completed) =>
                $completed->where('estado', 'Justificada')
                    ->orWhere(fn (Builder $registered) => $registered->where('estado', 'Registrada')->whereNotNull('nota'))
            )
        )->exists();
    }

    private static function enrollmentNotes(Builder $query, DetalleMatricula $detail): Builder
    {
        return $query->where('matricula_id', $detail->matricula_id)
            ->where('estudiante_id', $detail->matricula->estudiante_id);
    }
}
