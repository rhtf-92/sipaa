import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Docente } from '../types/planificacion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'docentes';

interface DocenteFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
    estado?: string;
    especialidad?: string;
}

export function useDocentes(filters: DocenteFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());
            if (filters.estado) params.append('estado', filters.estado);
            if (filters.especialidad) params.append('especialidad', filters.especialidad);

            const response = await api.get<PaginatedResponse<Docente>>(`/planificacion/docentes?${params}`);
            return response.data;
        },
    });
}

export function useDocente(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Docente }>(`/planificacion/docentes/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateDocente() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Docente>) => {
            const response = await api.post<{ data: Docente }>('/planificacion/docentes', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateDocente() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Docente> }) => {
            const response = await api.put<{ data: Docente }>(`/planificacion/docentes/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteDocente() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/planificacion/docentes/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
