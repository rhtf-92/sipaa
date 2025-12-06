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
        // Periodos de Clases (Semestres, Bimestres, etc. dentro de un periodo lectivo)
        Schema::create('periodos_clases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_lectivo_id')->constrained('periodos_lectivos')->onDelete('cascade');
            $table->string('nombre', 100); // Ej: "Semestre I", "Bimestre 1"
            $table->string('codigo', 50)->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('numero_orden')->default(1); // Orden dentro del periodo lectivo
            $table->boolean('activo')->default(true);
            $table->timestamps();
            
            $table->index(['periodo_lectivo_id', 'activo']);
        });

        // Unidades Didácticas (Cursos/Asignaturas de un Plan de Estudio)
        Schema::create('unidades_didacticas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_estudio_id')->constrained('planes_estudio')->onDelete('cascade');
            $table->string('nombre', 255);
            $table->string('codigo', 50)->unique();
            $table->integer('creditos')->default(0);
            $table->integer('horas_teoria')->default(0);
            $table->integer('horas_practica')->default(0);
            $table->integer('ciclo')->default(1); // Semestre/Ciclo al que pertenece
            $table->string('tipo', 50)->default('Obligatorio'); // Obligatorio, Electivo
            $table->boolean('activo')->default(true);
            $table->timestamps();
            
            $table->index(['plan_estudio_id', 'ciclo']);
        });

        // Docentes (Usuarios con rol docente, campos adicionales)
        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('codigo', 50)->unique();
            $table->string('especialidad', 255)->nullable();
            $table->string('grado_academico', 100)->nullable(); // Bachiller, Magister, Doctor
            $table->string('condicion', 50)->default('Contratado'); // Nombrado, Contratado
            $table->boolean('activo')->default(true);
            $table->timestamps();
            
            $table->index('user_id');
        });

        // Horarios Académicos (Asignación de docente, ambiente, unidad didáctica)
        Schema::create('horarios_academicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_clase_id')->constrained('periodos_clases')->onDelete('cascade');
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->foreignId('docente_id')->constrained('docentes')->onDelete('cascade');
            $table->foreignId('ambiente_id')->constrained('ambientes')->onDelete('cascade');
            $table->foreignId('turno_id')->constrained('turnos')->onDelete('cascade');
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->onDelete('cascade');
            $table->integer('ciclo'); // Ciclo/Semestre de los estudiantes
            $table->string('seccion', 10)->default('A'); // A, B, C...
            $table->enum('dia_semana', ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo']);
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->integer('capacidad_maxima')->default(30);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            
            // Índices para consultas frecuentes
            $table->index(['periodo_clase_id', 'dia_semana']);
            $table->index(['docente_id', 'dia_semana']);
            $table->index(['ambiente_id', 'dia_semana', 'hora_inicio']);
            $table->index(['programa_estudio_id', 'ciclo', 'seccion']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horarios_academicos');
        Schema::dropIfExists('docentes');
        Schema::dropIfExists('unidades_didacticas');
        Schema::dropIfExists('periodos_clases');
    }
};
