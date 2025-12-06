import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type {
    Role,
    RoleListResponse,
    Permission,
    PermissionsByModule,
    CreateRoleRequest,
    UpdateRoleRequest,
    SyncPermissionsRequest
} from '../types/usuarios';

const ROLES_KEY = 'roles';
const PERMISOS_KEY = 'permisos';

interface UseRolesParams {
    search?: string;
    page?: number;
    per_page?: number;
}

// Lista de roles
export function useRoles(params: UseRolesParams = {}) {
    return useQuery<RoleListResponse>({
        queryKey: [ROLES_KEY, params],
        queryFn: async () => {
            const { data } = await api.get('/roles', { params });
            return data;
        },
    });
}

// Rol individual
export function useRole(id: number) {
    return useQuery<{ data: Role }>({
        queryKey: [ROLES_KEY, id],
        queryFn: async () => {
            const { data } = await api.get(`/roles/${id}`);
            return data;
        },
        enabled: !!id,
    });
}

// Permisos de un rol
export function useRolePermissions(roleId: number) {
    return useQuery<{ data: Permission[] }>({
        queryKey: [ROLES_KEY, roleId, 'permisos'],
        queryFn: async () => {
            const { data } = await api.get(`/roles/${roleId}/permisos`);
            return data;
        },
        enabled: !!roleId,
    });
}

// Usuarios de un rol
export function useRoleUsers(roleId: number) {
    return useQuery<{ data: { id: number; name: string; email: string }[] }>({
        queryKey: [ROLES_KEY, roleId, 'usuarios'],
        queryFn: async () => {
            const { data } = await api.get(`/roles/${roleId}/usuarios`);
            return data;
        },
        enabled: !!roleId,
    });
}

// Crear rol
export function useCreateRole() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (roleData: CreateRoleRequest) => {
            const { data } = await api.post('/roles', roleData);
            return data;
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: [ROLES_KEY] });
        },
    });
}

// Actualizar rol
export function useUpdateRole() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, ...roleData }: UpdateRoleRequest & { id: number }) => {
            const { data } = await api.put(`/roles/${id}`, roleData);
            return data;
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: [ROLES_KEY] });
        },
    });
}

// Eliminar rol
export function useDeleteRole() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            const { data } = await api.delete(`/roles/${id}`);
            return data;
        },
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: [ROLES_KEY] });
        },
    });
}

// Sincronizar permisos de un rol
export function useSyncRolePermissions() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ roleId, permissions }: { roleId: number; permissions: string[] }) => {
            const { data } = await api.put(`/roles/${roleId}/permisos`, { permissions });
            return data;
        },
        onSuccess: (_, variables) => {
            queryClient.invalidateQueries({ queryKey: [ROLES_KEY] });
            queryClient.invalidateQueries({ queryKey: [ROLES_KEY, variables.roleId, 'permisos'] });
        },
    });
}

// Lista de permisos
export function usePermisos() {
    return useQuery<{ data: Permission[] }>({
        queryKey: [PERMISOS_KEY],
        queryFn: async () => {
            const { data } = await api.get('/permisos');
            return data;
        },
    });
}

// Permisos agrupados por módulo
export function usePermisosPorModulo() {
    return useQuery<{ data: PermissionsByModule }>({
        queryKey: [PERMISOS_KEY, 'por-modulo'],
        queryFn: async () => {
            const { data } = await api.get('/permisos/por-modulo');
            return data;
        },
    });
}
