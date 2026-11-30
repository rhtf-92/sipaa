<?php

namespace App\Providers;

use App\Models\Asistencia;
use App\Models\Estudiante;
use App\Models\Docente;
use App\Models\Evaluacion;
use App\Models\HorarioAcademico;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\NotaFinal;
use App\Models\User;
use App\Support\AcademicScope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([Asistencia::class, Docente::class, Estudiante::class, Evaluacion::class, HorarioAcademico::class, Matricula::class, Nota::class, NotaFinal::class] as $model) {
            $model::addGlobalScope(new AcademicScope);
        }

        Gate::before(static fn (User $user): ?bool => $user->hasRole('Super Administrador') ? true : null);
    }
}
