import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { PeriodoLectivo } from '../types/institucion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'periodos';

interface PeriodoFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
    estado?: string;
}

export function usePeriodos(filters: PeriodoFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());
            if (filters.estado) params.append('estado', filters.estado);

            const response = await api.get<PaginatedResponse<PeriodoLectivo>>(`/institucion/periodos?${params}`);
            return response.data;
        },
    });
}

export function usePeriodo(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: PeriodoLectivo }>(`/institucion/periodos/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreatePeriodo() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<PeriodoLectivo>) => {
            const response = await api.post<{ data: PeriodoLectivo }>('/institucion/periodos', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdatePeriodo() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<PeriodoLectivo> }) => {
            const response = await api.put<{ data: PeriodoLectivo }>(`/institucion/periodos/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeletePeriodo() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/institucion/periodos/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
