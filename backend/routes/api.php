<?php

use Illuminate\Http\Request;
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

// Rutas de Autenticación (Públicas)
Route::post('/login', [AuthController::class, 'login']);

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
Route::middleware('auth:sanctum')->group(function () {
    // Usuarios
    Route::get('usuarios/estadisticas', [UserController::class, 'statistics'])->name('usuarios.estadisticas');
    Route::patch('usuarios/{usuario}/rol', [UserController::class, 'assignRole'])->name('usuarios.assignRole');
    Route::delete('usuarios/{usuario}/rol', [UserController::class, 'revokeRole'])->name('usuarios.revokeRole');
    Route::apiResource('usuarios', UserController::class);

    // Roles
    Route::get('roles/{role}/permisos', [RoleController::class, 'permissions'])->name('roles.permisos');
    Route::put('roles/{role}/permisos', [RoleController::class, 'syncPermissions'])->name('roles.syncPermisos');
    Route::get('roles/{role}/usuarios', [RoleController::class, 'users'])->name('roles.usuarios');
    Route::apiResource('roles', RoleController::class);

    // Permisos
    Route::get('permisos', [PermissionController::class, 'index'])->name('permisos.index');
    Route::get('permisos/por-modulo', [PermissionController::class, 'byModule'])->name('permisos.porModulo');
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Institución (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('institucion')->group(function () {
    Route::apiResource('sedes', SedeController::class);
    Route::get('sedes/{sede}/ambientes', [SedeController::class, 'ambientes'])->name('sedes.ambientes');
    Route::apiResource('programas', ProgramaEstudioController::class);
    Route::apiResource('planes', PlanEstudioController::class);
    Route::get('periodos/actual', [PeriodoLectivoController::class, 'actual'])->name('periodos.actual');
    Route::apiResource('periodos', PeriodoLectivoController::class);
    Route::apiResource('turnos', TurnoController::class);
    Route::get('ambientes/tipos', [AmbienteController::class, 'tipos'])->name('ambientes.tipos');
    Route::apiResource('ambientes', AmbienteController::class);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Planificación Académica (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('planificacion')->group(function () {
    Route::apiResource('periodos-clases', PeriodoClaseController::class);
    Route::apiResource('unidades-didacticas', UnidadDidacticaController::class);
    Route::get('docentes/{docente}/horarios', [DocenteController::class, 'horarios'])->name('docentes.horarios');
    Route::apiResource('docentes', DocenteController::class);
    Route::get('horarios/dias-semana', [HorarioAcademicoController::class, 'diasSemana'])->name('horarios.diasSemana');
    Route::get('horarios/por-programa-ciclo', [HorarioAcademicoController::class, 'porProgramaCiclo'])->name('horarios.porProgramaCiclo');
    Route::apiResource('horarios', HorarioAcademicoController::class);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Admisión (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('admision')->group(function () {
    Route::apiResource('modalidades', ModalidadAdmisionController::class);
    Route::get('procesos/activo', [ProcesoAdmisionController::class, 'activo'])->name('procesos.activo');
    Route::get('procesos/estados', [ProcesoAdmisionController::class, 'estados'])->name('procesos.estados');
    Route::patch('procesos/{proceso}/estado', [ProcesoAdmisionController::class, 'cambiarEstado'])->name('procesos.cambiarEstado');
    Route::apiResource('procesos', ProcesoAdmisionController::class);
    Route::get('metas/disponibles', [MetaAdmisionController::class, 'disponibles'])->name('metas.disponibles');
    Route::apiResource('metas', MetaAdmisionController::class);
    Route::get('postulantes/estados', [PostulanteController::class, 'estados'])->name('postulantes.estados');
    Route::get('postulantes/estadisticas', [PostulanteController::class, 'estadisticas'])->name('postulantes.estadisticas');
    Route::get('postulantes/buscar', [PostulanteController::class, 'buscar'])->name('postulantes.buscar');
    Route::patch('postulantes/{postulante}/estado', [PostulanteController::class, 'cambiarEstado'])->name('postulantes.cambiarEstado');
    Route::apiResource('postulantes', PostulanteController::class);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Matrícula (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('matricula')->group(function () {
    // Estudiantes
    Route::get('estudiantes/estados', [EstudianteController::class, 'estados'])->name('estudiantes.estados');
    Route::get('estudiantes/estadisticas', [EstudianteController::class, 'estadisticas'])->name('estudiantes.estadisticas');
    Route::get('estudiantes/buscar', [EstudianteController::class, 'buscar'])->name('estudiantes.buscar');
    Route::post('estudiantes/desde-postulante', [EstudianteController::class, 'desdePostulante'])->name('estudiantes.desdePostulante');
    Route::patch('estudiantes/{estudiante}/estado', [EstudianteController::class, 'cambiarEstado'])->name('estudiantes.cambiarEstado');
    Route::apiResource('estudiantes', EstudianteController::class);
    // Matrículas
    Route::get('matriculas/opciones', [MatriculaController::class, 'opciones'])->name('matriculas.opciones');
    Route::get('matriculas/estadisticas', [MatriculaController::class, 'estadisticas'])->name('matriculas.estadisticas');
    Route::post('matriculas/{matricula}/agregar-unidad', [MatriculaController::class, 'agregarUnidad'])->name('matriculas.agregarUnidad');
    Route::post('matriculas/{matricula}/retirar-unidad', [MatriculaController::class, 'retirarUnidad'])->name('matriculas.retirarUnidad');
    Route::patch('matriculas/{matricula}/estado', [MatriculaController::class, 'cambiarEstado'])->name('matriculas.cambiarEstado');
    Route::apiResource('matriculas', MatriculaController::class);
    // Constancias
    Route::get('constancias/tipos', [ConstanciaController::class, 'tipos'])->name('constancias.tipos');
    Route::post('constancias/matricula', [ConstanciaController::class, 'generarConstanciaMatricula'])->name('constancias.matricula');
    Route::post('constancias/ficha', [ConstanciaController::class, 'generarFichaMatricula'])->name('constancias.ficha');
    Route::post('constancias/estudios', [ConstanciaController::class, 'generarConstanciaEstudios'])->name('constancias.estudios');
    Route::apiResource('constancias', ConstanciaController::class)->only(['index', 'show', 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Evaluación Académica (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('evaluacion')->group(function () {
    // Evaluaciones
    Route::get('evaluaciones/opciones', [EvaluacionController::class, 'opciones'])->name('evaluaciones.opciones');
    Route::patch('evaluaciones/{evaluacion}/estado', [EvaluacionController::class, 'cambiarEstado'])->name('evaluaciones.cambiarEstado');
    Route::get('evaluaciones/{evaluacion}/estadisticas', [EvaluacionController::class, 'estadisticas'])->name('evaluaciones.estadisticas');
    Route::apiResource('evaluaciones', EvaluacionController::class);

    // Notas
    Route::get('notas/evaluacion/{evaluacion}', [NotaController::class, 'porEvaluacion'])->name('notas.porEvaluacion');
    Route::post('notas/registrar', [NotaController::class, 'registrar'])->name('notas.registrar');
    Route::post('notas/registrar-masivo', [NotaController::class, 'registrarMasivo'])->name('notas.registrarMasivo');
    Route::post('notas/{nota}/justificar', [NotaController::class, 'justificar'])->name('notas.justificar');
    Route::apiResource('notas', NotaController::class)->only(['index', 'show']);

    // Asistencias
    Route::get('asistencias/estados', [AsistenciaController::class, 'estados'])->name('asistencias.estados');
    Route::get('asistencias/por-horario-fecha', [AsistenciaController::class, 'porHorarioFecha'])->name('asistencias.porHorarioFecha');
    Route::post('asistencias/registrar-masivo', [AsistenciaController::class, 'registrarMasivo'])->name('asistencias.registrarMasivo');
    Route::post('asistencias/generar-lista', [AsistenciaController::class, 'generarLista'])->name('asistencias.generarLista');
    Route::get('asistencias/estadisticas-estudiante', [AsistenciaController::class, 'estadisticasEstudiante'])->name('asistencias.estadisticasEstudiante');
    Route::apiResource('asistencias', AsistenciaController::class);

    // Notas Finales
    Route::post('notas-finales/calcular', [NotaFinalController::class, 'calcular'])->name('notas-finales.calcular');
    Route::post('notas-finales/{notaFinal}/cerrar', [NotaFinalController::class, 'cerrar'])->name('notas-finales.cerrar');
    Route::post('notas-finales/cerrar-masivo', [NotaFinalController::class, 'cerrarMasivo'])->name('notas-finales.cerrarMasivo');
    Route::get('notas-finales/reporte', [NotaFinalController::class, 'reporte'])->name('notas-finales.reporte');
    Route::apiResource('notas-finales', NotaFinalController::class)->only(['index', 'show']);

    // Cierre de Periodo
    Route::post('cierres/iniciar', [CierrePeriodoController::class, 'iniciar'])->name('cierres.iniciar');
    Route::post('cierres/{cierrePeriodo}/procesar', [CierrePeriodoController::class, 'procesar'])->name('cierres.procesar');
    Route::post('cierres/{cierrePeriodo}/anular', [CierrePeriodoController::class, 'anular'])->name('cierres.anular');
    Route::get('cierres/{cierrePeriodo}/estadisticas', [CierrePeriodoController::class, 'estadisticas'])->name('cierres.estadisticas');
    Route::apiResource('cierres', CierrePeriodoController::class)->only(['index', 'show']);
});

/*
|--------------------------------------------------------------------------
| Rutas del Módulo Reportes (Protegidas con Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->prefix('reportes')->group(function () {
    // Reportes de Matrícula
    Route::get('matricula/resumen', [ReporteMatriculaController::class, 'resumenGeneral'])->name('reportes.matricula.resumen');
    Route::get('matricula/por-programa', [ReporteMatriculaController::class, 'porPrograma'])->name('reportes.matricula.porPrograma');
    Route::get('matricula/por-ciclo', [ReporteMatriculaController::class, 'porCiclo'])->name('reportes.matricula.porCiclo');
    Route::get('matricula/nomina', [ReporteMatriculaController::class, 'nominaEstudiantes'])->name('reportes.matricula.nomina');
    Route::get('matricula/unidades-populares', [ReporteMatriculaController::class, 'unidadesPopulares'])->name('reportes.matricula.unidadesPopulares');
    Route::get('matricula/estadisticas-estudiantes', [ReporteMatriculaController::class, 'estadisticasEstudiantes'])->name('reportes.matricula.estadisticasEstudiantes');

    // Reportes de Admisión
    Route::get('admision/resumen', [ReporteAdmisionController::class, 'resumenGeneral'])->name('reportes.admision.resumen');
    Route::get('admision/por-modalidad', [ReporteAdmisionController::class, 'porModalidad'])->name('reportes.admision.porModalidad');
    Route::get('admision/por-programa', [ReporteAdmisionController::class, 'porPrograma'])->name('reportes.admision.porPrograma');
    Route::get('admision/cuadro-merito', [ReporteAdmisionController::class, 'cuadroMerito'])->name('reportes.admision.cuadroMerito');
    Route::get('admision/comparativo', [ReporteAdmisionController::class, 'comparativoProcesos'])->name('reportes.admision.comparativo');

    // Reportes de Evaluación
    Route::get('evaluacion/resumen', [ReporteEvaluacionController::class, 'resumenGeneral'])->name('reportes.evaluacion.resumen');
    Route::get('evaluacion/por-unidad', [ReporteEvaluacionController::class, 'porUnidadDidactica'])->name('reportes.evaluacion.porUnidad');
    Route::get('evaluacion/asistencia', [ReporteEvaluacionController::class, 'asistenciaGeneral'])->name('reportes.evaluacion.asistencia');
    Route::get('evaluacion/por-docente', [ReporteEvaluacionController::class, 'evaluacionesPorDocente'])->name('reportes.evaluacion.porDocente');
    Route::get('evaluacion/cierres', [ReporteEvaluacionController::class, 'cierresPeriodo'])->name('reportes.evaluacion.cierres');
    Route::get('evaluacion/consolidado', [ReporteEvaluacionController::class, 'consolidado'])->name('reportes.evaluacion.consolidado');
});

/*
|--------------------------------------------------------------------------
| Rutas Públicas (Para consulta sin autenticación)
|--------------------------------------------------------------------------
*/
Route::prefix('public')->group(function () {
    // Institución
    Route::get('programas', [ProgramaEstudioController::class, 'index']);
    Route::get('sedes', [SedeController::class, 'index']);
    Route::get('turnos', [TurnoController::class, 'index']);
    // Admisión (para inscripción web)
    Route::get('admision/modalidades', [ModalidadAdmisionController::class, 'index']);
    Route::get('admision/procesos/activo', [ProcesoAdmisionController::class, 'activo']);
    Route::get('admision/metas/disponibles', [MetaAdmisionController::class, 'disponibles']);
    Route::post('admision/postulantes', [PostulanteController::class, 'store']);
    Route::get('admision/postulantes/buscar', [PostulanteController::class, 'buscar']);
});
