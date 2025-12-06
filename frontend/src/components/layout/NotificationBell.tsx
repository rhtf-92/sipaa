import { useState } from 'react';
import { Bell, Check, Clock } from 'lucide-react';

interface Notification {
    id: string;
    title: string;
    message: string;
    type: 'info' | 'warning' | 'success';
    time: string;
    read: boolean;
}

const mockNotifications: Notification[] = [
    { id: '1', title: 'Nueva matrícula', message: 'Juan García se ha matriculado en Computación', type: 'success', time: 'Hace 5 min', read: false },
    { id: '2', title: 'Periodo próximo a cerrar', message: 'El periodo 2024-II cerrará en 3 días', type: 'warning', time: 'Hace 1 hora', read: false },
    { id: '3', title: 'Actualización del sistema', message: 'Se realizó mantenimiento programado', type: 'info', time: 'Hace 2 horas', read: true },
];

export function NotificationBell() {
    const [isOpen, setIsOpen] = useState(false);
    const [notifications, setNotifications] = useState(mockNotifications);

    const unreadCount = notifications.filter(n => !n.read).length;

    const markAsRead = (id: string) => {
        setNotifications(prev =>
            prev.map(n => n.id === id ? { ...n, read: true } : n)
        );
    };

    const markAllAsRead = () => {
        setNotifications(prev => prev.map(n => ({ ...n, read: true })));
    };

    const typeColors = {
        info: 'bg-blue-100 text-blue-600',
        warning: 'bg-yellow-100 text-yellow-600',
        success: 'bg-green-100 text-green-600',
    };

    return (
        <div className="relative">
            <button
                onClick={() => setIsOpen(!isOpen)}
                className="relative p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
            >
                <Bell size={20} />
                {unreadCount > 0 && (
                    <span className="absolute top-1 right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center">
                        {unreadCount}
                    </span>
                )}
            </button>

            {isOpen && (
                <>
                    <div
                        className="fixed inset-0 z-40"
                        onClick={() => setIsOpen(false)}
                    />
                    <div className="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-gray-200 z-50 animate-scale-in">
                        <div className="flex items-center justify-between px-4 py-3 border-b">
                            <h3 className="font-semibold text-gray-900">Notificaciones</h3>
                            {unreadCount > 0 && (
                                <button
                                    onClick={markAllAsRead}
                                    className="text-sm text-blue-600 hover:text-blue-800"
                                >
                                    Marcar todas como leídas
                                </button>
                            )}
                        </div>

                        <div className="max-h-80 overflow-y-auto">
                            {notifications.length > 0 ? (
                                notifications.map((notification) => (
                                    <div
                                        key={notification.id}
                                        className={`px-4 py-3 border-b last:border-b-0 hover:bg-gray-50 transition-colors ${!notification.read ? 'bg-blue-50/50' : ''
                                            }`}
                                    >
                                        <div className="flex items-start gap-3">
                                            <div className={`p-1.5 rounded-lg ${typeColors[notification.type]}`}>
                                                {notification.type === 'success' && <Check size={14} />}
                                                {notification.type === 'warning' && <Clock size={14} />}
                                                {notification.type === 'info' && <Bell size={14} />}
                                            </div>
                                            <div className="flex-1 min-w-0">
                                                <p className="font-medium text-gray-900 text-sm">{notification.title}</p>
                                                <p className="text-sm text-gray-600 truncate">{notification.message}</p>
                                                <p className="text-xs text-gray-400 mt-1">{notification.time}</p>
                                            </div>
                                            {!notification.read && (
                                                <button
                                                    onClick={() => markAsRead(notification.id)}
                                                    className="text-gray-400 hover:text-blue-600"
                                                >
                                                    <Check size={14} />
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                ))
                            ) : (
                                <div className="py-8 text-center text-gray-500">
                                    <Bell className="mx-auto text-gray-300" size={32} />
                                    <p className="mt-2">No hay notificaciones</p>
                                </div>
                            )}
                        </div>

                        <div className="px-4 py-3 border-t bg-gray-50 rounded-b-xl">
                            <a
                                href="/configuracion"
                                className="text-sm text-blue-600 hover:text-blue-800 font-medium"
                            >
                                Ver todas las notificaciones
                            </a>
                        </div>
                    </div>
                </>
            )}
        </div>
    );
}
