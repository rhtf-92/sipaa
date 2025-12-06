<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Sedes (Locales)
        Schema::create('sedes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo')->unique();
            $table->string('direccion')->nullable();
            $table->string('telefono')->nullable();
            $table->string('responsable')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Programas de Estudio (Carreras)
        Schema::create('programas_estudio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo')->unique();
            $table->string('nivel_formativo')->default('Profesional Técnico');
            $table->string('resolucion_autorizacion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 3. Periodos Lectivos (Años Académicos)
        Schema::create('periodos_lectivos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });

        // 4. Planes de Estudio (Mallas Curriculares)
        Schema::create('planes_estudio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->onDelete('cascade');
            $table->string('nombre');
            $table->string('codigo')->nullable();
            $table->integer('creditos_totales');
            $table->integer('horas_totales');
            $table->date('fecha_aprobacion')->nullable();
            $table->string('resolucion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 5. Turnos
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 6. Ambientes (Aulas, Laboratorios)
        Schema::create('ambientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sede_id')->constrained('sedes')->onDelete('cascade');
            $table->string('nombre');
            $table->string('codigo')->nullable();
            $table->string('tipo')->default('Aula');
            $table->integer('aforo')->default(30);
            $table->string('ubicacion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ambientes');
        Schema::dropIfExists('turnos');
        Schema::dropIfExists('planes_estudio');
        Schema::dropIfExists('periodos_lectivos');
        Schema::dropIfExists('programas_estudio');
        Schema::dropIfExists('sedes');
    }
};
