import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '../lib/api';
import type { Turno } from '../types/institucion';
import type { PaginatedResponse } from '../types/api';

const QUERY_KEY = 'turnos';

interface TurnoFilters {
    page?: number;
    per_page?: number;
    search?: string;
    activo?: boolean;
}

export function useTurnos(filters: TurnoFilters = {}) {
    return useQuery({
        queryKey: [QUERY_KEY, filters],
        queryFn: async () => {
            const params = new URLSearchParams();
            if (filters.page) params.append('page', filters.page.toString());
            if (filters.per_page) params.append('per_page', filters.per_page.toString());
            if (filters.search) params.append('search', filters.search);
            if (filters.activo !== undefined) params.append('activo', filters.activo.toString());

            const response = await api.get<PaginatedResponse<Turno>>(`/institucion/turnos?${params}`);
            return response.data;
        },
    });
}

export function useTurno(id: number) {
    return useQuery({
        queryKey: [QUERY_KEY, id],
        queryFn: async () => {
            const response = await api.get<{ data: Turno }>(`/institucion/turnos/${id}`);
            return response.data.data;
        },
        enabled: !!id,
    });
}

export function useCreateTurno() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (data: Partial<Turno>) => {
            const response = await api.post<{ data: Turno }>('/institucion/turnos', data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useUpdateTurno() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async ({ id, data }: { id: number; data: Partial<Turno> }) => {
            const response = await api.put<{ data: Turno }>(`/institucion/turnos/${id}`, data);
            return response.data.data;
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}

export function useDeleteTurno() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: async (id: number) => {
            await api.delete(`/institucion/turnos/${id}`);
        },
        onSuccess: () => {
            void queryClient.invalidateQueries({ queryKey: [QUERY_KEY] });
        },
    });
}
