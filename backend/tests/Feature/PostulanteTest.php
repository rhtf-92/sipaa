<?php

namespace Tests\Feature;

use App\Models\ModalidadAdmision;
use App\Models\Postulante;
use App\Models\ProcesoAdmision;
use App\Models\ProgramaEstudio;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PostulanteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_generar_codigo_postulante()
    {
        $proceso = ProcesoAdmision::factory()->create(['codigo' => 'ADM-2025-I']);

        $codigo = Postulante::generarCodigo($proceso->id);

        $this->assertMatchesRegularExpression('/^'.$proceso->fecha_inicio_inscripcion->year.'\d{5}$/', $codigo);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_crear_postulante()
    {
        $proceso = ProcesoAdmision::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $modalidad = ModalidadAdmision::factory()->create();

        $postulante = Postulante::create([
            'proceso_admision_id' => $proceso->id,
            'programa_estudio_id' => $programa->id,
            'modalidad_admision_id' => $modalidad->id,
            'sede_id' => Sede::factory()->create()->id,
            'turno_id' => Turno::factory()->create()->id,
            'codigo_postulante' => Postulante::generarCodigo($proceso->id),
            'tipo_documento' => 'DNI',
            'numero_documento' => '87654321',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => 'Martínez',
            'nombres' => 'María Elena',
            'sexo' => 'F',
            'fecha_nacimiento' => '2002-05-20',
            'email' => 'maria@test.com',
            'telefono' => '988777666',
            'canal_inscripcion' => 'Web',
            'estado' => 'Inscrito',
        ]);

        $this->assertDatabaseHas('postulantes', [
            'numero_documento' => '87654321',
            'estado' => 'Inscrito',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function puede_cambiar_estado_a_ingresante()
    {
        $proceso = ProcesoAdmision::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $modalidad = ModalidadAdmision::factory()->create();

        $postulante = Postulante::factory()->create([
            'proceso_admision_id' => $proceso->id,
            'programa_estudio_id' => $programa->id,
            'modalidad_admision_id' => $modalidad->id,
            'estado' => 'Aprobado',
        ]);

        $postulante->update(['estado' => 'Ingresante']);

        $this->assertEquals('Ingresante', $postulante->fresh()->estado);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function scope_ingresantes_funciona()
    {
        $proceso = ProcesoAdmision::factory()->create();
        $programa = ProgramaEstudio::factory()->create();
        $modalidad = ModalidadAdmision::factory()->create();

        Postulante::factory()->count(2)->create([
            'proceso_admision_id' => $proceso->id,
            'programa_estudio_id' => $programa->id,
            'modalidad_admision_id' => $modalidad->id,
            'estado' => 'Ingresante',
        ]);

        Postulante::factory()->create([
            'proceso_admision_id' => $proceso->id,
            'programa_estudio_id' => $programa->id,
            'modalidad_admision_id' => $modalidad->id,
            'estado' => 'Inscrito',
        ]);

        $ingresantes = Postulante::ingresantes()->count();

        $this->assertEquals(2, $ingresantes);
    }
}
