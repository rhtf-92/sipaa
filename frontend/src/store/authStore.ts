import { create } from 'zustand';
import api from '../lib/api';

export interface User {
    id: number;
    name: string;
    email: string;
    roles: string[];
    permissions: string[];
}

interface AuthState {
    user: User | null;
    isAuthenticated: boolean;
    isLoading: boolean;
    login: (email: string, password: string) => Promise<void>;
    logout: () => Promise<void>;
    checkAuth: (signal?: AbortSignal) => Promise<void>;
    reset: () => void;
    hasPermission: (permission: string) => boolean;
    hasRole: (role: string) => boolean;
}

export const useAuthStore = create<AuthState>((set, get) => ({
    user: null,
    isAuthenticated: false,
    isLoading: true,

    login: async (email, password) => {
        await api.get('/sanctum/csrf-cookie', { baseURL: '/' });
        const { data } = await api.post<{ user: User }>('/auth/login', { email, password }, { baseURL: '/' });
        set({ user: data.user, isAuthenticated: true, isLoading: false });
    },

    logout: async () => {
        try {
            await api.post('/auth/logout', null, { baseURL: '/' });
        } finally {
            get().reset();
        }
    },

    checkAuth: async (signal) => {
        try {
            const { data } = await api.get<{ user: User }>('/me', { signal });
            if (!signal?.aborted) set({ user: data.user, isAuthenticated: true, isLoading: false });
        } catch {
            if (!signal?.aborted) get().reset();
        }
    },

    reset: () => set({ user: null, isAuthenticated: false, isLoading: false }),
    hasPermission: (permission) => {
        const user = get().user;
        return user?.roles.includes('Super Administrador') === true || user?.permissions.includes(permission) === true;
    },
    hasRole: (role) => get().user?.roles.includes(role) === true,
}));
