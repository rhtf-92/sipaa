<?php

namespace Database\Seeders;

use App\Models\DetalleMatricula;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\PeriodoClase;
use App\Models\PeriodoLectivo;
use App\Models\Postulante;
use App\Models\ProgramaEstudio;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\UnidadDidactica;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MatriculaSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \LogicException('Este seeder contiene datos de demostración.');
        }

        // Obtener datos necesarios
        $periodoLectivo = PeriodoLectivo::where('activo', true)->first();
        if (!$periodoLectivo) {
            $this->command->warn('No hay periodo lectivo activo.');
            return;
        }

        $periodoClase = PeriodoClase::first();
        $programas = ProgramaEstudio::where('activo', true)->get();
        $sedes = Sede::where('activo', true)->get();
        $turnos = Turno::where('activo', true)->get();

        if ($programas->count() == 0 || $sedes->count() == 0 || $turnos->count() == 0) {
            $this->command->warn('No hay suficientes datos de institución.');
            return;
        }

        // Obtener postulantes ingresantes para convertirlos en estudiantes
        $postulantesIngresantes = Postulante::where('estado', 'Ingresante')
            ->whereNull('activo')
            ->orWhere('activo', true)
            ->take(3)
            ->get();

        foreach ($postulantesIngresantes as $postulante) {
            // Verificar si ya existe como estudiante
            $existe = Estudiante::where('postulante_id', $postulante->id)->exists();
            if ($existe)
                continue;

            DB::transaction(function () use ($postulante, $periodoLectivo, $periodoClase) {
                // Crear usuario
                $user = User::create([
                    'name' => "{$postulante->apellido_paterno} {$postulante->apellido_materno}, {$postulante->nombres}",
                    'email' => $postulante->email,
                    'password' => bcrypt($postulante->numero_documento),
                ]);
                $user->assignRole('Estudiante');

                // Crear estudiante
                $estudiante = Estudiante::create([
                    'user_id' => $user->id,
                    'programa_estudio_id' => $postulante->programa_estudio_id,
                    'sede_id' => $postulante->sede_id,
                    'turno_id' => $postulante->turno_id,
                    'postulante_id' => $postulante->id,
                    'codigo' => Estudiante::generarCodigo(now()->year, $postulante->programa_estudio_id),
                    'numero_documento' => $postulante->numero_documento,
                    'tipo_documento' => $postulante->tipo_documento,
                    'apellido_paterno' => $postulante->apellido_paterno,
                    'apellido_materno' => $postulante->apellido_materno,
                    'nombres' => $postulante->nombres,
                    'fecha_nacimiento' => $postulante->fecha_nacimiento,
                    'sexo' => $postulante->sexo,
                    'email' => $postulante->email,
                    'telefono' => $postulante->telefono,
                    'direccion' => $postulante->direccion,
                    'distrito' => $postulante->distrito,
                    'provincia' => $postulante->provincia,
                    'departamento' => $postulante->departamento,
                    'ciclo_actual' => 1,
                    'seccion' => 'A',
                    'fecha_ingreso' => now(),
                    'anio_ingreso' => now()->year,
                    'estado' => 'Activo',
                    'activo' => true,
                ]);

                // Crear matrícula
                $matricula = Matricula::create([
                    'estudiante_id' => $estudiante->id,
                    'periodo_lectivo_id' => $periodoLectivo->id,
                    'periodo_clase_id' => $periodoClase?->id,
                    'turno_id' => $estudiante->turno_id,
                    'codigo_matricula' => Matricula::generarCodigo($periodoLectivo->id, $estudiante->id),
                    'ciclo' => 1,
                    'seccion' => 'A',
                    'fecha_matricula' => now(),
                    'tipo' => 'Regular',
                    'condicion' => 'Nuevo',
                    'estado' => 'Matriculado',
                    'activo' => true,
                ]);

                // Agregar unidades didácticas a la matrícula
                $unidades = UnidadDidactica::where('ciclo', 1)
                    ->where('activo', true)
                    ->take(5)
                    ->get();

                foreach ($unidades as $unidad) {
                    DetalleMatricula::create([
                        'matricula_id' => $matricula->id,
                        'unidad_didactica_id' => $unidad->id,
                        'numero_vez' => 1,
                        'estado' => 'Matriculado',
                    ]);
                }
            });
        }

        // Crear estudiantes adicionales de ejemplo (sin postulante)
        $estudiantesEjemplo = [
            ['doc' => '72345678', 'ap' => 'Quispe', 'am' => 'Mamani', 'nom' => 'Rosa María', 'sexo' => 'F', 'ciclo' => 3],
            ['doc' => '72345679', 'ap' => 'Huamán', 'am' => 'Condori', 'nom' => 'Pedro Luis', 'sexo' => 'M', 'ciclo' => 5],
        ];

        $programa = $programas->first();
        $sede = $sedes->first();
        $turno = $turnos->first();

        foreach ($estudiantesEjemplo as $data) {
            $existe = Estudiante::where('numero_documento', $data['doc'])->exists();
            if ($existe)
                continue;

            DB::transaction(function () use ($data, $programa, $sede, $turno, $periodoLectivo, $periodoClase) {
                // Crear usuario
                $user = User::create([
                    'name' => "{$data['ap']} {$data['am']}, {$data['nom']}",
                    'email' => strtolower(str_replace(' ', '', $data['nom'])) . '@estudiante.local',
                    'password' => bcrypt($data['doc']),
                ]);
                $user->assignRole('Estudiante');

                // Crear estudiante
                $estudiante = Estudiante::create([
                    'user_id' => $user->id,
                    'programa_estudio_id' => $programa->id,
                    'sede_id' => $sede->id,
                    'turno_id' => $turno->id,
                    'codigo' => Estudiante::generarCodigo(now()->year - 1, $programa->id),
                    'numero_documento' => $data['doc'],
                    'tipo_documento' => 'DNI',
                    'apellido_paterno' => $data['ap'],
                    'apellido_materno' => $data['am'],
                    'nombres' => $data['nom'],
                    'fecha_nacimiento' => now()->subYears(20),
                    'sexo' => $data['sexo'],
                    'email' => strtolower(str_replace(' ', '', $data['nom'])) . '@estudiante.local',
                    'ciclo_actual' => $data['ciclo'],
                    'seccion' => 'A',
                    'fecha_ingreso' => now()->subYears(1),
                    'anio_ingreso' => now()->year - 1,
                    'estado' => 'Activo',
                    'activo' => true,
                ]);

                // Crear matrícula
                $matricula = Matricula::create([
                    'estudiante_id' => $estudiante->id,
                    'periodo_lectivo_id' => $periodoLectivo->id,
                    'periodo_clase_id' => $periodoClase?->id,
                    'turno_id' => $estudiante->turno_id,
                    'codigo_matricula' => Matricula::generarCodigo($periodoLectivo->id, $estudiante->id),
                    'ciclo' => $data['ciclo'],
                    'seccion' => 'A',
                    'fecha_matricula' => now(),
                    'tipo' => 'Regular',
                    'condicion' => 'Promovido',
                    'estado' => 'Matriculado',
                    'activo' => true,
                ]);

                // Agregar unidades didácticas según el ciclo
                $unidades = UnidadDidactica::where('ciclo', $data['ciclo'])
                    ->where('activo', true)
                    ->take(5)
                    ->get();

                foreach ($unidades as $unidad) {
                    DetalleMatricula::create([
                        'matricula_id' => $matricula->id,
                        'unidad_didactica_id' => $unidad->id,
                        'numero_vez' => 1,
                        'estado' => 'Matriculado',
                    ]);
                }
            });
        }

        $this->command->info('Datos de matrícula creados exitosamente.');
    }
}
