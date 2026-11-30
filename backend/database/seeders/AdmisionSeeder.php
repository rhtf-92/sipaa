<?php

namespace Database\Seeders;

use App\Models\ComisionAdmision;
use App\Models\EvaluadorAdmision;
use App\Models\MetaAdmision;
use App\Models\ModalidadAdmision;
use App\Models\PeriodoLectivo;
use App\Models\Postulante;
use App\Models\ProcesoAdmision;
use App\Models\ProgramaEstudio;
use App\Models\ProgramacionAdmision;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\User;
use App\Models\Docente;
use Illuminate\Database\Seeder;

class AdmisionSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \LogicException('Este seeder contiene datos de demostración.');
        }

        // Crear Modalidades de Admisión
        $modalidades = [
            [
                'nombre' => 'Examen Ordinario',
                'codigo' => 'ORD',
                'descripcion' => 'Ingreso mediante examen de admisión ordinario',
                'requiere_examen' => true,
                'es_exonerado' => false,
                'puntaje_minimo' => 55.00,
                'orden' => 1,
            ],
            [
                'nombre' => 'Primeros Puestos',
                'codigo' => 'PP',
                'descripcion' => 'Ingreso exonerado para primeros puestos de secundaria',
                'requiere_examen' => false,
                'es_exonerado' => true,
                'puntaje_minimo' => 0,
                'orden' => 2,
            ],
            [
                'nombre' => 'Deportistas Calificados',
                'codigo' => 'DEP',
                'descripcion' => 'Ingreso para deportistas calificados con logros destacados',
                'requiere_examen' => true,
                'es_exonerado' => false,
                'puntaje_minimo' => 45.00,
                'orden' => 3,
            ],
            [
                'nombre' => 'Traslado Externo',
                'codigo' => 'TRAS',
                'descripcion' => 'Ingreso por traslado de otra institución',
                'requiere_examen' => false,
                'es_exonerado' => false,
                'puntaje_minimo' => 0,
                'orden' => 4,
            ],
        ];

        foreach ($modalidades as $data) {
            ModalidadAdmision::firstOrCreate(['codigo' => $data['codigo']], $data + ['activo' => true]);
        }

        // Obtener periodo lectivo activo
        $periodoLectivo = PeriodoLectivo::where('activo', true)->first();
        if (!$periodoLectivo) {
            $periodoLectivo = PeriodoLectivo::first();
        }

        if (!$periodoLectivo) {
            $this->command->warn('No hay periodo lectivo activo.');
            return;
        }

        // Crear Proceso de Admisión
        $proceso = ProcesoAdmision::firstOrCreate(
            ['codigo' => 'ADM-2024-I'],
            [
                'periodo_lectivo_id' => $periodoLectivo->id,
                'nombre' => 'Proceso de Admisión 2024-I',
                'fecha_inicio_inscripcion' => '2024-01-15',
                'fecha_fin_inscripcion' => '2024-02-15',
                'fecha_examen' => '2024-02-25',
                'fecha_publicacion_resultados' => '2024-03-01',
                'estado' => 'Inscripciones',
                'activo' => true,
            ]
        );

        // Crear Metas de Admisión
        $programas = ProgramaEstudio::where('activo', true)->get();
        $sedes = Sede::where('activo', true)->get();
        $turnos = Turno::where('activo', true)->get();
        $modalidadOrdinaria = ModalidadAdmision::where('codigo', 'ORD')->first();

        if ($programas->count() > 0 && $sedes->count() > 0 && $turnos->count() > 0 && $modalidadOrdinaria) {
            foreach ($programas as $programa) {
                foreach ($sedes as $sede) {
                    $turno = $turnos->first();
                    MetaAdmision::firstOrCreate(
                        [
                            'proceso_admision_id' => $proceso->id,
                            'programa_estudio_id' => $programa->id,
                            'sede_id' => $sede->id,
                            'modalidad_admision_id' => $modalidadOrdinaria->id,
                            'turno_id' => $turno->id,
                        ],
                        [
                            'vacantes' => 40,
                            'vacantes_ocupadas' => 0,
                            'activo' => true,
                        ]
                    );
                }
            }
        }

        // Crear Programación del Proceso
        $programacion = [
            ['actividad' => 'Inscripción de postulantes', 'fecha_inicio' => '2024-01-15', 'fecha_fin' => '2024-02-15', 'orden' => 1],
            ['actividad' => 'Verificación de documentos', 'fecha_inicio' => '2024-02-16', 'fecha_fin' => '2024-02-20', 'orden' => 2],
            ['actividad' => 'Publicación de aulas', 'fecha_inicio' => '2024-02-22', 'fecha_fin' => '2024-02-22', 'orden' => 3],
            ['actividad' => 'Examen de admisión', 'fecha_inicio' => '2024-02-25', 'fecha_fin' => '2024-02-25', 'orden' => 4],
            ['actividad' => 'Publicación de resultados', 'fecha_inicio' => '2024-03-01', 'fecha_fin' => '2024-03-01', 'orden' => 5],
        ];

        foreach ($programacion as $data) {
            ProgramacionAdmision::firstOrCreate(
                [
                    'proceso_admision_id' => $proceso->id,
                    'actividad' => $data['actividad'],
                ],
                $data + ['proceso_admision_id' => $proceso->id, 'activo' => true]
            );
        }

        // Crear Comisión de Admisión
        $admin = User::where('email', 'admin@sipaa.local')->first();
        if ($admin) {
            ComisionAdmision::firstOrCreate(
                ['proceso_admision_id' => $proceso->id, 'user_id' => $admin->id],
                ['cargo' => 'Presidente', 'responsabilidades' => 'Supervisión general del proceso', 'activo' => true]
            );
        }

        // Crear Evaluadores
        $docentes = Docente::where('activo', true)->take(3)->get();
        foreach ($docentes as $docente) {
            EvaluadorAdmision::firstOrCreate(
                ['proceso_admision_id' => $proceso->id, 'docente_id' => $docente->id, 'tipo_evaluacion' => 'Examen'],
                ['activo' => true]
            );
        }

        // Crear Postulantes de ejemplo
        $postulantesData = [
            ['dni' => '71234567', 'ap' => 'García', 'am' => 'López', 'nom' => 'Juan Carlos', 'sexo' => 'M', 'fn' => '2005-03-15'],
            ['dni' => '71234568', 'ap' => 'Martínez', 'am' => 'Ruiz', 'nom' => 'María Elena', 'sexo' => 'F', 'fn' => '2004-07-22'],
            ['dni' => '71234569', 'ap' => 'Torres', 'am' => 'Sánchez', 'nom' => 'Carlos Alberto', 'sexo' => 'M', 'fn' => '2005-01-10'],
        ];

        $programa = $programas->first();
        $sede = $sedes->first();
        $turno = $turnos->first();

        if ($programa && $sede && $turno && $modalidadOrdinaria) {
            $count = Postulante::where('proceso_admision_id', $proceso->id)->count();

            foreach ($postulantesData as $data) {
                $existe = Postulante::where('proceso_admision_id', $proceso->id)
                    ->where('numero_documento', $data['dni'])
                    ->exists();

                if (!$existe) {
                    $count++;
                    Postulante::create([
                        'proceso_admision_id' => $proceso->id,
                        'programa_estudio_id' => $programa->id,
                        'sede_id' => $sede->id,
                        'modalidad_admision_id' => $modalidadOrdinaria->id,
                        'turno_id' => $turno->id,
                        'numero_documento' => $data['dni'],
                        'tipo_documento' => 'DNI',
                        'apellido_paterno' => $data['ap'],
                        'apellido_materno' => $data['am'],
                        'nombres' => $data['nom'],
                        'fecha_nacimiento' => $data['fn'],
                        'sexo' => $data['sexo'],
                        'email' => strtolower(str_replace(' ', '', $data['nom'])) . '@email.com',
                        'codigo_postulante' => sprintf('2024%05d', $count),
                        'canal_registro' => 'Web',
                        'estado' => 'Inscrito',
                        'activo' => true,
                    ]);

                    // Actualizar vacantes ocupadas
                    MetaAdmision::where('proceso_admision_id', $proceso->id)
                        ->where('programa_estudio_id', $programa->id)
                        ->where('sede_id', $sede->id)
                        ->where('modalidad_admision_id', $modalidadOrdinaria->id)
                        ->where('turno_id', $turno->id)
                        ->increment('vacantes_ocupadas');
                }
            }
        }

        $this->command->info('Datos de admisión creados exitosamente.');
    }
}
