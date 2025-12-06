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
        // Modalidades de Admisión (Ordinario, Exonerado, Traslado, etc.)
        Schema::create('modalidades_admision', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('codigo', 20)->unique();
            $table->text('descripcion')->nullable();
            $table->boolean('requiere_examen')->default(true);
            $table->boolean('es_exonerado')->default(false);
            $table->decimal('puntaje_minimo', 5, 2)->default(0);
            $table->integer('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Procesos de Admisión (Eventos de admisión por periodo)
        Schema::create('procesos_admision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_lectivo_id')->constrained('periodos_lectivos')->onDelete('cascade');
            $table->string('nombre', 150);
            $table->string('codigo', 50)->unique();
            $table->date('fecha_inicio_inscripcion');
            $table->date('fecha_fin_inscripcion');
            $table->date('fecha_examen')->nullable();
            $table->date('fecha_publicacion_resultados')->nullable();
            $table->enum('estado', ['Planificado', 'Inscripciones', 'EnExamen', 'Evaluando', 'Publicado', 'Cerrado'])->default('Planificado');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['periodo_lectivo_id', 'estado']);
        });

        // Metas de Admisión (Vacantes por programa, sede y modalidad)
        Schema::create('metas_admision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_admision_id')->constrained('procesos_admision')->onDelete('cascade');
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->onDelete('cascade');
            $table->foreignId('sede_id')->constrained('sedes')->onDelete('cascade');
            $table->foreignId('modalidad_admision_id')->constrained('modalidades_admision')->onDelete('cascade');
            $table->foreignId('turno_id')->constrained('turnos')->onDelete('cascade');
            $table->integer('vacantes')->default(0);
            $table->integer('vacantes_ocupadas')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['proceso_admision_id', 'programa_estudio_id', 'sede_id', 'modalidad_admision_id', 'turno_id'], 'meta_admision_unique');
            $table->index(['proceso_admision_id', 'programa_estudio_id']);
        });

        // Comisión de Admisión
        Schema::create('comisiones_admision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_admision_id')->constrained('procesos_admision')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('cargo', 100); // Presidente, Secretario, Vocal, etc.
            $table->text('responsabilidades')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['proceso_admision_id', 'user_id']);
        });

        // Evaluadores de Admisión
        Schema::create('evaluadores_admision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_admision_id')->constrained('procesos_admision')->onDelete('cascade');
            $table->foreignId('docente_id')->constrained('docentes')->onDelete('cascade');
            $table->string('tipo_evaluacion', 100)->default('Examen'); // Examen, Entrevista, Aptitud
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['proceso_admision_id', 'docente_id', 'tipo_evaluacion'], 'evaluador_tipo_unique');
        });

        // Programación de Admisión (Cronograma de actividades)
        Schema::create('programacion_admision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_admision_id')->constrained('procesos_admision')->onDelete('cascade');
            $table->string('actividad', 200);
            $table->text('descripcion')->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->string('lugar', 255)->nullable();
            $table->string('responsable', 255)->nullable();
            $table->integer('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['proceso_admision_id', 'fecha_inicio']);
        });

        // Postulantes
        Schema::create('postulantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_admision_id')->constrained('procesos_admision')->onDelete('cascade');
            $table->foreignId('programa_estudio_id')->constrained('programas_estudio')->onDelete('cascade');
            $table->foreignId('sede_id')->constrained('sedes')->onDelete('cascade');
            $table->foreignId('modalidad_admision_id')->constrained('modalidades_admision')->onDelete('cascade');
            $table->foreignId('turno_id')->constrained('turnos')->onDelete('cascade');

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
            $table->string('colegio_procedencia', 255)->nullable();
            $table->integer('anio_egreso')->nullable();

            // Estado del postulante
            $table->string('codigo_postulante', 20)->unique();
            $table->enum('canal_registro', ['Web', 'Presencial'])->default('Web');
            $table->enum('estado', ['Inscrito', 'Evaluado', 'Aprobado', 'Desaprobado', 'Ingresante', 'Anulado'])->default('Inscrito');
            $table->decimal('puntaje_examen', 5, 2)->nullable();
            $table->integer('orden_merito')->nullable();
            $table->text('observaciones')->nullable();

            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['proceso_admision_id', 'numero_documento'], 'postulante_documento_unique');
            $table->index(['proceso_admision_id', 'programa_estudio_id', 'estado']);
            $table->index(['codigo_postulante']);
        });

        // Distribución de Evaluación (Asignación de postulantes a aulas)
        Schema::create('distribucion_evaluacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_admision_id')->constrained('procesos_admision')->onDelete('cascade');
            $table->foreignId('postulante_id')->constrained('postulantes')->onDelete('cascade');
            $table->foreignId('ambiente_id')->constrained('ambientes')->onDelete('cascade');
            $table->integer('numero_asiento')->nullable();
            $table->date('fecha_evaluacion');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->boolean('asistio')->nullable();
            $table->timestamps();

            $table->unique(['proceso_admision_id', 'postulante_id'], 'distribucion_postulante_unique');
            $table->index(['proceso_admision_id', 'ambiente_id', 'fecha_evaluacion']);
        });

        // Resultados de Admisión (Detalle de calificaciones)
        Schema::create('resultados_admision', function (Blueprint $table) {
            $table->id();
            $table->foreignId('postulante_id')->constrained('postulantes')->onDelete('cascade');
            $table->string('criterio', 100); // Razonamiento, Conocimientos, Entrevista, etc.
            $table->decimal('puntaje_maximo', 5, 2);
            $table->decimal('puntaje_obtenido', 5, 2);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['postulante_id', 'criterio']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resultados_admision');
        Schema::dropIfExists('distribucion_evaluacion');
        Schema::dropIfExists('postulantes');
        Schema::dropIfExists('programacion_admision');
        Schema::dropIfExists('evaluadores_admision');
        Schema::dropIfExists('comisiones_admision');
        Schema::dropIfExists('metas_admision');
        Schema::dropIfExists('procesos_admision');
        Schema::dropIfExists('modalidades_admision');
    }
};
