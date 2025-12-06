import { useNavigate } from 'react-router-dom';
import { Card, CardContent, CardHeader, CardTitle, StatCard, StatGrid } from '../../components/ui';
import { useAuthStore } from '../../store/authStore';
import {
    Users,
    GraduationCap,
    FileCheck,
    TrendingUp,
    Calendar,
    Clock,
    UserPlus,
    BarChart3,
} from 'lucide-react';

const recentActivity = [
    { action: 'Nueva matrícula registrada', user: 'Juan Pérez', time: 'Hace 5 min', type: 'success' },
    { action: 'Notas actualizadas', user: 'María López', time: 'Hace 15 min', type: 'info' },
    { action: 'Postulante inscrito', user: 'Carlos García', time: 'Hace 30 min', type: 'warning' },
    { action: 'Constancia generada', user: 'Ana Torres', time: 'Hace 1 hora', type: 'info' },
    { action: 'Periodo académico actualizado', user: 'Admin', time: 'Hace 2 horas', type: 'success' },
];

const upcomingEvents = [
    { title: 'Cierre de inscripciones', date: '15 Dic 2024', type: 'danger' },
    { title: 'Inicio de clases 2025-I', date: '06 Ene 2025', type: 'info' },
    { title: 'Entrega de notas parciales', date: '20 Dic 2024', type: 'warning' },
];

export function DashboardPage() {
    const { user } = useAuthStore();
    const navigate = useNavigate();

    const getGreeting = () => {
        const hour = new Date().getHours();
        if (hour < 12) return 'Buenos días';
        if (hour < 18) return 'Buenas tardes';
        return 'Buenas noches';
    };

    return (
        <div className="space-y-6">
            {/* Welcome Header */}
            <div className="bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl p-6 text-white">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold">
                            {getGreeting()}, {user?.name?.split(' ')[0] || 'Usuario'}! 👋
                        </h1>
                        <p className="text-blue-100 mt-1">
                            Aquí tienes un resumen del sistema SIPAA
                        </p>
                    </div>
                    <div className="flex items-center gap-2 text-blue-100 bg-blue-500/30 px-4 py-2 rounded-lg">
                        <Calendar size={18} />
                        <span className="text-sm font-medium">
                            {new Date().toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long' })}
                        </span>
                    </div>
                </div>
            </div>

            {/* Stats Grid */}
            <StatGrid columns={4}>
                <StatCard
                    title="Estudiantes Activos"
                    value="1,234"
                    icon={<Users size={24} />}
                    color="blue"
                    trend={{ value: 12, label: 'vs mes anterior' }}
                    onClick={() => navigate('/matricula/estudiantes')}
                />
                <StatCard
                    title="Matriculados"
                    value="987"
                    icon={<GraduationCap size={24} />}
                    color="green"
                    trend={{ value: 8, label: 'vs mes anterior' }}
                    onClick={() => navigate('/matricula/matriculas')}
                />
                <StatCard
                    title="Postulantes"
                    value="456"
                    icon={<FileCheck size={24} />}
                    color="purple"
                    trend={{ value: -5, label: 'vs mes anterior' }}
                    onClick={() => navigate('/admision/postulantes')}
                />
                <StatCard
                    title="Tasa Aprobación"
                    value="87%"
                    icon={<TrendingUp size={24} />}
                    color="orange"
                    trend={{ value: 3, label: 'vs periodo anterior' }}
                    onClick={() => navigate('/reportes')}
                />
            </StatGrid>

            {/* Content Grid */}
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* Recent Activity */}
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Clock size={20} className="text-blue-600" />
                            Actividad Reciente
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <ul className="divide-y divide-gray-100">
                            {recentActivity.map((activity, index) => (
                                <li key={index} className="px-6 py-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                                    <div className="flex items-center gap-3">
                                        <div className={`w-2 h-2 rounded-full ${activity.type === 'success' ? 'bg-green-500' :
                                            activity.type === 'warning' ? 'bg-yellow-500' : 'bg-blue-500'
                                            }`}></div>
                                        <div>
                                            <p className="text-sm font-medium text-gray-900">{activity.action}</p>
                                            <p className="text-sm text-gray-500">{activity.user}</p>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-1 text-xs text-gray-400">
                                        <Clock size={12} />
                                        <span>{activity.time}</span>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                {/* Upcoming Events */}
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Calendar size={20} className="text-purple-600" />
                            Próximos Eventos
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul className="space-y-3">
                            {upcomingEvents.map((event, index) => (
                                <li key={index} className="p-3 bg-gray-50 rounded-lg">
                                    <p className="font-medium text-gray-900 text-sm">{event.title}</p>
                                    <p className={`text-xs mt-1 ${event.type === 'danger' ? 'text-red-600' :
                                        event.type === 'warning' ? 'text-yellow-600' : 'text-blue-600'
                                        }`}>
                                        {event.date}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
            </div>

            {/* Quick Actions */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <BarChart3 size={20} className="text-orange-600" />
                        Accesos Rápidos
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <button
                            onClick={() => navigate('/matricula/matriculas')}
                            className="p-4 bg-blue-50 hover:bg-blue-100 rounded-xl text-left transition-all hover:shadow-md group"
                        >
                            <GraduationCap className="text-blue-600 mb-2 group-hover:scale-110 transition-transform" size={24} />
                            <p className="font-medium text-gray-900">Nueva Matrícula</p>
                            <p className="text-sm text-gray-500">Registrar estudiante</p>
                        </button>
                        <button
                            onClick={() => navigate('/evaluacion/notas')}
                            className="p-4 bg-green-50 hover:bg-green-100 rounded-xl text-left transition-all hover:shadow-md group"
                        >
                            <FileCheck className="text-green-600 mb-2 group-hover:scale-110 transition-transform" size={24} />
                            <p className="font-medium text-gray-900">Registrar Notas</p>
                            <p className="text-sm text-gray-500">Actualizar calificaciones</p>
                        </button>
                        <button
                            onClick={() => navigate('/admision/postulantes')}
                            className="p-4 bg-purple-50 hover:bg-purple-100 rounded-xl text-left transition-all hover:shadow-md group"
                        >
                            <UserPlus className="text-purple-600 mb-2 group-hover:scale-110 transition-transform" size={24} />
                            <p className="font-medium text-gray-900">Ver Postulantes</p>
                            <p className="text-sm text-gray-500">Gestionar admisión</p>
                        </button>
                        <button
                            onClick={() => navigate('/reportes')}
                            className="p-4 bg-orange-50 hover:bg-orange-100 rounded-xl text-left transition-all hover:shadow-md group"
                        >
                            <TrendingUp className="text-orange-600 mb-2 group-hover:scale-110 transition-transform" size={24} />
                            <p className="font-medium text-gray-900">Ver Reportes</p>
                            <p className="text-sm text-gray-500">Estadísticas del sistema</p>
                        </button>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
