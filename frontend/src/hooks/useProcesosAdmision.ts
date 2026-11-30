import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { ProcesoAdmision } from '../types/admision';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'procesos-admision';

interface ProcesoFilters {
    page?: number;
    per_page?: number;
    search?: string;
    estado?: string;
    activo?: boolean;
}

export function useProcesosAdmision(filters: ProcesoFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.estado) params.append('estado', filters.estado);
            if (filters.activo !== undefined) params.append('activo', filters.activo ? '1' : '0');

            const response = await api.get<PaginatedResponse<ProcesoAdmision>>(`/admision/procesos?${params}`);
            return response.data;
        },
    });
}

export function useProcesoAdmision(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: ProcesoAdmision }>(`/admision/procesos/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateProcesoAdmision() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<ProcesoAdmision>) => {
            const response = await api.post<{ data: ProcesoAdmision }>('/admision/procesos', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateProcesoAdmision() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<ProcesoAdmision> }) => {
            const response = await api.put<{ data: ProcesoAdmision }>(`/admision/procesos/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteProcesoAdmision() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/admision/procesos/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
