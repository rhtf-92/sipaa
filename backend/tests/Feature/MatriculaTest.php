<?php

namespace Tests\Feature;

use App\Models\DetalleMatricula;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\PeriodoClase;
use App\Models\ProgramaEstudio;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\UnidadDidactica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatriculaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_generar_codigo_matricula()
    {
        $periodo = PeriodoLectivo::factory()->create();
        $codigo = Matricula::generarCodigo($periodo->id, 1);

        $this->assertMatchesRegularExpression('/^MAT\d{10}$/', $codigo);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_crear_matricula_con_detalles()
    {
        $user = User::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $sede = Sede::factory()->create();
        $turno = Turno::factory()->create();
        $periodo = PeriodoLectivo::factory()->create();

        $estudiante = Estudiante::factory()->create([
            'user_id' => $user->id,
            'programa_estudio_id' => $programa->id,
            'sede_id' => $sede->id,
            'turno_id' => $turno->id,
        ]);

        $matricula = Matricula::create([
            'estudiante_id' => $estudiante->id,
            'periodo_lectivo_id' => $periodo->id,
            'turno_id' => $turno->id,
            'codigo_matricula' => Matricula::generarCodigo($periodo->id, $estudiante->id),
            'ciclo' => 1,
            'seccion' => 'A',
            'tipo' => 'Regular',
            'condicion' => 'Nuevo',
            'estado' => 'Matriculado',
            'fecha_matricula' => now(),
        ]);

        $this->assertDatabaseHas('matriculas', [
            'estudiante_id' => $estudiante->id,
            'estado' => 'Matriculado',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function scope_estado_funciona_correctamente()
    {
        $user = User::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $sede = Sede::factory()->create();
        $turno = Turno::factory()->create();
        $periodo = PeriodoLectivo::factory()->create();

        $estudiante = Estudiante::factory()->create([
            'user_id' => $user->id,
            'programa_estudio_id' => $programa->id,
            'sede_id' => $sede->id,
            'turno_id' => $turno->id,
        ]);

        Matricula::factory()->create([
            'estudiante_id' => $estudiante->id,
            'periodo_lectivo_id' => $periodo->id,
            'turno_id' => $turno->id,
            'estado' => 'Matriculado',
        ]);

        Matricula::factory()->create([
            'estudiante_id' => $estudiante->id,
            'periodo_lectivo_id' => PeriodoLectivo::factory()->create()->id,
            'turno_id' => $turno->id,
            'estado' => 'Anulado',
        ]);

        $matriculados = Matricula::estado('Matriculado')->count();

        $this->assertEquals(1, $matriculados);
    }
}
