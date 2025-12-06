<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionResource;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * Listar todos los permisos.
     */
    public function index(Request $request)
    {
        $this->authorize('ver_usuarios');

        $query = Permission::query();

        if ($request->filled('search')) {
            $query->where('name', 'ilike', "%{$request->search}%");
        }

        $permissions = $query->orderBy('name')->get();

        return PermissionResource::collection($permissions);
    }

    /**
     * Obtener permisos agrupados por módulo.
     */
    public function byModule()
    {
        $this->authorize('ver_usuarios');

        $permissions = Permission::all();

        // Agrupar por módulo
        $grouped = $permissions->groupBy(function ($permission) {
            return $this->getModuleFromPermission($permission->name);
        });

        // Formatear como objeto: { "Módulo": [permisos...] }
        $result = [];
        foreach ($grouped->sortKeys() as $module => $perms) {
            $result[$module] = $perms->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'label' => $this->formatPermissionLabel($p->name),
            ])->sortBy('label')->values()->toArray();
        }

        return response()->json([
            'data' => $result,
        ]);
    }

    /**
     * Extraer módulo del nombre del permiso.
     */
    private function getModuleFromPermission(string $name): string
    {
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

    /**
     * Formatear nombre de permiso a label legible.
     */
    private function formatPermissionLabel(string $name): string
    {
        // Reemplazar guiones bajos por espacios y capitalizar
        $label = str_replace('_', ' ', $name);
        return ucfirst($label);
    }
}
