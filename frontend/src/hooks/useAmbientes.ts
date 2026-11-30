import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Ambiente } from '../types/institucion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'ambientes';

interface AmbienteFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
    sede_id?: number;
    tipo?: string;
}

export function useAmbientes(filters: AmbienteFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());
            if (filters.sede_id) params.append('sede_id', filters.sede_id.toString());
            if (filters.tipo) params.append('tipo', filters.tipo);

            const response = await api.get<PaginatedResponse<Ambiente>>(`/institucion/ambientes?${params}`);
            return response.data;
        },
    });
}

export function useAmbiente(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Ambiente }>(`/institucion/ambientes/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateAmbiente() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Ambiente>) => {
            const response = await api.post<{ data: Ambiente }>('/institucion/ambientes', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateAmbiente() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Ambiente> }) => {
            const response = await api.put<{ data: Ambiente }>(`/institucion/ambientes/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteAmbiente() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/institucion/ambientes/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
