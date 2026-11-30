<?php

namespace Tests\Fixtures;

use App\Models\Ambiente;
use App\Models\Docente;
use App\Models\HorarioAcademico;
use App\Models\MetaAdmision;
use App\Models\ModalidadAdmision;
use App\Models\PeriodoClase;
use App\Models\PeriodoLectivo;
use App\Models\PlanEstudio;
use App\Models\ProcesoAdmision;
use App\Models\ProgramaEstudio;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\UnidadDidactica;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Seeder;

class BrowserSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('testing'), 403);
        $this->call(RolePermissionSeeder::class);
        User::factory()->create(['email' => 'admin@fixture.test', 'password' => 'SIPAA-test-admin!'])->assignRole('Super Administrador');
        User::factory()->create(['email' => 'student@fixture.test', 'password' => 'SIPAA-test-student!'])->assignRole('Estudiante');
        $teacher = User::factory()->create(['email' => 'teacher@fixture.test'])->assignRole('Docente');
        $program = ProgramaEstudio::factory()->create(['nombre' => 'Computación de prueba']);
        $site = Sede::factory()->create(['nombre' => 'Sede de prueba']);
        $shift = Turno::factory()->create(['nombre' => 'Mañana de prueba']);
        $periodYear = PeriodoLectivo::factory()->create([
            'nombre' => 'Año de prueba', 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-12-31',
        ]);
        $period = PeriodoClase::create([
            'nombre' => 'Semestre de prueba', 'codigo' => 'SEM-PR',
            'periodo_lectivo_id' => $periodYear->id, 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-12-31',
        ]);
        $plan = PlanEstudio::create([
            'programa_estudio_id' => $program->id, 'nombre' => 'Plan de prueba',
            'creditos_totales' => 3, 'horas_totales' => 60,
        ]);
        $unit = UnidadDidactica::create([
            'plan_estudio_id' => $plan->id, 'nombre' => 'Matemática de prueba', 'codigo' => 'MAT-PR',
            'creditos' => 3, 'ciclo' => 1,
        ]);
        $room = Ambiente::create(['sede_id' => $site->id, 'nombre' => 'Aula de prueba', 'aforo' => 20]);
        $teacherRecord = Docente::create(['user_id' => $teacher->id, 'codigo' => 'DOC-PR']);
        HorarioAcademico::create([
            'periodo_clase_id' => $period->id, 'programa_estudio_id' => $program->id, 'unidad_didactica_id' => $unit->id,
            'docente_id' => $teacherRecord->id, 'ambiente_id' => $room->id, 'turno_id' => $shift->id,
            'ciclo' => 1, 'seccion' => 'A', 'dia_semana' => 'Lunes', 'hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00',
            'capacidad_maxima' => 20,
        ]);
        $admission = ProcesoAdmision::factory()->create(['periodo_lectivo_id' => $periodYear->id, 'nombre' => 'Proceso de prueba',
            'fecha_inicio_inscripcion' => now('America/Lima')->subDay()->toDateString(),
            'fecha_fin_inscripcion' => now('America/Lima')->addWeek()->toDateString(),]);
        $modality = ModalidadAdmision::factory()->create(['nombre' => 'Modalidad de prueba']);
        MetaAdmision::create([
            'proceso_admision_id' => $admission->id, 'modalidad_admision_id' => $modality->id, 'programa_estudio_id' => $program->id,
            'sede_id' => $site->id, 'turno_id' => $shift->id, 'vacantes' => 2, 'activo' => true,
        ]);
    }
}
