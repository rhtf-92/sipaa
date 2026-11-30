<?php

namespace App\Support;

use App\Models\CierrePeriodo;
use App\Models\DetalleMatricula;
use App\Models\HorarioAcademico;
use App\Models\Matricula;
use App\Models\PeriodoClase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AcademicPeriod
{
    public static function lock(int $id): PeriodoClase
    {
        return PeriodoClase::query()->lockForUpdate()->findOrFail($id);
    }

    public static function requireOpen(int $period, int $program, int $cycle, ?string $section = null): void
    {
        $closed = CierrePeriodo::where('periodo_clase_id', $period)
            ->where('programa_estudio_id', $program)
            ->where('ciclo', $cycle)
            ->when($section !== null, fn ($query) => $query->where('seccion', $section))
            ->where('estado', 'Cerrado')
            ->exists();
        abort_if($closed, 409, 'El periodo académico está cerrado para este grupo.');
    }

    public static function forEnrollment(PeriodoClase $period, Matricula $enrollment): void
    {
        abort_unless(
            $enrollment->activo && $enrollment->estado === 'Matriculado'
            && $enrollment->periodo_lectivo_id == $period->periodo_lectivo_id
            && (!$enrollment->periodo_clase_id || $enrollment->periodo_clase_id == $period->id),
            422,
            'La matrícula no está habilitada para el periodo de clase.',
        );

        self::requireOpen($period->id, $enrollment->estudiante->programa_estudio_id, $enrollment->ciclo, $enrollment->seccion);
    }

    public static function details(PeriodoClase $period, int $program, int $cycle, ?string $section = null): Builder
    {
        return DetalleMatricula::where('estado', '!=', 'Retirado')
            ->where(fn (Builder $query) => $query->whereNull('horario_academico_id')
                ->orWhereHas('horarioAcademico', fn (Builder $schedule) => $schedule->where('periodo_clase_id', $period->id)))
            ->whereHas('matricula', function (Builder $query) use ($period, $program, $cycle, $section): void {
                $query->where('periodo_lectivo_id', $period->periodo_lectivo_id)
                    ->where(fn ($q) => $q->whereNull('periodo_clase_id')->orWhere('periodo_clase_id', $period->id))
                    ->where('activo', true)
                    ->where('estado', 'Matriculado')
                    ->where('ciclo', $cycle)
                    ->when($section !== null, fn ($q) => $q->where('seccion', $section))
                    ->whereHas('estudiante', fn ($q) => $q->where('programa_estudio_id', $program));
            });
    }

    public static function scheduleDetails(PeriodoClase $period, HorarioAcademico $schedule): Builder
    {
        return self::details($period, $schedule->programa_estudio_id, $schedule->ciclo, $schedule->seccion)
            ->where('unidad_didactica_id', $schedule->unidad_didactica_id)
            ->where(fn ($q) => $q->whereNull('horario_academico_id')->orWhere('horario_academico_id', $schedule->id))
            ->whereHas('matricula', fn ($q) => $q->where('turno_id', $schedule->turno_id));
    }

    public static function record(string $action, int $id, array $context = []): void
    {
        $actor = auth()->id();
        DB::afterCommit(static fn () => Log::notice('sipaa.'.$action, $context + ['actor_id' => $actor, 'record_id' => $id]));
    }
}
