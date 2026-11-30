<?php

namespace Database\Seeders;

use App\Models\Docente;
use App\Models\HorarioAcademico;
use App\Models\PeriodoClase;
use App\Models\PeriodoLectivo;
use App\Models\PlanEstudio;
use App\Models\ProgramaEstudio;
use App\Models\UnidadDidactica;
use App\Models\User;
use App\Models\Ambiente;
use App\Models\Turno;
use Illuminate\Database\Seeder;

class PlanificacionSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \LogicException('Este seeder contiene datos de demostración.');
        }

        // Obtener periodo lectivo activo
        $periodoLectivo = PeriodoLectivo::where('activo', true)->first();
        if (!$periodoLectivo) {
            $this->command->warn('No hay periodo lectivo activo. Creando uno...');
            $periodoLectivo = PeriodoLectivo::first() ?? PeriodoLectivo::create([
                'nombre' => '2024',
                'fecha_inicio' => '2024-03-01',
                'fecha_fin' => '2024-12-15',
                'activo' => true,
            ]);
        }

        // Crear Periodos de Clases
        $periodosClases = [
            [
                'periodo_lectivo_id' => $periodoLectivo->id,
                'nombre' => 'Semestre I - 2024',
                'codigo' => '2024-I',
                'fecha_inicio' => '2024-03-01',
                'fecha_fin' => '2024-07-15',
                'numero_orden' => 1,
                'activo' => true,
            ],
            [
                'periodo_lectivo_id' => $periodoLectivo->id,
                'nombre' => 'Semestre II - 2024',
                'codigo' => '2024-II',
                'fecha_inicio' => '2024-08-01',
                'fecha_fin' => '2024-12-15',
                'numero_orden' => 2,
                'activo' => false,
            ],
        ];

        foreach ($periodosClases as $data) {
            PeriodoClase::firstOrCreate(['codigo' => $data['codigo']], $data);
        }

        // Obtener plan de estudio
        $planEstudio = PlanEstudio::where('activo', true)->first();
        if (!$planEstudio) {
            $planEstudio = PlanEstudio::first();
        }

        if ($planEstudio) {
            // Crear Unidades Didácticas
            $unidades = [
                ['nombre' => 'Matemática I', 'codigo' => 'MAT-101', 'creditos' => 4, 'horas_teoria' => 3, 'horas_practica' => 2, 'ciclo' => 1, 'tipo' => 'Obligatorio'],
                ['nombre' => 'Comunicación I', 'codigo' => 'COM-101', 'creditos' => 3, 'horas_teoria' => 2, 'horas_practica' => 2, 'ciclo' => 1, 'tipo' => 'Obligatorio'],
                ['nombre' => 'Informática Básica', 'codigo' => 'INF-101', 'creditos' => 3, 'horas_teoria' => 1, 'horas_practica' => 4, 'ciclo' => 1, 'tipo' => 'Obligatorio'],
                ['nombre' => 'Inglés I', 'codigo' => 'ING-101', 'creditos' => 2, 'horas_teoria' => 2, 'horas_practica' => 2, 'ciclo' => 1, 'tipo' => 'Obligatorio'],
                ['nombre' => 'Matemática II', 'codigo' => 'MAT-201', 'creditos' => 4, 'horas_teoria' => 3, 'horas_practica' => 2, 'ciclo' => 2, 'tipo' => 'Obligatorio'],
                ['nombre' => 'Programación I', 'codigo' => 'PRO-201', 'creditos' => 4, 'horas_teoria' => 2, 'horas_practica' => 4, 'ciclo' => 2, 'tipo' => 'Obligatorio'],
            ];

            foreach ($unidades as $data) {
                $data['plan_estudio_id'] = $planEstudio->id;
                $data['activo'] = true;
                UnidadDidactica::firstOrCreate(['codigo' => $data['codigo']], $data);
            }
        }

        // Crear Docentes (usando usuarios existentes o creando nuevos)
        $docentesData = [
            ['codigo' => 'DOC-001', 'especialidad' => 'Matemáticas', 'grado_academico' => 'Magister', 'condicion' => 'Nombrado', 'name' => 'Juan Pérez García', 'email' => 'jperez@sipaa.local'],
            ['codigo' => 'DOC-002', 'especialidad' => 'Comunicación', 'grado_academico' => 'Licenciado', 'condicion' => 'Contratado', 'name' => 'María López Torres', 'email' => 'mlopez@sipaa.local'],
            ['codigo' => 'DOC-003', 'especialidad' => 'Informática', 'grado_academico' => 'Magister', 'condicion' => 'Nombrado', 'name' => 'Carlos Ruiz Sánchez', 'email' => 'cruiz@sipaa.local'],
        ];

        foreach ($docentesData as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => bcrypt('password'),
                ]
            );

            $user->assignRole('Docente');

            Docente::firstOrCreate(
                ['codigo' => $data['codigo']],
                [
                    'user_id' => $user->id,
                    'codigo' => $data['codigo'],
                    'especialidad' => $data['especialidad'],
                    'grado_academico' => $data['grado_academico'],
                    'condicion' => $data['condicion'],
                    'activo' => true,
                ]
            );
        }

        // Crear Horarios Académicos de ejemplo
        $periodoClase = PeriodoClase::where('activo', true)->first();
        $ambiente = Ambiente::where('activo', true)->first();
        $turno = Turno::where('activo', true)->first();
        $programa = ProgramaEstudio::where('activo', true)->first();
        $docentes = Docente::where('activo', true)->get();
        $unidadesDidacticas = UnidadDidactica::where('activo', true)->get();

        if ($periodoClase && $ambiente && $turno && $programa && $docentes->count() > 0 && $unidadesDidacticas->count() > 0) {
            $horariosData = [
                ['dia_semana' => 'Lunes', 'hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00', 'unidad_idx' => 0, 'docente_idx' => 0],
                ['dia_semana' => 'Lunes', 'hora_inicio' => '10:15:00', 'hora_fin' => '12:15:00', 'unidad_idx' => 1, 'docente_idx' => 1],
                ['dia_semana' => 'Martes', 'hora_inicio' => '08:00:00', 'hora_fin' => '12:00:00', 'unidad_idx' => 2, 'docente_idx' => 2],
                ['dia_semana' => 'Miércoles', 'hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00', 'unidad_idx' => 3, 'docente_idx' => 1],
            ];

            foreach ($horariosData as $data) {
                $unidad = $unidadesDidacticas[$data['unidad_idx']] ?? $unidadesDidacticas->first();
                $docente = $docentes[$data['docente_idx']] ?? $docentes->first();

                HorarioAcademico::firstOrCreate(
                    [
                        'periodo_clase_id' => $periodoClase->id,
                        'unidad_didactica_id' => $unidad->id,
                        'dia_semana' => $data['dia_semana'],
                        'hora_inicio' => $data['hora_inicio'],
                    ],
                    [
                        'periodo_clase_id' => $periodoClase->id,
                        'unidad_didactica_id' => $unidad->id,
                        'docente_id' => $docente->id,
                        'ambiente_id' => $ambiente->id,
                        'turno_id' => $turno->id,
                        'programa_estudio_id' => $programa->id,
                        'ciclo' => $unidad->ciclo,
                        'seccion' => 'A',
                        'dia_semana' => $data['dia_semana'],
                        'hora_inicio' => $data['hora_inicio'],
                        'hora_fin' => $data['hora_fin'],
                        'capacidad_maxima' => 30,
                        'activo' => true,
                    ]
                );
            }
        }

        $this->command->info('Datos de planificación académica creados exitosamente.');
    }
}
