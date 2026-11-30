<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\RoleAdministration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Listar usuarios con paginación y filtros.
     */
    public function index(Request $request)
    {
        $this->authorize('ver_usuarios');

        $query = User::with('roles');

        // Búsqueda por nombre o email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        // Filtro por rol
        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // Ordenamiento
        $this->sortQuery($query, $request, 'created_at', 'desc', 'sort_order');

        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Crear nuevo usuario.
     */
    public function store(StoreUserRequest $request)
    {
        $user = DB::transaction(function () use ($request) {
            RoleAdministration::lockAdministratorRole();
            $role = null;
            if ($request->filled('role')) {
                $this->authorize('asignar_roles');
                $role = Role::findByName($request->role, 'web');
                RoleAdministration::authorize($request->user(), $role);
            }

            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            if ($role) {
                $user->assignRole($role);
                RoleAdministration::record('assign', $user);
            }

            return $user;
        });

        $user->load('roles');

        return response()->json([
            'message' => 'Usuario creado exitosamente.',
            'data' => new UserResource($user),
        ], 201);
    }

    /**
     * Ver detalle de usuario.
     */
    public function show(int $id)
    {
        $this->authorize('ver_usuarios');

        $user = User::with('roles')->findOrFail($id);

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Actualizar usuario.
     */
    public function update(UpdateUserRequest $request, int $id)
    {
        $user = DB::transaction(function () use ($request, $id) {
            RoleAdministration::lockAdministratorRole();
            $user = User::findOrFail($id);
            RoleAdministration::authorize($request->user(), $user);
            $data = $request->safe()->only(['name', 'email']);
            if ($request->filled('password')) {
                $data['password'] = $request->password;
                $user->tokens()->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $user->update($data);

            return $user;
        });
        $user->load('roles');

        return response()->json([
            'message' => 'Usuario actualizado exitosamente.',
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Eliminar usuario.
     */
    public function destroy(int $id)
    {
        $this->authorize('eliminar_usuarios');

        DB::transaction(function () use ($id) {
            RoleAdministration::lockAdministratorRole();
            $user = User::findOrFail($id);
            RoleAdministration::authorize(auth()->user(), $user);
            abort_if($user->id === auth()->id(), 422, 'No puede eliminarse a sí mismo.');
            RoleAdministration::protectLastAdministrator($user);
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Usuario eliminado exitosamente.',
        ]);
    }

    /**
     * Asignar rol a usuario.
     */
    public function assignRole(Request $request, int $id)
    {
        $this->authorize('asignar_roles');

        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $user = DB::transaction(function () use ($request, $id) {
            RoleAdministration::lockAdministratorRole();
            $user = User::findOrFail($id);
            $role = Role::findByName($request->role, 'web');
            RoleAdministration::authorize($request->user(), $user);
            RoleAdministration::authorize($request->user(), $role);
            if ($role->name !== RoleAdministration::ADMIN) {
                RoleAdministration::protectLastAdministrator($user);
            }
            $user->syncRoles([$role]);
            RoleAdministration::record('assign', $user);

            return $user;
        });
        $user->load('roles');

        return response()->json([
            'message' => 'Rol asignado exitosamente.',
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Revocar rol de usuario.
     */
    public function revokeRole(Request $request, int $id)
    {
        $this->authorize('asignar_roles');

        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $user = DB::transaction(function () use ($request, $id) {
            RoleAdministration::lockAdministratorRole();
            $user = User::findOrFail($id);
            $role = Role::findByName($request->role, 'web');
            RoleAdministration::authorize($request->user(), $user);
            RoleAdministration::authorize($request->user(), $role);
            if ($role->name === RoleAdministration::ADMIN) {
                RoleAdministration::protectLastAdministrator($user);
            }
            $user->removeRole($role);
            RoleAdministration::record('revoke', $user);

            return $user;
        });
        $user->load('roles');

        return response()->json([
            'message' => 'Rol revocado exitosamente.',
            'data' => new UserResource($user),
        ]);
    }

    /**
     * Obtener estadísticas de usuarios.
     */
    public function statistics()
    {
        $this->authorize('ver_usuarios');

        $total = User::count();
        $byRole = User::withCount('roles')
            ->get()
            ->groupBy(fn($user) => $user->roles->first()?->name ?? 'Sin Rol')
            ->map->count();

        $recentUsers = User::with('roles')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return response()->json([
            'data' => [
                'total' => $total,
                'by_role' => $byRole,
                'recent' => UserResource::collection($recentUsers),
            ],
        ]);
    }
}
