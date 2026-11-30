import { Link } from 'react-router-dom';
import { ReportOverview } from '../reportes/ReportesPage';
import { useAuthStore } from '../../store/authStore';

const modules = [
    { label: 'Horarios', path: '/planificacion/horarios', permission: 'ver_horarios' },
    { label: 'Postulantes', path: '/admision/postulantes', permission: 'ver_postulantes' },
    { label: 'Matrículas', path: '/matricula/matriculas', permission: 'ver_matriculas' },
    { label: 'Notas', path: '/evaluacion/notas', permission: 'ver_notas' },
    { label: 'Asistencia', path: '/evaluacion/asistencias', permission: 'ver_asistencias' },
    { label: 'Cierre de periodo', path: '/evaluacion/cierres', permission: 'ver_cierres_periodo' },
];

export function DashboardPage() {
    const { user, hasPermission } = useAuthStore();
    return <div className="space-y-6">
        <h1 className="text-2xl font-bold text-gray-900">Bienvenido, {user?.name}</h1>
        <ReportOverview />
        <nav aria-label="Accesos académicos" className="flex flex-wrap gap-3">
            {modules.filter((module) => hasPermission(module.permission)).map((module) =>
                <Link key={module.path} to={module.path} className="rounded-lg border border-gray-200 bg-white px-4 py-3 font-medium text-blue-700 hover:border-blue-500">
                    {module.label}
                </Link>,
            )}
        </nav>
    </div>;
}
