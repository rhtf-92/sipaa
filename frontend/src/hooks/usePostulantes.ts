import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Postulante } from '../types/admision';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'postulantes';

interface PostulanteFilters {
    page?: number;
    per_page?: number;
    search?: string;
    proceso_admision_id?: number;
    modalidad_id?: number;
    programa_estudio_id?: number;
    estado?: string;
}

export function usePostulantes(filters: PostulanteFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.proceso_admision_id) params.append('proceso_admision_id', filters.proceso_admision_id.toString());
            if (filters.modalidad_id) params.append('modalidad_id', filters.modalidad_id.toString());
            if (filters.programa_estudio_id) params.append('programa_estudio_id', filters.programa_estudio_id.toString());
            if (filters.estado) params.append('estado', filters.estado);

            const response = await api.get<PaginatedResponse<Postulante>>(`/admision/postulantes?${params}`);
            return response.data;
        },
    });
}

export function usePostulante(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Postulante }>(`/admision/postulantes/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreatePostulante() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Postulante>) => {
            const response = await api.post<{ data: Postulante }>('/admision/postulantes', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdatePostulante() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Postulante> }) => {
            const response = await api.put<{ data: Postulante }>(`/admision/postulantes/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeletePostulante() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/admision/postulantes/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
