import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Estudiante } from '../types/matricula';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'estudiantes';

interface EstudianteFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
    programa_estudio_id?: number;
    sede_id?: number;
    estado?: string;
}

export function useEstudiantes(filters: EstudianteFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());
            if (filters.programa_estudio_id) params.append('programa_estudio_id', filters.programa_estudio_id.toString());
            if (filters.sede_id) params.append('sede_id', filters.sede_id.toString());
            if (filters.estado) params.append('estado', filters.estado);

            const response = await api.get<PaginatedResponse<Estudiante>>(`/matricula/estudiantes?${params}`);
            return response.data;
        },
    });
}

export function useEstudiante(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Estudiante }>(`/matricula/estudiantes/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateEstudiante() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Estudiante>) => {
            const response = await api.post<{ data: Estudiante }>('/matricula/estudiantes', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateEstudiante() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Estudiante> }) => {
            const response = await api.put<{ data: Estudiante }>(`/matricula/estudiantes/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteEstudiante() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/matricula/estudiantes/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
