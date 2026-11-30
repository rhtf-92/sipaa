<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\Postulante;
use App\Models\ProgramaEstudio;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EstudianteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_generar_codigo_estudiante()
    {
        $programa = ProgramaEstudio::factory()->create(['codigo' => 'COM']);

        $codigo = Estudiante::generarCodigo(now()->year, $programa->id);

        $this->assertMatchesRegularExpression('/^'.now()->year.sprintf('%02d', $programa->id).'\d{4}$/', $codigo);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_crear_estudiante()
    {
        $user = User::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $sede = Sede::factory()->create();
        $turno = Turno::factory()->create();

        $estudiante = Estudiante::create([
            'user_id' => $user->id,
            'programa_estudio_id' => $programa->id,
            'sede_id' => $sede->id,
            'turno_id' => $turno->id,
            'codigo' => Estudiante::generarCodigo(now()->year, $programa->id),
            'tipo_documento' => 'DNI',
            'numero_documento' => '12345678',
            'apellido_paterno' => 'García',
            'apellido_materno' => 'López',
            'nombres' => 'Juan Carlos',
            'sexo' => 'M',
            'fecha_nacimiento' => '2000-01-15',
            'email' => 'juan@test.com',
            'telefono' => '999888777',
            'ciclo_actual' => 1,
            'fecha_ingreso' => now(),
            'anio_ingreso' => now()->year,
            'estado' => 'Activo',
        ]);

        $this->assertDatabaseHas('estudiantes', [
            'numero_documento' => '12345678',
            'estado' => 'Activo',
        ]);

        $this->assertEquals('García López, Juan Carlos', $estudiante->nombre_completo);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function scope_activo_funciona_correctamente()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $sede = Sede::factory()->create();
        $turno = Turno::factory()->create();

        Estudiante::factory()->create([
            'user_id' => $user1->id,
            'programa_estudio_id' => $programa->id,
            'sede_id' => $sede->id,
            'turno_id' => $turno->id,
            'estado' => 'Activo',
        ]);

        Estudiante::factory()->create([
            'user_id' => $user2->id,
            'programa_estudio_id' => $programa->id,
            'sede_id' => $sede->id,
            'turno_id' => $turno->id,
            'estado' => 'Retirado',
        ]);

        $activos = Estudiante::activo()->count();

        $this->assertEquals(1, $activos);
    }
}
