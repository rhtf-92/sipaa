<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ModalidadAdmision>
 */
class ModalidadAdmisionFactory extends Factory
{
    public function definition(): array
    {
        $modalidades = [
            ['codigo' => 'ORD', 'nombre' => 'Ordinario'],
            ['codigo' => 'EPT', 'nombre' => 'Exonerado Primeros Puestos'],
            ['codigo' => 'DEP', 'nombre' => 'Deportista Calificado'],
        ];
        $modalidad = fake()->randomElement($modalidades);

        return [
            'codigo' => $modalidad['codigo'] . fake()->unique()->randomNumber(2),
            'nombre' => $modalidad['nombre'],
            'descripcion' => 'Modalidad de ' . $modalidad['nombre'],
            'requiere_examen' => $modalidad['codigo'] === 'ORD',
            'activo' => true,
        ];
    }
}
