import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Matricula } from '../types/matricula';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'matriculas';

interface MatriculaFilters {
    page?: number;
    per_page?: number;
    search?: string;
    estudiante_id?: number;
    periodo_lectivo_id?: number;
    estado?: string;
}

export function useMatriculas(filters: MatriculaFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.estudiante_id) params.append('estudiante_id', filters.estudiante_id.toString());
            if (filters.periodo_lectivo_id) params.append('periodo_lectivo_id', filters.periodo_lectivo_id.toString());
            if (filters.estado) params.append('estado', filters.estado);

            const response = await api.get<PaginatedResponse<Matricula>>(`/matricula/matriculas?${params}`);
            return response.data;
        },
    });
}

export function useMatricula(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Matricula }>(`/matricula/matriculas/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateMatricula() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Matricula>) => {
            const response = await api.post<{ data: Matricula }>('/matricula/matriculas', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateMatricula() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Matricula> }) => {
            const response = await api.put<{ data: Matricula }>(`/matricula/matriculas/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteMatricula() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/matricula/matriculas/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
