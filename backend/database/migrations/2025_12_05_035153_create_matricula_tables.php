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
        // Estudiantes (Ingresantes convertidos o registrados directamente)
        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->onDelete('cascade');
            $table->foreignId('sede_id')->constrained('sedes')->onDelete('cascade');
            $table->foreignId('turno_id')->constrained('turnos')->onDelete('cascade');
            $table->foreignId('postulante_id')->nullable()->constrained('postulantes')->onDelete('set null');

            // Código único del estudiante
            $table->string('codigo', 20)->unique();

            // Datos personales
            $table->string('numero_documento', 20);
            $table->string('tipo_documento', 20)->default('DNI');
            $table->string('apellido_paterno', 100);
            $table->string('apellido_materno', 100);
            $table->string('nombres', 150);
            $table->date('fecha_nacimiento');
            $table->enum('sexo', ['M', 'F']);
            $table->string('email', 255);
            $table->string('telefono', 20)->nullable();
            $table->string('direccion', 500)->nullable();
            $table->string('distrito', 100)->nullable();
            $table->string('provincia', 100)->nullable();
            $table->string('departamento', 100)->nullable();

            // Datos académicos
            $table->integer('ciclo_actual')->default(1);
            $table->string('seccion', 10)->default('A');
            $table->date('fecha_ingreso');
            $table->integer('anio_ingreso');

            // Estado del estudiante
            $table->enum('estado', ['Activo', 'Egresado', 'Retirado', 'Licencia', 'Trasladado'])->default('Activo');
            $table->text('observaciones')->nullable();

            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['numero_documento', 'programa_estudio_id']);
            $table->index(['programa_estudio_id', 'ciclo_actual', 'estado']);
            $table->index(['codigo']);
        });

        // Matrículas (Registro por periodo lectivo)
        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->foreignId('periodo_lectivo_id')->constrained('periodos_lectivos')->onDelete('cascade');
            $table->foreignId('periodo_clase_id')->nullable()->constrained('periodos_clases')->onDelete('set null');
            $table->foreignId('turno_id')->constrained('turnos')->onDelete('cascade');

            // Datos de matrícula
            $table->string('codigo_matricula', 30)->unique();
            $table->integer('ciclo');
            $table->string('seccion', 10)->default('A');
            $table->date('fecha_matricula');
            $table->enum('tipo', ['Regular', 'Extemporanea', 'Reingreso', 'Traslado'])->default('Regular');
            $table->enum('condicion', ['Nuevo', 'Promovido', 'Repitente', 'Reingresante'])->default('Nuevo');

            // Estado de la matrícula
            $table->enum('estado', ['Pendiente', 'Matriculado', 'Anulado', 'Reservado'])->default('Pendiente');
            $table->text('observaciones')->nullable();

            // Datos de pago (opcional)
            $table->decimal('monto_matricula', 10, 2)->default(0);
            $table->boolean('pago_verificado')->default(false);
            $table->string('numero_comprobante', 50)->nullable();

            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['estudiante_id', 'periodo_lectivo_id']);
            $table->index(['periodo_lectivo_id', 'estado']);
        });

        // Detalle de Matrícula (Unidades didácticas matriculadas)
        Schema::create('detalle_matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->onDelete('cascade');
            $table->foreignId('unidad_didactica_id')->constrained('unidades_didacticas')->onDelete('cascade');
            $table->foreignId('horario_academico_id')->nullable()->constrained('horarios_academicos')->onDelete('set null');

            $table->integer('numero_vez')->default(1); // Número de veces que lleva el curso
            $table->enum('estado', ['Matriculado', 'Retirado', 'Aprobado', 'Desaprobado'])->default('Matriculado');
            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->unique(['matricula_id', 'unidad_didactica_id']);
        });

        // Historial de Cambios de Estado del Estudiante
        Schema::create('historial_estudiante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->string('estado_anterior', 50);
            $table->string('estado_nuevo', 50);
            $table->string('motivo', 255)->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); // Usuario que hizo el cambio
            $table->timestamps();

            $table->index(['estudiante_id', 'created_at']);
        });

        // Constancias (Documentos generados)
        Schema::create('constancias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->foreignId('matricula_id')->nullable()->constrained('matriculas')->onDelete('set null');
            $table->string('tipo', 100); // Constancia de Matrícula, Constancia de Estudios, Ficha de Matrícula, etc.
            $table->string('codigo', 50)->unique();
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento')->nullable();
            $table->text('contenido')->nullable();
            $table->string('archivo_pdf', 500)->nullable();
            $table->foreignId('emitido_por')->nullable()->constrained('users')->onDelete('set null');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['estudiante_id', 'tipo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('constancias');
        Schema::dropIfExists('historial_estudiante');
        Schema::dropIfExists('detalle_matriculas');
        Schema::dropIfExists('matriculas');
        Schema::dropIfExists('estudiantes');
    }
};
