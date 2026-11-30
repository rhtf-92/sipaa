<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use LogicException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new LogicException('Los datos de demostración requieren un entorno local o de pruebas.');
        }

        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            InstitucionSeeder::class,
            PlanificacionSeeder::class,
            AdmisionSeeder::class,
            MatriculaSeeder::class,
        ]);
    }
}
