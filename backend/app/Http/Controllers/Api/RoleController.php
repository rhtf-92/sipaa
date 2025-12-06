<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Requests\SyncPermissionsRequest;
use App\Http\Resources\RoleResource;
use App\Http\Resources\PermissionResource;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    /**
     * Listar todos los roles.
     */
    public function index(Request $request)
    {
        $this->authorize('ver_usuarios');

        $query = Role::with('permissions')->withCount('permissions');

        if ($request->filled('search')) {
            $query->where('name', 'ilike', "%{$request->search}%");
        }

        $roles = $query->orderBy('name')->get();

        // Añadir users_count manualmente usando tabla pivot
        $roles->each(function ($role) {
            $role->users_count = \DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->where('model_type', User::class)
                ->count();
        });

        return RoleResource::collection($roles);
    }

    /**
     * Crear nuevo rol.
     */
    public function store(StoreRoleRequest $request)
    {
        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
        ]);

        // Asignar permisos si se proporcionan
        if ($request->filled('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        $role->load('permissions');
        $role->loadCount(['users', 'permissions']);

        return response()->json([
            'message' => 'Rol creado exitosamente.',
            'data' => new RoleResource($role),
        ], 201);
    }

    /**
     * Ver detalle de rol con permisos.
     */
    public function show(int $id)
    {
        $this->authorize('ver_usuarios');

        $role = Role::with('permissions')
            ->withCount('users')
            ->findOrFail($id);

        return response()->json([
            'data' => new RoleResource($role),
        ]);
    }

    /**
     * Actualizar nombre de rol.
     */
    public function update(UpdateRoleRequest $request, int $id)
    {
        $role = Role::findOrFail($id);

        // Prevenir editar rol Super Administrador
        if ($role->name === 'Super Administrador') {
            return response()->json([
                'message' => 'No se puede editar el rol Super Administrador.',
            ], 422);
        }

        $role->update([
            'name' => $request->name,
        ]);

        $role->load('permissions');
        $role->loadCount(['users', 'permissions']);

        return response()->json([
            'message' => 'Rol actualizado exitosamente.',
            'data' => new RoleResource($role),
        ]);
    }

    /**
     * Eliminar rol.
     */
    public function destroy(int $id)
    {
        $this->authorize('asignar_roles');

        $role = Role::withCount('users')->findOrFail($id);

        // Prevenir eliminar rol Super Administrador
        if ($role->name === 'Super Administrador') {
            return response()->json([
                'message' => 'No se puede eliminar el rol Super Administrador.',
            ], 422);
        }

        // Prevenir eliminar rol con usuarios asignados
        if ($role->users_count > 0) {
            return response()->json([
                'message' => "No se puede eliminar el rol porque tiene {$role->users_count} usuario(s) asignado(s).",
            ], 422);
        }

        $role->delete();

        return response()->json([
            'message' => 'Rol eliminado exitosamente.',
        ]);
    }

    /**
     * Obtener permisos del rol.
     */
    public function permissions(int $id)
    {
        $this->authorize('ver_usuarios');

        $role = Role::with('permissions')->findOrFail($id);

        return response()->json([
            'data' => [
                'role' => $role->name,
                'permissions' => PermissionResource::collection($role->permissions),
            ],
        ]);
    }

    /**
     * Sincronizar permisos del rol.
     */
    public function syncPermissions(SyncPermissionsRequest $request, int $id)
    {
        $role = Role::findOrFail($id);

        // Prevenir modificar permisos de Super Administrador
        if ($role->name === 'Super Administrador') {
            return response()->json([
                'message' => 'No se pueden modificar los permisos del Super Administrador.',
            ], 422);
        }

        $role->syncPermissions($request->permissions);
        $role->load('permissions');

        return response()->json([
            'message' => 'Permisos actualizados exitosamente.',
            'data' => new RoleResource($role),
        ]);
    }

    /**
     * Obtener usuarios de un rol.
     */
    public function users(int $id)
    {
        $this->authorize('ver_usuarios');

        $role = Role::findOrFail($id);
        $users = User::role($role->name)->with('roles')->paginate(15);

        return response()->json([
            'data' => [
                'role' => $role->name,
                'users' => \App\Http\Resources\UserResource::collection($users),
            ],
        ]);
    }
}
