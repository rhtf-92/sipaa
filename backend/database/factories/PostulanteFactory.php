<?php

namespace Database\Factories;

use App\Models\ModalidadAdmision;
use App\Models\ProcesoAdmision;
use App\Models\ProgramaEstudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Postulante>
 */
class PostulanteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'proceso_admision_id' => ProcesoAdmision::factory(),
            'programa_estudio_id' => ProgramaEstudio::factory(),
            'modalidad_admision_id' => ModalidadAdmision::factory(),
            'codigo_postulante' => 'POST-' . date('Y') . '-' . str_pad(fake()->unique()->randomNumber(5), 5, '0', STR_PAD_LEFT),
            'tipo_documento' => 'DNI',
            'numero_documento' => fake()->unique()->numerify('########'),
            'apellido_paterno' => fake()->lastName(),
            'apellido_materno' => fake()->lastName(),
            'nombres' => fake()->firstName() . ' ' . fake()->firstName(),
            'sexo' => fake()->randomElement(['M', 'F']),
            'fecha_nacimiento' => fake()->dateTimeBetween('-25 years', '-16 years'),
            'email' => fake()->unique()->safeEmail(),
            'celular' => fake()->numerify('9########'),
            'canal_inscripcion' => fake()->randomElement(['Web', 'Presencial']),
            'estado' => 'Inscrito',
        ];
    }
}
