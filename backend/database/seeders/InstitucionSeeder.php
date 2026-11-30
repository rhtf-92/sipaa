<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Sede;
use App\Models\ProgramaEstudio;
use App\Models\PeriodoLectivo;
use App\Models\PlanEstudio;
use App\Models\Turno;
use App\Models\Ambiente;

class InstitucionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \LogicException('Este seeder contiene datos de demostración.');
        }

        // Crear Sedes
        $sedeCentral = Sede::create([
            'nombre' => 'Sede Central',
            'codigo' => 'SC-001',
            'direccion' => 'Av. Principal 123, Lima',
            'telefono' => '01-1234567',
            'responsable' => 'Juan Pérez',
            'activo' => true,
        ]);

        $sedeFilial = Sede::create([
            'nombre' => 'Sede Callao',
            'codigo' => 'SC-002',
            'direccion' => 'Jr. Los Almendros 456, Callao',
            'telefono' => '01-7654321',
            'responsable' => 'María García',
            'activo' => true,
        ]);

        // Crear Programas de Estudio
        $enfermeria = ProgramaEstudio::create([
            'nombre' => 'Enfermería Técnica',
            'codigo' => 'ENF-001',
            'nivel_formativo' => 'Profesional Técnico',
            'resolucion_autorizacion' => 'R.D. N° 123-2024',
            'activo' => true,
        ]);

        $computacion = ProgramaEstudio::create([
            'nombre' => 'Computación e Informática',
            'codigo' => 'COM-001',
            'nivel_formativo' => 'Profesional Técnico',
            'resolucion_autorizacion' => 'R.D. N° 124-2024',
            'activo' => true,
        ]);

        $contabilidad = ProgramaEstudio::create([
            'nombre' => 'Contabilidad',
            'codigo' => 'CON-001',
            'nivel_formativo' => 'Profesional Técnico',
            'resolucion_autorizacion' => 'R.D. N° 125-2024',
            'activo' => true,
        ]);

        // Crear Periodos Lectivos
        PeriodoLectivo::create([
            'nombre' => '2024',
            'fecha_inicio' => '2024-03-01',
            'fecha_fin' => '2024-12-31',
            'activo' => false,
        ]);

        PeriodoLectivo::create([
            'nombre' => '2025',
            'fecha_inicio' => '2025-03-01',
            'fecha_fin' => '2025-12-31',
            'activo' => true,
        ]);

        // Crear Planes de Estudio
        PlanEstudio::create([
            'programa_estudio_id' => $enfermeria->id,
            'nombre' => 'Plan 2024',
            'codigo' => 'ENF-P2024',
            'creditos_totales' => 120,
            'horas_totales' => 3600,
            'fecha_aprobacion' => '2024-01-15',
            'resolucion' => 'R.D. N° 200-2024',
            'activo' => true,
        ]);

        PlanEstudio::create([
            'programa_estudio_id' => $computacion->id,
            'nombre' => 'Plan 2024',
            'codigo' => 'COM-P2024',
            'creditos_totales' => 120,
            'horas_totales' => 3600,
            'fecha_aprobacion' => '2024-01-15',
            'resolucion' => 'R.D. N° 201-2024',
            'activo' => true,
        ]);

        PlanEstudio::create([
            'programa_estudio_id' => $contabilidad->id,
            'nombre' => 'Plan 2024',
            'codigo' => 'CON-P2024',
            'creditos_totales' => 120,
            'horas_totales' => 3600,
            'fecha_aprobacion' => '2024-01-15',
            'resolucion' => 'R.D. N° 202-2024',
            'activo' => true,
        ]);

        // Crear Turnos
        Turno::create([
            'nombre' => 'Mañana',
            'hora_inicio' => '08:00:00',
            'hora_fin' => '13:00:00',
            'activo' => true,
        ]);

        Turno::create([
            'nombre' => 'Tarde',
            'hora_inicio' => '14:00:00',
            'hora_fin' => '19:00:00',
            'activo' => true,
        ]);

        Turno::create([
            'nombre' => 'Noche',
            'hora_inicio' => '19:00:00',
            'hora_fin' => '22:00:00',
            'activo' => true,
        ]);

        // Crear Ambientes
        Ambiente::create([
            'sede_id' => $sedeCentral->id,
            'nombre' => 'Aula 101',
            'codigo' => 'A-101',
            'tipo' => 'Aula',
            'aforo' => 30,
            'ubicacion' => 'Pabellón A - Piso 1',
            'activo' => true,
        ]);

        Ambiente::create([
            'sede_id' => $sedeCentral->id,
            'nombre' => 'Aula 102',
            'codigo' => 'A-102',
            'tipo' => 'Aula',
            'aforo' => 30,
            'ubicacion' => 'Pabellón A - Piso 1',
            'activo' => true,
        ]);

        Ambiente::create([
            'sede_id' => $sedeCentral->id,
            'nombre' => 'Laboratorio de Cómputo 1',
            'codigo' => 'LAB-COM-1',
            'tipo' => 'Laboratorio',
            'aforo' => 25,
            'ubicacion' => 'Pabellón B - Piso 2',
            'activo' => true,
        ]);

        Ambiente::create([
            'sede_id' => $sedeCentral->id,
            'nombre' => 'Laboratorio de Enfermería',
            'codigo' => 'LAB-ENF-1',
            'tipo' => 'Laboratorio',
            'aforo' => 20,
            'ubicacion' => 'Pabellón C - Piso 1',
            'activo' => true,
        ]);

        Ambiente::create([
            'sede_id' => $sedeFilial->id,
            'nombre' => 'Aula 201',
            'codigo' => 'F-201',
            'tipo' => 'Aula',
            'aforo' => 25,
            'ubicacion' => 'Edificio Principal - Piso 2',
            'activo' => true,
        ]);
    }
}
