import { useEffect, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import axios from 'axios';
import api from '../../lib/api';
import { useAuthStore } from '../../store/authStore';

export function AuthProvider({ children }: { children: ReactNode }) {
    const queryClient = useQueryClient();

    useEffect(() => {
        const controller = new AbortController();
        for (const key of ['token', 'user', 'auth-storage']) localStorage.removeItem(key);
        const unsubscribe = useAuthStore.subscribe((state, previous) => {
            if (previous.user && state.user?.id !== previous.user.id) queryClient.clear();
        });
        const interceptor = api.interceptors.response.use(undefined, (error: unknown) => {
            if (axios.isAxiosError(error) && error.response?.status === 401 && useAuthStore.getState().isAuthenticated) {
                useAuthStore.getState().reset();
            }
            return Promise.reject(error);
        });
        void useAuthStore.getState().checkAuth(controller.signal);
        return () => {
            controller.abort();
            unsubscribe();
            api.interceptors.response.eject(interceptor);
        };
    }, [queryClient]);

    return <>{children}</>;
}
