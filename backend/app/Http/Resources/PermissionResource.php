<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PermissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'guard_name' => $this->guard_name,
            'module' => $this->getModule(),
        ];
    }

    /**
     * Extraer el módulo del nombre del permiso.
     */
    private function getModule(): string
    {
        $name = $this->name;

        // Mapeo de prefijos a módulos
        $moduleMap = [
            'sedes' => 'Institución',
            'programas' => 'Institución',
            'planes' => 'Institución',
            'periodos' => 'Institución',
            'turnos' => 'Institución',
            'ambientes' => 'Institución',
            'periodos_clases' => 'Planificación',
            'unidades_didacticas' => 'Planificación',
            'docentes' => 'Planificación',
            'horarios' => 'Planificación',
            'modalidades' => 'Admisión',
            'procesos_admision' => 'Admisión',
            'metas_admision' => 'Admisión',
            'postulantes' => 'Admisión',
            'estudiantes' => 'Matrícula',
            'matriculas' => 'Matrícula',
            'constancias' => 'Matrícula',
            'evaluaciones' => 'Evaluación',
            'notas' => 'Evaluación',
            'asistencias' => 'Evaluación',
            'notas_finales' => 'Evaluación',
            'cierres_periodo' => 'Evaluación',
            'reportes' => 'Reportes',
            'usuarios' => 'Usuarios',
            'roles' => 'Usuarios',
        ];

        foreach ($moduleMap as $key => $module) {
            if (str_contains($name, $key)) {
                return $module;
            }
        }

        return 'General';
    }
}
