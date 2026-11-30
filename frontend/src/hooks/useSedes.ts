import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Sede } from '../types/institucion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'sedes';

interface SedeFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
}

export function useSedes(filters: SedeFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());

            const response = await api.get<PaginatedResponse<Sede>>(`/institucion/sedes?${params}`);
            return response.data;
        },
    });
}

export function useSede(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Sede }>(`/institucion/sedes/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateSede() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Sede>) => {
            const response = await api.post<{ data: Sede }>('/institucion/sedes', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateSede() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Sede> }) => {
            const response = await api.put<{ data: Sede }>(`/institucion/sedes/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteSede() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/institucion/sedes/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
