<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Turno>
 */
class TurnoFactory extends Factory
{
    public function definition(): array
    {
        $turno = fake()->randomElement(['Mañana', 'Tarde', 'Noche']);
        return [
            'codigo' => strtoupper(substr($turno, 0, 1)),
            'nombre' => $turno,
            'hora_inicio' => $turno === 'Mañana' ? '07:00' : ($turno === 'Tarde' ? '13:00' : '18:00'),
            'hora_fin' => $turno === 'Mañana' ? '12:30' : ($turno === 'Tarde' ? '18:30' : '22:00'),
            'activo' => true,
        ];
    }
}
