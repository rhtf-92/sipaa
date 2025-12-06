import { create } from 'zustand';
import { persist } from 'zustand/middleware';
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
    token: string | null;
    isAuthenticated: boolean;
    isLoading: boolean;
    login: (email: string, password: string) => Promise<void>;
    logout: () => Promise<void>;
    checkAuth: () => Promise<void>;
    hasPermission: (permission: string) => boolean;
    hasRole: (role: string) => boolean;
}

export const useAuthStore = create<AuthState>()(
    persist(
        (set, get) => ({
            user: null,
            token: null,
            isAuthenticated: false,
            isLoading: true,

            login: async (email: string, password: string) => {
                try {
                    // Obtener CSRF cookie primero
                    await api.get('/sanctum/csrf-cookie', { baseURL: 'http://localhost:8000' });

                    const response = await api.post('/login', { email, password });
                    const { user, token } = response.data;

                    localStorage.setItem('token', token);
                    set({ user, token, isAuthenticated: true });
                } catch (error) {
                    throw error;
                }
            },

            logout: async () => {
                try {
                    await api.post('/logout');
                } finally {
                    localStorage.removeItem('token');
                    set({ user: null, token: null, isAuthenticated: false });
                }
            },

            checkAuth: async () => {
                const token = localStorage.getItem('token');
                if (!token) {
                    set({ isLoading: false, isAuthenticated: false });
                    return;
                }

                try {
                    const response = await api.get('/user');
                    set({ user: response.data, isAuthenticated: true, isLoading: false });
                } catch {
                    localStorage.removeItem('token');
                    set({ user: null, token: null, isAuthenticated: false, isLoading: false });
                }
            },

            hasPermission: (permission: string) => {
                const user = get().user;
                if (!user) return false;
                return user.permissions?.includes(permission) || false;
            },

            hasRole: (role: string) => {
                const user = get().user;
                if (!user) return false;
                return user.roles?.includes(role) || false;
            },
        }),
        {
            name: 'auth-storage',
            partialize: (state) => ({ token: state.token }),
        }
    )
);
