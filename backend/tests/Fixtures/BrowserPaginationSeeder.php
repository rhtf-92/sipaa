<?php

namespace Tests\Fixtures;

use App\Models\ProgramaEstudio;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class BrowserPaginationSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('testing'), 403);
        ProgramaEstudio::factory()->count(105)->sequence(fn (Sequence $sequence) => [
            'codigo' => sprintf('PILOTO-%03d', $sequence->index + 1),
            'nombre' => sprintf('Programa de catálogo %03d', $sequence->index + 1),
        ])->create();
    }
}
