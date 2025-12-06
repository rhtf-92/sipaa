<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
                // 1. Primero crear roles y permisos
            RolePermissionSeeder::class,

                // 2. Luego crear usuarios con roles
            UserSeeder::class,

                // 3. Datos de módulos
            InstitucionSeeder::class,
            PlanificacionSeeder::class,
            AdmisionSeeder::class,
            MatriculaSeeder::class,
        ]);

        $this->command->newLine();
        $this->command->info('✓ Base de datos poblada exitosamente.');
        $this->command->info('  Usa las credenciales mostradas arriba para iniciar sesión.');
    }
}
