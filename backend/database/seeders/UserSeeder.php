<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Usuarios de prueba para cada rol del sistema.
     * Contraseña por defecto: password
     */
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \LogicException('Este seeder contiene datos de demostración.');
        }

        $this->command->info('Creando usuarios de prueba...');

        // ===== SUPER ADMINISTRADOR =====
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@sipaa.local'],
            [
                'name' => 'Carlos Administrador',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->syncRoles(['Super Administrador']);
        $this->command->info('✓ Super Administrador: admin@sipaa.local');

        // ===== DIRECTOR GENERAL =====
        $director = User::firstOrCreate(
            ['email' => 'director@sipaa.local'],
            [
                'name' => 'María Director González',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $director->syncRoles(['Director General']);
        $this->command->info('✓ Director General: director@sipaa.local');

        // ===== GESTOR PEDAGÓGICO =====
        $gestor = User::firstOrCreate(
            ['email' => 'gestor@sipaa.local'],
            [
                'name' => 'Pedro Gestor Ramírez',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $gestor->syncRoles(['Gestor Pedagógico']);
        $this->command->info('✓ Gestor Pedagógico: gestor@sipaa.local');

        // ===== SECRETARIO ACADÉMICO =====
        $secretario = User::firstOrCreate(
            ['email' => 'secretario@sipaa.local'],
            [
                'name' => 'Ana Secretaria López',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $secretario->syncRoles(['Secretario Académico']);
        $this->command->info('✓ Secretario Académico: secretario@sipaa.local');

        // ===== DOCENTES =====
        $docentes = [
            [
                'email' => 'docente1@sipaa.local',
                'name' => 'Prof. Roberto Docente Silva',
            ],
            [
                'email' => 'docente2@sipaa.local',
                'name' => 'Prof. Laura Docente Martínez',
            ],
            [
                'email' => 'docente3@sipaa.local',
                'name' => 'Prof. Juan Docente Torres',
            ],
        ];

        foreach ($docentes as $docenteData) {
            $docente = User::firstOrCreate(
                ['email' => $docenteData['email']],
                [
                    'name' => $docenteData['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $docente->syncRoles(['Docente']);
            $this->command->info("✓ Docente: {$docenteData['email']}");
        }

        // ===== ESTUDIANTES =====
        $estudiantes = [
            [
                'email' => 'estudiante1@sipaa.local',
                'name' => 'Luis Estudiante García',
            ],
            [
                'email' => 'estudiante2@sipaa.local',
                'name' => 'Carmen Estudiante Rodríguez',
            ],
            [
                'email' => 'estudiante3@sipaa.local',
                'name' => 'Miguel Estudiante Sánchez',
            ],
            [
                'email' => 'estudiante4@sipaa.local',
                'name' => 'Sofía Estudiante Vargas',
            ],
            [
                'email' => 'estudiante5@sipaa.local',
                'name' => 'Diego Estudiante Castro',
            ],
        ];

        foreach ($estudiantes as $estudianteData) {
            $estudiante = User::firstOrCreate(
                ['email' => $estudianteData['email']],
                [
                    'name' => $estudianteData['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $estudiante->syncRoles(['Estudiante']);
            $this->command->info("✓ Estudiante: {$estudianteData['email']}");
        }

        $this->command->newLine();
        $this->command->info('=== RESUMEN DE USUARIOS CREADOS ===');
        $this->command->table(
            ['Rol', 'Email', 'Contraseña'],
            [
                ['Super Administrador', 'admin@sipaa.local', 'password'],
                ['Director General', 'director@sipaa.local', 'password'],
                ['Gestor Pedagógico', 'gestor@sipaa.local', 'password'],
                ['Secretario Académico', 'secretario@sipaa.local', 'password'],
                ['Docente', 'docente1@sipaa.local', 'password'],
                ['Docente', 'docente2@sipaa.local', 'password'],
                ['Docente', 'docente3@sipaa.local', 'password'],
                ['Estudiante', 'estudiante1@sipaa.local', 'password'],
                ['Estudiante', 'estudiante2@sipaa.local', 'password'],
                ['Estudiante', 'estudiante3@sipaa.local', 'password'],
                ['Estudiante', 'estudiante4@sipaa.local', 'password'],
                ['Estudiante', 'estudiante5@sipaa.local', 'password'],
            ]
        );
    }
}
