import axios from 'axios';
import type { ApiError } from '../types/api';

export const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
    withCredentials: true,
    withXSRFToken: true,
});

export function apiMessage(error: unknown): string {
    if (axios.isAxiosError<ApiError>(error)) {
        const payload = error.response?.data;
        return Object.values(payload?.errors ?? {}).flat().join(' ') || payload?.message || 'La API no está disponible.';
    }
    return 'No se pudo completar la operación.';
}

export default api;
