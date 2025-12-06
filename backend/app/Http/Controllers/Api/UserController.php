<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $perPage = $request->get('per_page', 15);
        $users = $query->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Crear nuevo usuario.
     */
    public function store(StoreUserRequest $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
        ]);

        // Asignar rol si se proporciona
        if ($request->filled('role')) {
            $user->assignRole($request->role);
        }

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
        $user = User::findOrFail($id);

        $data = $request->only(['name', 'email']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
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

        $user = User::findOrFail($id);

        // Prevenir eliminar al propio usuario
        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'No puede eliminarse a sí mismo.',
            ], 422);
        }

        // Prevenir eliminar Super Administrador si es el único
        if ($user->hasRole('Super Administrador')) {
            $adminCount = User::role('Super Administrador')->count();
            if ($adminCount <= 1) {
                return response()->json([
                    'message' => 'No se puede eliminar el único Super Administrador.',
                ], 422);
            }
        }

        $user->delete();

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

        $user = User::findOrFail($id);

        // Sincronizar rol (reemplaza el anterior)
        $user->syncRoles([$request->role]);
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

        $user = User::findOrFail($id);

        // Prevenir quitar Super Administrador si es el único
        if ($request->role === 'Super Administrador') {
            $adminCount = User::role('Super Administrador')->count();
            if ($adminCount <= 1 && $user->hasRole('Super Administrador')) {
                return response()->json([
                    'message' => 'No se puede revocar el rol del único Super Administrador.',
                ], 422);
            }
        }

        $user->removeRole($request->role);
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
