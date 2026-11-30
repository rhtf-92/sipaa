import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Modalidad } from '../types/admision';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'modalidades';

interface ModalidadFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
}

export function useModalidades(filters: ModalidadFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo ? '1' : '0');

            const response = await api.get<PaginatedResponse<Modalidad>>(`/admision/modalidades?${params}`);
            return response.data;
        },
    });
}

export function useModalidad(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Modalidad }>(`/admision/modalidades/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateModalidad() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Modalidad>) => {
            const response = await api.post<{ data: Modalidad }>('/admision/modalidades', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateModalidad() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Modalidad> }) => {
            const response = await api.put<{ data: Modalidad }>(`/admision/modalidades/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteModalidad() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/admision/modalidades/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
