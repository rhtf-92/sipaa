import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { ProgramaEstudio } from '../types/institucion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'programas';

interface ProgramaFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
}

export function useProgramas(filters: ProgramaFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());

            const response = await api.get<PaginatedResponse<ProgramaEstudio>>(`/institucion/programas?${params}`);
            return response.data;
        },
    });
}

export function usePrograma(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: ProgramaEstudio }>(`/institucion/programas/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreatePrograma() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<ProgramaEstudio>) => {
            const response = await api.post<{ data: ProgramaEstudio }>('/institucion/programas', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdatePrograma() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<ProgramaEstudio> }) => {
            const response = await api.put<{ data: ProgramaEstudio }>(`/institucion/programas/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeletePrograma() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/institucion/programas/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
