import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type {
    User,
    UserListResponse,
    UserStatistics,
    CreateUserRequest,
    UpdateUserRequest,

} from '../types/usuarios';

const USUARIOS_KEY = 'usuarios';

interface UseUsuariosParams {
    search?: string;
    role?: string;
    page?: number;
    per_page?: number;
    sort_by?: string;
    sort_order?: 'asc' | 'desc';
}

// Lista de usuarios con filtros y paginación
export function useUsuarios(params: UseUsuariosParams = {}) {
    return useQuery<UserListResponse>({
        queryKey: [USUARIOS_KEY, params],
        queryFn: async () => {
            const { data } = await api.get('/usuarios', { params });
            return data;
        },
    });
}

// Usuario individual
export function useUsuario(id: number) {
    return useQuery<{ data: User }>({
        queryKey: [USUARIOS_KEY, id],
        queryFn: async () => {
            const { data } = await api.get(`/usuarios/${id}`);
            return data;
        },
        enabled: !!id,
    });
}

// Estadísticas de usuarios
export function useUsuariosEstadisticas() {
    return useQuery<{ data: UserStatistics }>({
        queryKey: [USUARIOS_KEY, 'estadisticas'],
        queryFn: async () => {
            const { data } = await api.get('/usuarios/estadisticas');
            return data;
        },
    });
}

// Crear usuario
export function useCreateUsuario() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (userData: CreateUserRequest) => {
            const { data } = await api.post('/usuarios', userData);
            return data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [USUARIOS_KEY] });
        },
    });
}

// Actualizar usuario
export function useUpdateUsuario() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, ...userData }: UpdateUserRequest & { id: number }) => {
            const { data } = await api.put(`/usuarios/${id}`, userData);
            return data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [USUARIOS_KEY] });
        },
    });
}

// Eliminar usuario
export function useDeleteUsuario() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            const { data } = await api.delete(`/usuarios/${id}`);
            return data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [USUARIOS_KEY] });
        },
    });
}

// Asignar rol a usuario
export function useAssignRole() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ userId, role }: { userId: number; role: string }) => {
            const { data } = await api.patch(`/usuarios/${userId}/rol`, { role });
            return data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [USUARIOS_KEY] });
        },
    });
}

// Revocar rol de usuario
export function useRevokeRole() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ userId, role }: { userId: number; role: string }) => {
            const { data } = await api.delete(`/usuarios/${userId}/rol`, { data: { role } });
            return data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [USUARIOS_KEY] });
        },
    });
}
