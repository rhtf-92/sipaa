<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\ModalidadAdmision;
use App\Models\Sede;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ApiAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_non_public_data_routes_declare_a_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $permissions = Permission::pluck('name')->all();
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (!str_starts_with($uri, 'api/')
                || in_array($uri, ['api/login', 'api/logout', 'api/me', 'api/user'], true)
                || (str_starts_with($uri, 'api/public/') && !str_ends_with($uri, '/buscar'))) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            $claims = array_values(array_filter($middleware, fn ($item) => is_string($item) && str_starts_with($item, 'can:')));
            $this->assertContains('auth:sanctum', $middleware, $uri);
            $this->assertNotEmpty($claims, $uri);
            foreach ($claims as $claim) {
                $this->assertContains(substr($claim, 4), $permissions, $uri);
            }
        }
    }

    public function test_permissions_public_privacy_and_model_binding(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $record = ModalidadAdmision::factory()->create();
        $this->getJson('/api/admision/modalidades')->assertUnauthorized();
        $this->getJson('/api/public/admision/postulantes/buscar?documento=12345678')->assertUnauthorized();

        $student = User::factory()->create()->assignRole('Estudiante');
        $this->actingAs($student, 'web')->getJson('/api/admision/modalidades')->assertForbidden();
        $this->getJson('/api/reportes/matricula/resumen')->assertForbidden();

        Auth::forgetGuards();
        $admin = User::factory()->create()->assignRole('Super Administrador');
        $this->actingAs($admin, 'web')->getJson('/api/admision/modalidades/'.$record->id)->assertOk()
            ->assertJsonPath('data.id', $record->id);
        $this->putJson('/api/admision/modalidades/'.$record->id, [
            'codigo' => $record->codigo, 'nombre' => 'Nombre actualizado',
        ])->assertOk()->assertJsonPath('data.nombre', 'Nombre actualizado');
        $this->getJson('/api/admision/modalidades/99999999')->assertNotFound();
        $this->getJson('/api/admision/modalidades?per_page=1000')->assertUnprocessable();
    }

    public function test_restricted_roles_cannot_read_unassigned_students(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $teacher = User::factory()->create()->assignRole('Docente');
        $student = Estudiante::factory()->create(['sede_id' => Sede::factory()->create()->id]);
        $this->actingAs($teacher, 'web')->getJson('/api/matricula/estudiantes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/matricula/estudiantes/'.$student->id)->assertNotFound();
    }

    public function test_token_can_be_used_and_revoked(): void
    {
        $user = User::factory()->create();
        $login = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.id', $user->id);
        $token = $login->json('token');
        $this->assertNotNull($user->tokens()->firstOrFail()->expires_at);
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('user.id', $user->id);
        Auth::forgetGuards();
        $this->postJson('/api/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_expired_bearer_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('expired-test', ['*'], now()->subMinute());

        $this->withToken($token->plainTextToken)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_login_is_rate_limited_and_invalid_fields_return_validation_errors(): void
    {
        $this->postJson('/api/login', ['email' => ['invalid'], 'password' => 'password'])->assertUnprocessable();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => 'unknown@fixture.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'unknown@fixture.test', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_creator_cannot_assign_an_administrator_role_without_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $manager = User::factory()->create()->givePermissionTo('crear_usuarios');
        $this->actingAs($manager, 'web')->postJson('/api/usuarios', [
            'name' => 'Unauthorized', 'email' => 'unauthorized@fixture.test',
            'password' => 'Another-password!', 'password_confirmation' => 'Another-password!',
            'role' => 'Super Administrador',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@fixture.test']);
    }
}
