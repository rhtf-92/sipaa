<?php

namespace App\Support;

use App\Models\Asistencia;
use App\Models\Estudiante;
use App\Models\Docente;
use App\Models\Evaluacion;
use App\Models\HorarioAcademico;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\NotaFinal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Facades\DB;

class AcademicScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $request = request();
        $role = $request->attributes->get('academic_access');

        if ($role === 'docente') {
            $this->teacher($builder, $model, (int) $request->user()->id);
        } elseif ($role === 'estudiante') {
            $this->student($builder, $model, (int) $request->user()->id);
        }
    }

    private function teacher(Builder $builder, Model $model, int $userId): void
    {
        $teacherIds = DB::table('docentes')->select('id')->where('user_id', $userId)->where('activo', true);

        match ($model::class) {
            Docente::class => $builder->where($model->qualifyColumn('user_id'), $userId),
            Evaluacion::class, HorarioAcademico::class => $builder->whereIn($model->qualifyColumn('docente_id'), $teacherIds),
            Nota::class => $builder->whereIn($model->qualifyColumn('evaluacion_id'), DB::table('evaluaciones')->select('id')->whereIn('docente_id', $teacherIds)),
            Asistencia::class => $builder->whereIn($model->qualifyColumn('horario_academico_id'), DB::table('horarios_academicos')->select('id')->whereIn('docente_id', $teacherIds)),
            Estudiante::class => $builder->whereIn($model->qualifyColumn('id'), $this->scheduleEnrollments()->select('m.estudiante_id')->whereIn('h.docente_id', $teacherIds)),
            Matricula::class => $builder->whereIn($model->qualifyColumn('id'), $this->scheduleEnrollments()->select('m.id')->whereIn('h.docente_id', $teacherIds)),
            NotaFinal::class => $builder->whereExists($this->scheduleEnrollments()
                ->whereIn('h.docente_id', $teacherIds)
                ->whereColumn('m.id', $model->qualifyColumn('matricula_id'))
                ->whereColumn('h.unidad_didactica_id', $model->qualifyColumn('unidad_didactica_id'))
                ->whereColumn('h.periodo_clase_id', $model->qualifyColumn('periodo_clase_id'))),
        };
    }

    private function student(Builder $builder, Model $model, int $userId): void
    {
        $studentIds = DB::table('estudiantes')->select('id')->where('user_id', $userId);
        $matriculaIds = DB::table('matriculas')->select('id')->whereIn('estudiante_id', $studentIds);

        match ($model::class) {
            Estudiante::class => $builder->where($model->qualifyColumn('user_id'), $userId),
            Matricula::class, Nota::class, Asistencia::class => $builder->whereIn($model->qualifyColumn('estudiante_id'), $studentIds),
            NotaFinal::class => $builder->whereIn($model->qualifyColumn('matricula_id'), $matriculaIds),
            Evaluacion::class => $builder->whereIn($model->qualifyColumn('id'), DB::table('notas')->select('evaluacion_id')->whereIn('estudiante_id', $studentIds)),
            HorarioAcademico::class => $builder->whereIn($model->qualifyColumn('id'), $this->scheduleEnrollments()->select('h.id')->whereIn('m.estudiante_id', $studentIds)),
            Docente::class => $builder->whereIn($model->qualifyColumn('id'), $this->scheduleEnrollments()->select('h.docente_id')->whereIn('m.estudiante_id', $studentIds)),
        };
    }

    private function scheduleEnrollments(): Query
    {
        return DB::table('horarios_academicos as h')
            ->join('periodos_clases as p', 'p.id', '=', 'h.periodo_clase_id')
            ->join('detalle_matriculas as d', 'd.unidad_didactica_id', '=', 'h.unidad_didactica_id')
            ->join('matriculas as m', 'm.id', '=', 'd.matricula_id')
            ->whereColumn('m.periodo_lectivo_id', 'p.periodo_lectivo_id')
            ->whereColumn('m.seccion', 'h.seccion')
            ->whereColumn('m.turno_id', 'h.turno_id')
            ->whereColumn('m.ciclo', 'h.ciclo')
            ->where(fn (Query $query) => $query->whereNull('m.periodo_clase_id')->orWhereColumn('m.periodo_clase_id', 'h.periodo_clase_id'))
            ->where(fn (Query $query) => $query->whereNull('d.horario_academico_id')->orWhereColumn('d.horario_academico_id', 'h.id'))
            ->where('m.activo', true)
            ->where('m.estado', 'Matriculado')
            ->where('d.estado', '!=', 'Retirado');
    }
}
