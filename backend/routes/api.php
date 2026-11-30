<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\Institucion\SedeController;
use App\Http\Controllers\Api\Institucion\ProgramaEstudioController;
use App\Http\Controllers\Api\Institucion\PlanEstudioController;
use App\Http\Controllers\Api\Institucion\PeriodoLectivoController;
use App\Http\Controllers\Api\Institucion\TurnoController;
use App\Http\Controllers\Api\Institucion\AmbienteController;
use App\Http\Controllers\Api\Planificacion\PeriodoClaseController;
use App\Http\Controllers\Api\Planificacion\UnidadDidacticaController;
use App\Http\Controllers\Api\Planificacion\DocenteController;
use App\Http\Controllers\Api\Planificacion\HorarioAcademicoController;
use App\Http\Controllers\Api\Admision\ModalidadAdmisionController;
use App\Http\Controllers\Api\Admision\ProcesoAdmisionController;
use App\Http\Controllers\Api\Admision\MetaAdmisionController;
use App\Http\Controllers\Api\Admision\PostulanteController;
use App\Http\Controllers\Api\Matricula\EstudianteController;
use App\Http\Controllers\Api\Matricula\MatriculaController;
use App\Http\Controllers\Api\Matricula\ConstanciaController;
use App\Http\Controllers\Api\Evaluacion\EvaluacionController;
use App\Http\Controllers\Api\Evaluacion\NotaController;
use App\Http\Controllers\Api\Evaluacion\AsistenciaController;
use App\Http\Controllers\Api\Evaluacion\NotaFinalController;
use App\Http\Controllers\Api\Evaluacion\CierrePeriodoController;
use App\Http\Controllers\Api\Reportes\ReporteMatriculaController;
use App\Http\Controllers\Api\Reportes\ReporteAdmisionController;
use App\Http\Controllers\Api\Reportes\ReporteEvaluacionController;

/*
|--------------------------------------------------------------------------
| API Routes - SIPAA
|--------------------------------------------------------------------------
*/

Route::pattern('usuario', '[0-9]+');
Route::pattern('role', '[0-9]+');

$resource = static function (
    string $uri,
    string $controller,
    string $permission,
    ?string $parameter = null,
    array $actions = [],
    array $overrides = [],
): void {
    $route = Route::apiResource($uri, $controller);
    if ($parameter !== null) {
        $route->parameters([$uri => $parameter]);
    }
    if ($actions !== []) {
        $route->only($actions);
    }
    foreach (['index', 'show', 'store', 'update', 'destroy'] as $action) {
        $operation = match ($action) {
            'index', 'show' => 'ver',
            'store' => 'crear',
            'update' => 'editar',
            'destroy' => 'eliminar',
        };
        $route->middlewareFor($action, 'can:'.($overrides[$action] ?? "{$operation}_{$permission}"));
    }
};

// Rutas de Autenticación (Públicas)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// Rutas de Autenticación (Protegidas)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', [AuthController::class, 'me']);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Usuarios y Roles (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () use ($resource) {
    // Usuarios
    Route::get('usuarios/estadisticas', [UserController::class, 'statistics'])->middleware('can:ver_usuarios')->name('usuarios.estadisticas');
    Route::patch('usuarios/{usuario}/rol', [UserController::class, 'assignRole'])->middleware('can:asignar_roles')->name('usuarios.assignRole');
    Route::delete('usuarios/{usuario}/rol', [UserController::class, 'revokeRole'])->middleware('can:asignar_roles')->name('usuarios.revokeRole');
    $resource('usuarios', UserController::class, 'usuarios', 'usuario');

    // Roles
    Route::get('roles/{role}/permisos', [RoleController::class, 'permissions'])->middleware('can:ver_usuarios')->name('roles.permisos');
    Route::put('roles/{role}/permisos', [RoleController::class, 'syncPermissions'])->middleware('can:asignar_roles')->name('roles.syncPermisos');
    Route::get('roles/{role}/usuarios', [RoleController::class, 'users'])->middleware('can:ver_usuarios')->name('roles.usuarios');
    $resource('roles', RoleController::class, 'roles', overrides: ['index' => 'ver_usuarios', 'show' => 'ver_usuarios', 'store' => 'asignar_roles', 'update' => 'asignar_roles', 'destroy' => 'asignar_roles']);

    // Permisos
    Route::get('permisos', [PermissionController::class, 'index'])->middleware('can:ver_usuarios')->name('permisos.index');
    Route::get('permisos/por-modulo', [PermissionController::class, 'byModule'])->middleware('can:ver_usuarios')->name('permisos.porModulo');
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Institución (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'academic'])->prefix('institucion')->group(function () use ($resource) {
    $resource('sedes', SedeController::class, 'sedes');
    Route::get('sedes/{sede}/ambientes', [SedeController::class, 'ambientes'])->middleware('can:ver_ambientes')->name('sedes.ambientes');
    $resource('programas', ProgramaEstudioController::class, 'programas');
    $resource('planes', PlanEstudioController::class, 'planes', 'plan');
    Route::get('periodos/actual', [PeriodoLectivoController::class, 'actual'])->middleware('can:ver_periodos')->name('periodos.actual');
    $resource('periodos', PeriodoLectivoController::class, 'periodos');
    $resource('turnos', TurnoController::class, 'turnos');
    Route::get('ambientes/tipos', [AmbienteController::class, 'tipos'])->middleware('can:ver_ambientes')->name('ambientes.tipos');
    $resource('ambientes', AmbienteController::class, 'ambientes');
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Planificación Académica (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'academic'])->prefix('planificacion')->group(function () use ($resource) {
    $resource('periodos-clases', PeriodoClaseController::class, 'periodos_clases', 'periodo_clase');
    $resource('unidades-didacticas', UnidadDidacticaController::class, 'unidades_didacticas', 'unidad_didactica');
    Route::get('docentes/{docente}/horarios', [DocenteController::class, 'horarios'])->middleware(['can:ver_docentes', 'can:ver_horarios'])->name('docentes.horarios');
    Route::get('docentes/cuentas', [DocenteController::class, 'cuentas'])->middleware('can:ver_docentes')->name('docentes.cuentas');
    $resource('docentes', DocenteController::class, 'docentes');
    Route::get('horarios/dias-semana', [HorarioAcademicoController::class, 'diasSemana'])->middleware('can:ver_horarios')->name('horarios.diasSemana');
    Route::get('horarios/por-programa-ciclo', [HorarioAcademicoController::class, 'porProgramaCiclo'])->middleware('can:ver_horarios')->name('horarios.porProgramaCiclo');
    $resource('horarios', HorarioAcademicoController::class, 'horarios', 'horario_academico');
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Admisión (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'academic'])->prefix('admision')->group(function () use ($resource) {
    $resource('modalidades', ModalidadAdmisionController::class, 'modalidades', 'modalidad');
    Route::get('procesos/activo', [ProcesoAdmisionController::class, 'activo'])->middleware('can:ver_procesos_admision')->name('procesos.activo');
    Route::get('procesos/estados', [ProcesoAdmisionController::class, 'estados'])->middleware('can:ver_procesos_admision')->name('procesos.estados');
    Route::patch('procesos/{proceso}/estado', [ProcesoAdmisionController::class, 'cambiarEstado'])->middleware('can:editar_procesos_admision')->name('procesos.cambiarEstado');
    $resource('procesos', ProcesoAdmisionController::class, 'procesos_admision');
    Route::get('metas/disponibles', [MetaAdmisionController::class, 'disponibles'])->middleware('can:ver_metas_admision')->name('metas.disponibles');
    $resource('metas', MetaAdmisionController::class, 'metas_admision');
    Route::get('postulantes/estados', [PostulanteController::class, 'estados'])->middleware('can:ver_postulantes')->name('postulantes.estados');
    Route::get('postulantes/estadisticas', [PostulanteController::class, 'estadisticas'])->middleware('can:ver_postulantes')->name('postulantes.estadisticas');
    Route::get('postulantes/buscar', [PostulanteController::class, 'buscar'])->middleware('can:ver_postulantes')->name('postulantes.buscar');
    Route::patch('postulantes/{postulante}/estado', [PostulanteController::class, 'cambiarEstado'])->middleware('can:cambiar_estado_postulante')->name('postulantes.cambiarEstado');
    $resource('postulantes', PostulanteController::class, 'postulantes');
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Matrícula (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'academic'])->prefix('matricula')->group(function () use ($resource) {
    // Estudiantes
    Route::get('estudiantes/estados', [EstudianteController::class, 'estados'])->middleware('can:ver_estudiantes')->name('estudiantes.estados');
    Route::get('estudiantes/estadisticas', [EstudianteController::class, 'estadisticas'])->middleware('can:ver_estudiantes')->name('estudiantes.estadisticas');
    Route::get('estudiantes/buscar', [EstudianteController::class, 'buscar'])->middleware('can:ver_estudiantes')->name('estudiantes.buscar');
    Route::post('estudiantes/desde-postulante', [EstudianteController::class, 'desdePostulante'])->middleware('can:convertir_postulante')->name('estudiantes.desdePostulante');
    Route::patch('estudiantes/{estudiante}/estado', [EstudianteController::class, 'cambiarEstado'])->middleware('can:cambiar_estado_estudiante')->name('estudiantes.cambiarEstado');
    $resource('estudiantes', EstudianteController::class, 'estudiantes');
    // Matrículas
    Route::get('matriculas/opciones', [MatriculaController::class, 'opciones'])->middleware('can:ver_matriculas')->name('matriculas.opciones');
    Route::get('matriculas/estadisticas', [MatriculaController::class, 'estadisticas'])->middleware('can:ver_matriculas')->name('matriculas.estadisticas');
    Route::post('matriculas/{matricula}/agregar-unidad', [MatriculaController::class, 'agregarUnidad'])->middleware('can:gestionar_unidades_matricula')->name('matriculas.agregarUnidad');
    Route::post('matriculas/{matricula}/retirar-unidad', [MatriculaController::class, 'retirarUnidad'])->middleware('can:gestionar_unidades_matricula')->name('matriculas.retirarUnidad');
    Route::patch('matriculas/{matricula}/estado', [MatriculaController::class, 'cambiarEstado'])->middleware('can:cambiar_estado_matricula')->name('matriculas.cambiarEstado');
    $resource('matriculas', MatriculaController::class, 'matriculas');
    // Constancias
    Route::get('constancias/tipos', [ConstanciaController::class, 'tipos'])->middleware('can:ver_constancias')->name('constancias.tipos');
    Route::post('constancias/matricula', [ConstanciaController::class, 'generarConstanciaMatricula'])->middleware('can:generar_constancias')->name('constancias.matricula');
    Route::post('constancias/ficha', [ConstanciaController::class, 'generarFichaMatricula'])->middleware('can:generar_constancias')->name('constancias.ficha');
    Route::post('constancias/estudios', [ConstanciaController::class, 'generarConstanciaEstudios'])->middleware('can:generar_constancias')->name('constancias.estudios');
    $resource('constancias', ConstanciaController::class, 'constancias', actions: ['index', 'show', 'destroy'], overrides: ['destroy' => 'anular_constancias']);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Evaluación Académica (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'academic'])->prefix('evaluacion')->group(function () use ($resource) {
    // Evaluaciones
    Route::get('evaluaciones/opciones', [EvaluacionController::class, 'opciones'])->middleware('can:ver_evaluaciones')->name('evaluaciones.opciones');
    Route::patch('evaluaciones/{evaluacion}/estado', [EvaluacionController::class, 'cambiarEstado'])->middleware('can:editar_evaluaciones')->name('evaluaciones.cambiarEstado');
    Route::get('evaluaciones/{evaluacion}/estadisticas', [EvaluacionController::class, 'estadisticas'])->middleware('can:ver_evaluaciones')->name('evaluaciones.estadisticas');
    $resource('evaluaciones', EvaluacionController::class, 'evaluaciones', 'evaluacion');

    // Notas
    Route::get('notas/evaluacion/{evaluacion}', [NotaController::class, 'porEvaluacion'])->middleware('can:ver_notas')->name('notas.porEvaluacion');
    Route::post('notas/registrar', [NotaController::class, 'registrar'])->middleware('can:registrar_notas')->name('notas.registrar');
    Route::post('notas/registrar-masivo', [NotaController::class, 'registrarMasivo'])->middleware('can:registrar_notas')->name('notas.registrarMasivo');
    Route::post('notas/{nota}/justificar', [NotaController::class, 'justificar'])->middleware('can:editar_notas')->name('notas.justificar');
    $resource('notas', NotaController::class, 'notas', actions: ['index', 'show']);

    // Asistencias
    Route::get('asistencias/estados', [AsistenciaController::class, 'estados'])->middleware('can:ver_asistencias')->name('asistencias.estados');
    Route::get('asistencias/por-horario-fecha', [AsistenciaController::class, 'porHorarioFecha'])->middleware('can:ver_asistencias')->name('asistencias.porHorarioFecha');
    Route::post('asistencias/registrar-masivo', [AsistenciaController::class, 'registrarMasivo'])->middleware('can:registrar_asistencias')->name('asistencias.registrarMasivo');
    Route::post('asistencias/generar-lista', [AsistenciaController::class, 'generarLista'])->middleware('can:registrar_asistencias')->name('asistencias.generarLista');
    Route::get('asistencias/estadisticas-estudiante', [AsistenciaController::class, 'estadisticasEstudiante'])->middleware('can:ver_asistencias')->name('asistencias.estadisticasEstudiante');
    $resource('asistencias', AsistenciaController::class, 'asistencias', overrides: ['store' => 'registrar_asistencias', 'destroy' => 'editar_asistencias']);

    // Notas Finales
    Route::post('notas-finales/calcular', [NotaFinalController::class, 'calcular'])->middleware('can:calcular_notas_finales')->name('notas-finales.calcular');
    Route::post('notas-finales/{notaFinal}/cerrar', [NotaFinalController::class, 'cerrar'])->middleware('can:cerrar_notas_finales')->name('notas-finales.cerrar');
    Route::post('notas-finales/cerrar-masivo', [NotaFinalController::class, 'cerrarMasivo'])->middleware('can:cerrar_notas_finales')->name('notas-finales.cerrarMasivo');
    Route::get('notas-finales/reporte', [NotaFinalController::class, 'reporte'])->middleware('can:ver_notas_finales')->name('notas-finales.reporte');
    $resource('notas-finales', NotaFinalController::class, 'notas_finales', 'nota_final', actions: ['index', 'show']);

    // Cierre de Periodo
    Route::post('cierres/iniciar', [CierrePeriodoController::class, 'iniciar'])->middleware('can:iniciar_cierre_periodo')->name('cierres.iniciar');
    Route::post('cierres/{cierrePeriodo}/procesar', [CierrePeriodoController::class, 'procesar'])->middleware('can:procesar_cierre_periodo')->name('cierres.procesar');
    Route::post('cierres/{cierrePeriodo}/anular', [CierrePeriodoController::class, 'anular'])->middleware('can:procesar_cierre_periodo')->name('cierres.anular');
    Route::get('cierres/{cierrePeriodo}/estadisticas', [CierrePeriodoController::class, 'estadisticas'])->middleware('can:ver_cierres_periodo')->name('cierres.estadisticas');
    $resource('cierres', CierrePeriodoController::class, 'cierres_periodo', 'cierre_periodo', actions: ['index', 'show']);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Reportes (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'academic'])->prefix('reportes')->group(function () {
    // Reportes de Matrícula
    Route::get('matricula/resumen', [ReporteMatriculaController::class, 'resumenGeneral'])->middleware('can:ver_reportes_matricula')->name('reportes.matricula.resumen');
    Route::get('matricula/por-programa', [ReporteMatriculaController::class, 'porPrograma'])->middleware('can:ver_reportes_matricula')->name('reportes.matricula.porPrograma');
    Route::get('matricula/por-ciclo', [ReporteMatriculaController::class, 'porCiclo'])->middleware('can:ver_reportes_matricula')->name('reportes.matricula.porCiclo');
    Route::get('matricula/nomina', [ReporteMatriculaController::class, 'nominaEstudiantes'])->middleware('can:ver_reportes_matricula')->name('reportes.matricula.nomina');
    Route::get('matricula/unidades-populares', [ReporteMatriculaController::class, 'unidadesPopulares'])->middleware('can:ver_reportes_matricula')->name('reportes.matricula.unidadesPopulares');
    Route::get('matricula/estadisticas-estudiantes', [ReporteMatriculaController::class, 'estadisticasEstudiantes'])->middleware('can:ver_reportes_matricula')->name('reportes.matricula.estadisticasEstudiantes');

    // Reportes de Admisión
    Route::get('admision/resumen', [ReporteAdmisionController::class, 'resumenGeneral'])->middleware('can:ver_reportes_admision')->name('reportes.admision.resumen');
    Route::get('admision/por-modalidad', [ReporteAdmisionController::class, 'porModalidad'])->middleware('can:ver_reportes_admision')->name('reportes.admision.porModalidad');
    Route::get('admision/por-programa', [ReporteAdmisionController::class, 'porPrograma'])->middleware('can:ver_reportes_admision')->name('reportes.admision.porPrograma');
    Route::get('admision/cuadro-merito', [ReporteAdmisionController::class, 'cuadroMerito'])->middleware('can:ver_reportes_admision')->name('reportes.admision.cuadroMerito');
    Route::get('admision/comparativo', [ReporteAdmisionController::class, 'comparativoProcesos'])->middleware('can:ver_reportes_admision')->name('reportes.admision.comparativo');

    // Reportes de Evaluación
    Route::get('evaluacion/resumen', [ReporteEvaluacionController::class, 'resumenGeneral'])->middleware('can:ver_reportes_evaluacion')->name('reportes.evaluacion.resumen');
    Route::get('evaluacion/por-unidad', [ReporteEvaluacionController::class, 'porUnidadDidactica'])->middleware('can:ver_reportes_evaluacion')->name('reportes.evaluacion.porUnidad');
    Route::get('evaluacion/asistencia', [ReporteEvaluacionController::class, 'asistenciaGeneral'])->middleware('can:ver_reportes_evaluacion')->name('reportes.evaluacion.asistencia');
    Route::get('evaluacion/por-docente', [ReporteEvaluacionController::class, 'evaluacionesPorDocente'])->middleware('can:ver_reportes_evaluacion')->name('reportes.evaluacion.porDocente');
    Route::get('evaluacion/cierres', [ReporteEvaluacionController::class, 'cierresPeriodo'])->middleware('can:ver_reportes_evaluacion')->name('reportes.evaluacion.cierres');
    Route::get('evaluacion/consolidado', [ReporteEvaluacionController::class, 'consolidado'])->middleware('can:ver_reportes_evaluacion')->name('reportes.evaluacion.consolidado');
});

/*
|--------------------------------------------------------------------------
| Rutas Públicas (Para consulta sin autenticación)
|--------------------------------------------------------------------------
*/
Route::prefix('public')->middleware('throttle:public')->group(function () {
    // Institución
    Route::get('programas', [ProgramaEstudioController::class, 'index']);
    Route::get('sedes', [SedeController::class, 'index']);
    Route::get('turnos', [TurnoController::class, 'index']);
    // Admisión (para inscripción web)
    Route::get('admision/modalidades', [ModalidadAdmisionController::class, 'index']);
    Route::get('admision/procesos/activo', [ProcesoAdmisionController::class, 'activo']);
    Route::get('admision/metas/disponibles', [MetaAdmisionController::class, 'disponibles']);
    Route::post('admision/postulantes', [PostulanteController::class, 'store'])->name('public.postulantes.store');
    Route::get('admision/postulantes/buscar', [PostulanteController::class, 'buscar'])
        ->middleware(['auth:sanctum', 'can:ver_postulantes']);
});
