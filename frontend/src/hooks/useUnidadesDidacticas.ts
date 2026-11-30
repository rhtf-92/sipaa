import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { UnidadDidactica } from '../types/planificacion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'unidades-didacticas';

interface UnidadFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
    programa_estudio_id?: number;
    ciclo?: number;
}

export function useUnidadesDidacticas(filters: UnidadFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());
            if (filters.programa_estudio_id) params.append('programa_estudio_id', filters.programa_estudio_id.toString());
            if (filters.ciclo) params.append('ciclo', filters.ciclo.toString());

            const response = await api.get<PaginatedResponse<UnidadDidactica>>(`/planificacion/unidades-didacticas?${params}`);
            return response.data;
        },
    });
}

export function useUnidadDidactica(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: UnidadDidactica }>(`/planificacion/unidades-didacticas/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateUnidadDidactica() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<UnidadDidactica>) => {
            const response = await api.post<{ data: UnidadDidactica }>('/planificacion/unidades-didacticas', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateUnidadDidactica() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<UnidadDidactica> }) => {
            const response = await api.put<{ data: UnidadDidactica }>(`/planificacion/unidades-didacticas/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteUnidadDidactica() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/planificacion/unidades-didacticas/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
