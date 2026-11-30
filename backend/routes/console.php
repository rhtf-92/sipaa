<?php

use App\Jobs\RecordQueueHeartbeat;
use App\Models\DetalleMatricula;
use App\Models\PeriodoClase;
use App\Models\User;
use App\Support\EvaluationRoster;
use App\Support\RoleAdministration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('sipaa:admin {email}', function (string $email): int {
    $name = $this->ask('Nombre del administrador');
    $password = $this->secret('Contraseña');
    $validator = Validator::make(compact('name', 'email', 'password'), [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'max:72', Password::min(14)],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());
        return 1;
    }

    DB::transaction(function () use ($validator) {
        RoleAdministration::lockAdministratorRole();
        User::create($validator->validated())->assignRole(RoleAdministration::ADMIN);
    });
    $this->info('Administrador creado.');

    return 0;
})->purpose('Provisionar un administrador SIPAA de forma interactiva');

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::call(static fn () => Cache::put('sipaa:scheduler-heartbeat', now()->timestamp, now()->addMinutes(5)))
    ->name('sipaa:scheduler-heartbeat')->everyMinute();
Schedule::job(new RecordQueueHeartbeat)->everyFiveMinutes();

Artisan::command('sipaa:estado-operativo', function (): int {
    $timestamp = now()->timestamp;
    $scheduler = (int) Cache::get('sipaa:scheduler-heartbeat', 0);
    $worker = (int) Cache::get('sipaa:queue-heartbeat', 0);
    $queue = config('queue.connections.database');
    $oldest = DB::connection($queue['connection'])->table($queue['table'])
        ->where('queue', $queue['queue'])->whereNull('reserved_at')
        ->where('available_at', '<=', $timestamp)->min('available_at');
    $recentFailures = DB::connection(config('queue.failed.database'))->table(config('queue.failed.table'))
        ->where('failed_at', '>=', now()->subMinutes(15))->count();

    $status = [
        'programador_segundos' => $scheduler > 0 ? max(0, $timestamp - $scheduler) : null,
        'cola_segundos' => $worker > 0 ? max(0, $timestamp - $worker) : null,
        'trabajo_pendiente_segundos' => $oldest === null ? 0 : $timestamp - $oldest,
        'trabajos_fallidos_15m' => $recentFailures,
    ];
    $this->line(json_encode($status, JSON_THROW_ON_ERROR));

    return $status['programador_segundos'] !== null && $status['programador_segundos'] <= 180
        && $status['cola_segundos'] !== null && $status['cola_segundos'] <= 600
        && $status['trabajo_pendiente_segundos'] <= 300 && $recentFailures === 0 ? 0 : 1;
})->purpose('Comprobar el programador y la cola de base de datos sin exponer datos académicos');

Artisan::command('sipaa:auditar-notas {periodo_clase : Identificador del periodo de clase}', function (string $periodo_clase): int {
    $period = ctype_digit($periodo_clase) ? PeriodoClase::find($periodo_clase) : null;
    if (!$period) {
        $this->error('El periodo de clase no existe.');
        return 1;
    }

    $counts = [];
    $details = DetalleMatricula::with('matricula.estudiante')->where('estado', '!=', 'Retirado')
        ->whereHas('matricula', fn ($query) => $query->where('periodo_lectivo_id', $period->periodo_lectivo_id)
            ->where('activo', true)->where('estado', 'Matriculado')
            ->where(fn ($assignment) => $assignment->whereNull('periodo_clase_id')->orWhere('periodo_clase_id', $period->id)));
    foreach ($details->lazyById() as $detail) {
        foreach (EvaluationRoster::missingNotes($detail, $period->id)->get(['id', 'estado']) as $evaluation) {
            $counts[$evaluation->estado] = ($counts[$evaluation->estado] ?? 0) + 1;
            $this->line(json_encode([
                'matricula_id' => $detail->matricula_id,
                'evaluacion_id' => $evaluation->id,
                'estado_evaluacion' => $evaluation->estado,
            ], JSON_THROW_ON_ERROR));
        }
    }
    $this->line(json_encode(['faltantes_por_estado' => (object) $counts], JSON_THROW_ON_ERROR));

    return 0;
})->purpose('Inventariar notas faltantes sin modificar los datos académicos');
