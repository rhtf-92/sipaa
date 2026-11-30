<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Definir todos los permisos del sistema
        $permissions = [
            // ===== MÓDULO INSTITUCIÓN =====
            'ver_sedes',
            'crear_sedes',
            'editar_sedes',
            'eliminar_sedes',
            'ver_programas',
            'crear_programas',
            'editar_programas',
            'eliminar_programas',
            'ver_planes',
            'crear_planes',
            'editar_planes',
            'eliminar_planes',
            'ver_periodos',
            'crear_periodos',
            'editar_periodos',
            'eliminar_periodos',
            'ver_turnos',
            'crear_turnos',
            'editar_turnos',
            'eliminar_turnos',
            'ver_ambientes',
            'crear_ambientes',
            'editar_ambientes',
            'eliminar_ambientes',

            // ===== MÓDULO PLANIFICACIÓN =====
            'ver_periodos_clases',
            'crear_periodos_clases',
            'editar_periodos_clases',
            'eliminar_periodos_clases',
            'ver_unidades_didacticas',
            'crear_unidades_didacticas',
            'editar_unidades_didacticas',
            'eliminar_unidades_didacticas',
            'ver_docentes',
            'crear_docentes',
            'editar_docentes',
            'eliminar_docentes',
            'ver_horarios',
            'crear_horarios',
            'editar_horarios',
            'eliminar_horarios',

            // ===== MÓDULO ADMISIÓN =====
            'ver_modalidades',
            'crear_modalidades',
            'editar_modalidades',
            'eliminar_modalidades',
            'ver_procesos_admision',
            'crear_procesos_admision',
            'editar_procesos_admision',
            'eliminar_procesos_admision',
            'ver_metas_admision',
            'crear_metas_admision',
            'editar_metas_admision',
            'eliminar_metas_admision',
            'ver_postulantes',
            'crear_postulantes',
            'editar_postulantes',
            'eliminar_postulantes',
            'cambiar_estado_postulante',

            // ===== MÓDULO MATRÍCULA =====
            'ver_estudiantes',
            'crear_estudiantes',
            'editar_estudiantes',
            'eliminar_estudiantes',
            'cambiar_estado_estudiante',
            'convertir_postulante',
            'ver_matriculas',
            'crear_matriculas',
            'editar_matriculas',
            'eliminar_matriculas',
            'cambiar_estado_matricula',
            'gestionar_unidades_matricula',
            'ver_constancias',
            'generar_constancias',
            'anular_constancias',

            // ===== MÓDULO EVALUACIÓN =====
            'ver_evaluaciones',
            'crear_evaluaciones',
            'editar_evaluaciones',
            'eliminar_evaluaciones',
            'ver_notas',
            'registrar_notas',
            'editar_notas',
            'ver_asistencias',
            'registrar_asistencias',
            'editar_asistencias',
            'ver_notas_finales',
            'calcular_notas_finales',
            'cerrar_notas_finales',
            'ver_cierres_periodo',
            'iniciar_cierre_periodo',
            'procesar_cierre_periodo',

            // ===== MÓDULO REPORTES =====
            'ver_reportes_matricula',
            'ver_reportes_admision',
            'ver_reportes_evaluacion',

            // ===== USUARIOS =====
            'ver_usuarios',
            'crear_usuarios',
            'editar_usuarios',
            'eliminar_usuarios',
            'asignar_roles',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ===== CREAR ROLES =====
        $superAdmin = Role::firstOrCreate(['name' => 'Super Administrador']);
        $director = Role::firstOrCreate(['name' => 'Director General']);
        $gestor = Role::firstOrCreate(['name' => 'Gestor Pedagógico']);
        $secretario = Role::firstOrCreate(['name' => 'Secretario Académico']);
        $docente = Role::firstOrCreate(['name' => 'Docente']);
        $estudiante = Role::firstOrCreate(['name' => 'Estudiante']);

        // ===== ASIGNAR PERMISOS =====

        // Super Administrador: TODOS los permisos
        $superAdmin->syncPermissions(Permission::all());

        // Director General: Gestión completa excepto usuarios
        $director->syncPermissions([
            // Institución
            'ver_sedes',
            'crear_sedes',
            'editar_sedes',
            'ver_programas',
            'crear_programas',
            'editar_programas',
            'ver_planes',
            'crear_planes',
            'editar_planes',
            'ver_periodos',
            'crear_periodos',
            'editar_periodos',
            'ver_turnos',
            'crear_turnos',
            'editar_turnos',
            'ver_ambientes',
            'crear_ambientes',
            'editar_ambientes',
            // Planificación
            'ver_periodos_clases',
            'crear_periodos_clases',
            'editar_periodos_clases',
            'ver_unidades_didacticas',
            'crear_unidades_didacticas',
            'editar_unidades_didacticas',
            'ver_docentes',
            'crear_docentes',
            'editar_docentes',
            'ver_horarios',
            'crear_horarios',
            'editar_horarios',
            // Admisión
            'ver_modalidades',
            'crear_modalidades',
            'editar_modalidades',
            'ver_procesos_admision',
            'crear_procesos_admision',
            'editar_procesos_admision',
            'ver_metas_admision',
            'crear_metas_admision',
            'editar_metas_admision',
            'ver_postulantes',
            'cambiar_estado_postulante',
            // Matrícula
            'ver_estudiantes',
            'ver_matriculas',
            'ver_constancias',
            // Evaluación
            'ver_evaluaciones',
            'ver_notas',
            'ver_asistencias',
            'ver_notas_finales',
            'ver_cierres_periodo',
            // Reportes
            'ver_reportes_matricula',
            'ver_reportes_admision',
            'ver_reportes_evaluacion',
            // Usuarios
            'ver_usuarios',
        ]);

        // Gestor Pedagógico: Planificación y académico
        $gestor->syncPermissions([
            'ver_sedes',
            'ver_programas',
            'ver_planes',
            'ver_periodos',
            'ver_turnos',
            'ver_ambientes',
            // Planificación completa
            'ver_periodos_clases',
            'crear_periodos_clases',
            'editar_periodos_clases',
            'ver_unidades_didacticas',
            'crear_unidades_didacticas',
            'editar_unidades_didacticas',
            'ver_docentes',
            'crear_docentes',
            'editar_docentes',
            'ver_horarios',
            'crear_horarios',
            'editar_horarios',
            'eliminar_horarios',
            // Admisión (lectura)
            'ver_modalidades',
            'ver_procesos_admision',
            'ver_metas_admision',
            'ver_postulantes',
            'ver_matriculas',
            // Evaluación completa
            'ver_evaluaciones',
            'crear_evaluaciones',
            'editar_evaluaciones',
            'ver_notas',
            'ver_asistencias',
            'ver_notas_finales',
            'calcular_notas_finales',
            'cerrar_notas_finales',
            'ver_cierres_periodo',
            'iniciar_cierre_periodo',
            'procesar_cierre_periodo',
            // Reportes
            'ver_reportes_evaluacion',
        ]);

        // Secretario Académico: Admisión y Matrícula
        $secretario->syncPermissions([
            'ver_sedes',
            'ver_programas',
            'ver_planes',
            'ver_periodos',
            'ver_turnos',
            'ver_ambientes',
            'ver_periodos_clases',
            'ver_unidades_didacticas',
            'ver_horarios',
            // Admisión completa
            'ver_modalidades',
            'ver_procesos_admision',
            'ver_metas_admision',
            'ver_postulantes',
            'crear_postulantes',
            'editar_postulantes',
            'cambiar_estado_postulante',
            // Matrícula completa
            'ver_estudiantes',
            'crear_estudiantes',
            'editar_estudiantes',
            'cambiar_estado_estudiante',
            'convertir_postulante',
            'ver_matriculas',
            'crear_matriculas',
            'editar_matriculas',
            'cambiar_estado_matricula',
            'gestionar_unidades_matricula',
            'ver_constancias',
            'generar_constancias',
            'anular_constancias',
            // Reportes
            'ver_reportes_matricula',
            'ver_reportes_admision',
        ]);

        // Docente: Evaluación de sus cursos
        $docente->syncPermissions([
            'ver_sedes',
            'ver_programas',
            'ver_planes',
            'ver_periodos',
            'ver_turnos',
            'ver_ambientes',
            'ver_periodos_clases',
            'ver_docentes',
            'ver_horarios',
            'ver_unidades_didacticas',
            // Evaluación
            'ver_evaluaciones',
            'crear_evaluaciones',
            'editar_evaluaciones',
            'ver_notas',
            'registrar_notas',
            'editar_notas',
            'ver_asistencias',
            'registrar_asistencias',
            'editar_asistencias',
            'ver_notas_finales',
            // Estudiantes (lectura)
            'ver_estudiantes',
        ]);

        // Estudiante: Solo lectura de su información
        $estudiante->syncPermissions([
            'ver_sedes',
            'ver_programas',
            'ver_turnos',
            'ver_horarios',
            'ver_notas',
            'ver_asistencias',
            'ver_notas_finales',
        ]);
    }
}
