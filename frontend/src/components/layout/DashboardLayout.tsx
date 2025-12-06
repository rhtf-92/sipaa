import { Outlet } from 'react-router-dom';
import { Sidebar } from './Sidebar';
import { GlobalSearch } from './GlobalSearch';
import { NotificationBell } from './NotificationBell';
import { useAuthStore } from '../../store/authStore';
import { User, ChevronDown, LogOut, Settings } from 'lucide-react';
import { useState } from 'react';

export function DashboardLayout() {
    const { user, logout } = useAuthStore();
    const [showUserMenu, setShowUserMenu] = useState(false);

    return (
        <div className="min-h-screen bg-gray-100">
            <Sidebar />

            <div className="ml-64">
                {/* Header */}
                <header className="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 sticky top-0 z-30">
                    <div className="flex items-center gap-4 flex-1">
                        <GlobalSearch />
                    </div>

                    <div className="flex items-center gap-3">
                        <NotificationBell />

                        {/* User Menu */}
                        <div className="relative">
                            <button
                                onClick={() => setShowUserMenu(!showUserMenu)}
                                className="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-100 transition-colors"
                            >
                                <div className="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                    <User className="text-blue-600" size={16} />
                                </div>
                                <div className="text-left hidden sm:block">
                                    <p className="text-sm font-medium text-gray-700">
                                        {user?.name || 'Usuario'}
                                    </p>
                                    <p className="text-xs text-gray-500">
                                        {user?.roles?.[0] || 'Sin rol'}
                                    </p>
                                </div>
                                <ChevronDown className="text-gray-400" size={16} />
                            </button>

                            {showUserMenu && (
                                <>
                                    <div
                                        className="fixed inset-0 z-40"
                                        onClick={() => setShowUserMenu(false)}
                                    />
                                    <div className="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border border-gray-200 z-50 animate-scale-in">
                                        <div className="py-2">
                                            <a
                                                href="/configuracion"
                                                className="flex items-center gap-2 px-4 py-2 text-gray-700 hover:bg-gray-50"
                                            >
                                                <Settings size={16} />
                                                Configuración
                                            </a>
                                            <button
                                                onClick={() => logout()}
                                                className="w-full flex items-center gap-2 px-4 py-2 text-red-600 hover:bg-red-50"
                                            >
                                                <LogOut size={16} />
                                                Cerrar Sesión
                                            </button>
                                        </div>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                </header>

                {/* Main Content */}
                <main className="p-6">
                    <Outlet />
                </main>
            </div>
        </div>
    );
}
