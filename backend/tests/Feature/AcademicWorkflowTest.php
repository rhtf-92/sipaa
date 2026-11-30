<?php

namespace Tests\Feature;

use App\Models\CierrePeriodo;
use App\Models\Estudiante;
use App\Models\HorarioAcademico;
use App\Models\MetaAdmision;
use App\Models\Nota;
use App\Models\Postulante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\BrowserSeeder;
use Tests\TestCase;

class AcademicWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_enrollment_and_period_close_are_consistent(): void
    {
        $this->seed(BrowserSeeder::class);
        $this->actingAs(User::where('email', 'admin@fixture.test')->firstOrFail(), 'web');
        $meta = MetaAdmision::firstOrFail();
        $schedule = HorarioAcademico::firstOrFail();
        $admission = $meta->only([
            'proceso_admision_id', 'programa_estudio_id', 'modalidad_admision_id', 'sede_id', 'turno_id',
        ]);
        $applicant = $this->postJson('/api/admision/postulantes', $admission + [
            'nombres' => 'Ana', 'apellido_paterno' => 'Prueba', 'apellido_materno' => 'SIPAA',
            'sexo' => 'F', 'email' => 'ana@example.test', 'tipo_documento' => 'DNI', 'numero_documento' => '00000011',
            'fecha_nacimiento' => '2003-01-01',
        ])->assertCreated()->json('data.id');
        $this->patchJson("/api/admision/postulantes/$applicant/estado", ['estado' => 'Ingresante'])->assertOk();
        $student = $this->postJson('/api/matricula/estudiantes/desde-postulante', ['postulante_id' => $applicant])
            ->assertCreated()->json('data.id');
        $this->postJson('/api/matricula/estudiantes/desde-postulante', ['postulante_id' => $applicant])
            ->assertOk()->assertJsonPath('data.id', $student);

        $enrollmentData = [
            'estudiante_id' => $student, 'periodo_lectivo_id' => $schedule->periodoClase->periodo_lectivo_id,
            'periodo_clase_id' => $schedule->periodo_clase_id, 'turno_id' => $schedule->turno_id, 'ciclo' => 1,
            'fecha_matricula' => '2026-01-02', 'seccion' => 'A', 'estado' => 'Matriculado',
            'unidades_didacticas' => [[
                'unidad_didactica_id' => $schedule->unidad_didactica_id, 'horario_academico_id' => $schedule->id,
            ]],
        ];
        $enrollment = $this->postJson('/api/matricula/matriculas', $enrollmentData)->assertCreated()->json('data.id');
        $this->postJson('/api/matricula/matriculas', $enrollmentData)->assertUnprocessable();
        $this->postJson('/api/matricula/constancias/matricula', ['matricula_id' => $enrollment])->assertCreated();
        $this->postJson('/api/evaluacion/asistencias/generar-lista', [
            'horario_academico_id' => $schedule->id, 'fecha' => '2026-01-05',
        ])->assertOk();

        $closure = $this->postJson('/api/evaluacion/cierres/iniciar', $schedule->only([
            'periodo_clase_id', 'programa_estudio_id', 'ciclo', 'seccion',
        ]))->assertCreated()->json('data.id');
        $this->postJson("/api/evaluacion/cierres/$closure/procesar")->assertUnprocessable();
        $evaluation = $this->postJson('/api/evaluacion/evaluaciones', $schedule->only([
            'periodo_clase_id', 'unidad_didactica_id', 'docente_id',
        ]) + ['nombre' => 'Prueba', 'codigo' => 'EVAL-P', 'tipo' => 'Examen', 'fecha_programada' => '2026-01-05'])
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/evaluacion/evaluaciones/$evaluation/estado", ['estado' => 'EnCurso'])->assertOk();
        $this->postJson('/api/evaluacion/notas/registrar', [
            'evaluacion_id' => $evaluation, 'estudiante_id' => $student, 'nota' => 16,
        ])->assertOk();
        $this->postJson('/api/evaluacion/notas-finales/calcular', [
            'periodo_clase_id' => $schedule->periodo_clase_id, 'matricula_id' => $enrollment,
        ])->assertOk();
        $final = $this->getJson('/api/evaluacion/notas-finales')->assertOk()->json('data.0.id');
        $this->postJson("/api/evaluacion/notas-finales/$final/cerrar")->assertOk();
        $this->postJson("/api/evaluacion/cierres/$closure/procesar")->assertOk();
        $this->postJson("/api/evaluacion/cierres/$closure/procesar")->assertOk();
        $this->assertSame(1, CierrePeriodo::findOrFail($closure)->actas()->count());
        $this->postJson('/api/evaluacion/notas/registrar', [
            'evaluacion_id' => $evaluation, 'estudiante_id' => $student, 'nota' => 18,
        ])->assertConflict();
        $this->getJson('/api/reportes/matricula/resumen')->assertOk()->assertJsonPath('data.total_matriculas', 1);
        $this->getJson('/api/reportes/evaluacion/resumen')->assertOk()->assertJsonPath('data.total_notas_finales', 1);
    }

    public function test_folio_migration_resumes_existing_numbering(): void
    {
        $legacy = require database_path('migrations/2026_11_28_000001_create_folios_table.php');
        $legacy->down();

        $applicant = Postulante::factory()->create(['codigo_postulante' => '202600225']);
        $applicant->procesoAdmision->update(['fecha_inicio_inscripcion' => '2026-01-01']);

        $legacy->up();

        $this->assertSame('202600226', Postulante::generarCodigo($applicant->proceso_admision_id));
        $this->assertSame('202600227', Postulante::generarCodigo($applicant->proceso_admision_id));
    }

    public function test_period_closure_permissions_do_not_override_the_approval_gate(): void
    {
        $this->seed(BrowserSeeder::class);
        $this->actingAs(User::where('email', 'admin@fixture.test')->firstOrFail(), 'web');
        $data = HorarioAcademico::firstOrFail()->only(['periodo_clase_id', 'programa_estudio_id', 'ciclo', 'seccion']);
        $closure = $this->postJson('/api/evaluacion/cierres/iniciar', $data)->assertCreated()->json('data.id');

        config(['sipaa.cierre_habilitado' => false]);
        $this->postJson('/api/evaluacion/cierres/iniciar', $data)->assertForbidden();
        $this->postJson("/api/evaluacion/cierres/$closure/procesar")->assertForbidden();
        $this->postJson("/api/evaluacion/cierres/$closure/anular")->assertForbidden();
        $this->assertDatabaseHas('cierres_periodo', ['id' => $closure, 'estado' => 'EnProceso']);
    }

    public function test_late_enrollment_creates_pending_notes_and_blocks_incomplete_results(): void
    {
        $this->seed(BrowserSeeder::class);
        $this->actingAs(User::where('email', 'admin@fixture.test')->firstOrFail(), 'web');
        $schedule = HorarioAcademico::firstOrFail();
        $student = Estudiante::factory()->create(['programa_estudio_id' => $schedule->programa_estudio_id]);
        $evaluationData = $schedule->only(['periodo_clase_id', 'unidad_didactica_id', 'docente_id']) +
            ['nombre' => 'Evaluación anterior', 'tipo' => 'Examen', 'fecha_programada' => '2026-01-05'];
        $evaluation = $this->postJson('/api/evaluacion/evaluaciones', $evaluationData + ['codigo' => 'ANTES-1'])
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/evaluacion/evaluaciones/$evaluation/estado", ['estado' => 'EnCurso'])->assertOk();

        $enrollmentData = [
            'estudiante_id' => $student->id, 'periodo_lectivo_id' => $schedule->periodoClase->periodo_lectivo_id,
            'periodo_clase_id' => $schedule->periodo_clase_id, 'turno_id' => $schedule->turno_id, 'ciclo' => 1,
            'fecha_matricula' => '2026-01-06', 'seccion' => 'A', 'estado' => 'Pendiente',
            'unidades_didacticas' => [[
                'unidad_didactica_id' => $schedule->unidad_didactica_id, 'horario_academico_id' => $schedule->id,
            ]],
        ];
        $enrollment = $this->postJson('/api/matricula/matriculas', $enrollmentData)->assertCreated()->json('data.id');
        $this->assertDatabaseCount('notas', 0);
        $this->patchJson("/api/matricula/matriculas/$enrollment/estado", ['estado' => 'Matriculado'])->assertOk();
        $this->assertDatabaseHas('notas', ['evaluacion_id' => $evaluation, 'matricula_id' => $enrollment, 'estado' => 'Pendiente']);
        $this->postJson('/api/evaluacion/notas/registrar', [
            'evaluacion_id' => $evaluation, 'estudiante_id' => $student->id, 'nota' => 16,
        ])->assertOk();
        $this->patchJson("/api/matricula/matriculas/$enrollment/estado", ['estado' => 'Matriculado'])->assertOk();
        $this->assertDatabaseCount('notas', 1);

        $finalData = ['periodo_clase_id' => $schedule->periodo_clase_id, 'matricula_id' => $enrollment];
        $this->postJson('/api/evaluacion/notas-finales/calcular', $finalData)->assertOk();
        $final = $this->getJson('/api/evaluacion/notas-finales')->assertOk()->json('data.0.id');
        $missing = $this->postJson('/api/evaluacion/evaluaciones', $evaluationData + ['codigo' => 'ANTES-2'])
            ->assertCreated()->json('data.id');
        Nota::where('evaluacion_id', $missing)->where('matricula_id', $enrollment)->delete();

        $this->artisan('sipaa:auditar-notas', ['periodo_clase' => $schedule->periodo_clase_id])
            ->expectsOutputToContain('"faltantes_por_estado":{"Programada":1}')->assertSuccessful();
        $this->assertDatabaseCount('notas', 1);
        $this->postJson("/api/evaluacion/notas-finales/$final/cerrar")->assertUnprocessable();
        $this->postJson('/api/evaluacion/notas-finales/calcular', $finalData)->assertOk();
        $this->assertDatabaseHas('notas_finales', ['id' => $final, 'nota_final' => null, 'cerrado' => false]);
        $this->assertSame(16.0, (float) Nota::where('evaluacion_id', $evaluation)->firstOrFail()->nota);
    }

    public function test_add_unit_rolls_back_when_applicable_evaluation_is_closed(): void
    {
        $this->seed(BrowserSeeder::class);
        $this->actingAs(User::where('email', 'admin@fixture.test')->firstOrFail(), 'web');
        $schedule = HorarioAcademico::firstOrFail();
        $student = Estudiante::factory()->create(['programa_estudio_id' => $schedule->programa_estudio_id]);
        $enrollment = $this->postJson('/api/matricula/matriculas', [
            'estudiante_id' => $student->id, 'periodo_lectivo_id' => $schedule->periodoClase->periodo_lectivo_id,
            'periodo_clase_id' => $schedule->periodo_clase_id, 'turno_id' => $schedule->turno_id, 'ciclo' => 1,
            'fecha_matricula' => '2026-01-06', 'seccion' => 'A', 'estado' => 'Matriculado',
        ])->assertCreated()->json('data.id');
        $evaluation = $this->postJson('/api/evaluacion/evaluaciones', $schedule->only([
            'periodo_clase_id', 'unidad_didactica_id', 'docente_id',
        ]) + ['nombre' => 'Evaluación cerrada', 'codigo' => 'CERRADA-1', 'tipo' => 'Examen', 'fecha_programada' => '2026-01-05'])
            ->assertCreated()->json('data.id');
        $this->patchJson("/api/evaluacion/evaluaciones/$evaluation/estado", ['estado' => 'EnCurso'])->assertOk();
        $this->patchJson("/api/evaluacion/evaluaciones/$evaluation/estado", ['estado' => 'Cerrada'])->assertOk();
        $this->postJson("/api/matricula/matriculas/$enrollment/agregar-unidad", [
            'unidad_didactica_id' => $schedule->unidad_didactica_id, 'horario_academico_id' => $schedule->id,
        ])->assertConflict();
        $this->assertDatabaseCount('detalle_matriculas', 0);
        $this->assertDatabaseCount('notas', 0);
    }

    public function test_public_enrollment_owns_no_staff_fields_and_capacity_is_checked(): void
    {
        $this->seed(BrowserSeeder::class);
        $quota = MetaAdmision::firstOrFail();
        $quota->update(['vacantes' => 1]);
        $payload = $quota->only([
            'proceso_admision_id', 'programa_estudio_id', 'modalidad_admision_id', 'sede_id', 'turno_id',
        ]) + [
            'nombres' => 'Persona', 'apellido_paterno' => 'De', 'apellido_materno' => 'Prueba',
            'sexo' => 'F', 'email' => 'fixture@example.test', 'tipo_documento' => 'DNI', 'numero_documento' => '11112222',
            'fecha_nacimiento' => '2000-01-01',
        ];
        $this->postJson('/api/public/admision/postulantes', $payload + ['estado' => 'Ingresante'])->assertUnprocessable();
        $this->postJson('/api/public/admision/postulantes', $payload)->assertCreated()->assertJsonMissingPath('data.email');
        $this->postJson('/api/public/admision/postulantes', array_replace($payload, ['numero_documento' => '33334444']))
            ->assertUnprocessable();
        $this->assertSame(1, Postulante::count());
        $this->assertSame(1, $quota->refresh()->vacantes_ocupadas);
    }
}
