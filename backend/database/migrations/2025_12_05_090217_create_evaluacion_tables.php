<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Capacidades/Competencias de una Unidad Didáctica
        Schema::create('capacidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->string('nombre', 255);
            $table->string('codigo', 50);
            $table->text('descripcion')->nullable();
            $table->integer('peso')->default(100); // Porcentaje del total (suma = 100%)
            $table->integer('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['unidad_didactica_id', 'codigo']);
            $table->index(['unidad_didactica_id', 'activo']);
        });

        // Indicadores de Logro de una Capacidad
        Schema::create('indicadores_logro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('capacidad_id')->constrained('capacidades')->onDelete('cascade');
            $table->string('nombre', 255);
            $table->string('codigo', 50);
            $table->text('descripcion')->nullable();
            $table->integer('peso')->default(100); // Porcentaje dentro de la capacidad
            $table->integer('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['capacidad_id', 'codigo']);
        });

        // Evaluaciones (Exámenes, Trabajos, Prácticas)
        Schema::create('evaluaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_clase_id')->constrained('periodos_clases')->onDelete('cascade');
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->foreignId('capacidad_id')->nullable()->constrained('capacidades')->onDelete('set null');
            $table->foreignId('docente_id')->constrained('docentes')->onDelete('cascade');
            $table->string('nombre', 255);
            $table->string('codigo', 50);
            $table->enum('tipo', ['Examen', 'Practica', 'Trabajo', 'Exposicion', 'Proyecto', 'Otro'])->default('Examen');
            $table->date('fecha_programada');
            $table->date('fecha_cierre')->nullable();
            $table->decimal('nota_maxima', 4, 2)->default(20.00);
            $table->decimal('peso', 5, 2)->default(100.00); // Porcentaje de la nota final
            $table->text('descripcion')->nullable();
            $table->enum('estado', ['Programada', 'EnCurso', 'Cerrada', 'Anulada'])->default('Programada');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['periodo_clase_id', 'unidad_didactica_id']);
            $table->index(['docente_id', 'estado']);
        });

        // Notas de Estudiantes por Evaluación
        Schema::create('notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluaciones')->onDelete('cascade');
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->foreignId('matricula_id')->constrained('matriculas')->onDelete('cascade');
            $table->decimal('nota', 4, 2)->nullable();
            $table->text('observaciones')->nullable();
            $table->enum('estado', ['Pendiente', 'Registrada', 'Justificada', 'Recuperada'])->default('Pendiente');
            $table->foreignId('registrado_por')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('fecha_registro')->nullable();
            $table->timestamps();

            $table->unique(['evaluacion_id', 'estudiante_id']);
            $table->index(['estudiante_id', 'estado']);
            $table->index(['matricula_id']);
        });

        // Asistencias
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('horario_academico_id')->constrained('horarios_academicos')->onDelete('cascade');
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->foreignId('matricula_id')->constrained('matriculas')->onDelete('cascade');
            $table->date('fecha');
            $table->enum('estado', ['Presente', 'Ausente', 'Tardanza', 'Justificado'])->default('Presente');
            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['horario_academico_id', 'estudiante_id', 'fecha']);
            $table->index(['estudiante_id', 'fecha']);
            $table->index(['matricula_id', 'estado']);
        });

        // Promedios de Capacidades (Pre-calculados para rendimiento)
        Schema::create('promedios_capacidad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->onDelete('cascade');
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->foreignId('capacidad_id')->constrained('capacidades')->onDelete('cascade');
            $table->decimal('promedio', 4, 2)->nullable();
            $table->integer('evaluaciones_rendidas')->default(0);
            $table->integer('evaluaciones_totales')->default(0);
            $table->timestamps();

            $table->unique(['matricula_id', 'capacidad_id']);
        });

        // Notas Finales por Unidad Didáctica
        Schema::create('notas_finales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->onDelete('cascade');
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->foreignId('periodo_clase_id')->constrained('periodos_clases')->onDelete('cascade');
            $table->decimal('nota_capacidades', 4, 2)->nullable(); // Promedio de capacidades
            $table->decimal('nota_asistencia', 4, 2)->nullable(); // Porcentaje de asistencia
            $table->decimal('nota_final', 4, 2)->nullable();
            $table->enum('situacion', ['Pendiente', 'Aprobado', 'Desaprobado', 'Recuperacion', 'Retirado'])->default('Pendiente');
            $table->integer('creditos_obtenidos')->default(0);
            $table->text('observaciones')->nullable();
            $table->boolean('cerrado')->default(false);
            $table->timestamp('fecha_cierre')->nullable();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['matricula_id', 'unidad_didactica_id', 'periodo_clase_id']);
            $table->index(['periodo_clase_id', 'situacion']);
        });

        // Cierre de Periodo Académico
        Schema::create('cierres_periodo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_clase_id')->constrained('periodos_clases')->onDelete('cascade');
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->onDelete('cascade');
            $table->integer('ciclo');
            $table->string('seccion', 10)->default('A');
            $table->date('fecha_cierre');
            $table->integer('total_estudiantes')->default(0);
            $table->integer('aprobados')->default(0);
            $table->integer('desaprobados')->default(0);
            $table->integer('retirados')->default(0);
            $table->decimal('promedio_general', 4, 2)->nullable();
            $table->text('observaciones')->nullable();
            $table->enum('estado', ['Pendiente', 'EnProceso', 'Cerrado', 'Anulado'])->default('Pendiente');
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['periodo_clase_id', 'programa_estudio_id', 'ciclo', 'seccion']);
        });

        // Actas de Evaluación (Documento final de notas)
        Schema::create('actas_evaluacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cierre_periodo_id')->constrained('cierres_periodo')->onDelete('cascade');
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->foreignId('docente_id')->constrained('docentes')->onDelete('cascade');
            $table->string('numero_acta', 50)->unique();
            $table->date('fecha_generacion');
            $table->integer('total_matriculados')->default(0);
            $table->integer('aprobados')->default(0);
            $table->integer('desaprobados')->default(0);
            $table->decimal('promedio', 4, 2)->nullable();
            $table->text('contenido_json')->nullable(); // JSON con detalle de notas
            $table->string('archivo_pdf', 500)->nullable();
            $table->enum('estado', ['Borrador', 'Generada', 'Firmada', 'Anulada'])->default('Borrador');
            $table->timestamps();

            $table->index(['cierre_periodo_id', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('actas_evaluacion');
        Schema::dropIfExists('cierres_periodo');
        Schema::dropIfExists('notas_finales');
        Schema::dropIfExists('promedios_capacidad');
        Schema::dropIfExists('asistencias');
        Schema::dropIfExists('notas');
        Schema::dropIfExists('evaluaciones');
        Schema::dropIfExists('indicadores_logro');
        Schema::dropIfExists('capacidades');
    }
};
