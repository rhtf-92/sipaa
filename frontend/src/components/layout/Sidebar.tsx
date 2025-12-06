import { Link, useLocation } from 'react-router-dom';
import { cn } from '../../lib/utils';
import { useAuthStore } from '../../store/authStore';
import {
    Home,
    Building2,
    Calendar,
    Users,
    GraduationCap,
    ClipboardCheck,
    BarChart3,
    Settings,
    LogOut,
    ChevronDown,
} from 'lucide-react';
import { useState } from 'react';

interface NavItem {
    label: string;
    href?: string;
    icon: React.ReactNode;
    permission?: string;
    children?: { label: string; href: string; permission?: string }[];
}

const navigation: NavItem[] = [
    { label: 'Dashboard', href: '/dashboard', icon: <Home size={20} /> },
    {
        label: 'Institución',
        icon: <Building2 size={20} />,
        children: [
            { label: 'Sedes', href: '/institucion/sedes', permission: 'ver_sedes' },
            { label: 'Programas', href: '/institucion/programas', permission: 'ver_programas' },
            { label: 'Periodos', href: '/institucion/periodos', permission: 'ver_periodos' },
            { label: 'Turnos', href: '/institucion/turnos', permission: 'ver_turnos' },
            { label: 'Ambientes', href: '/institucion/ambientes', permission: 'ver_ambientes' },
        ],
    },
    {
        label: 'Planificación',
        icon: <Calendar size={20} />,
        children: [
            { label: 'Periodos de Clase', href: '/planificacion/periodos-clases' },
            { label: 'Unidades Didácticas', href: '/planificacion/unidades-didacticas' },
            { label: 'Docentes', href: '/planificacion/docentes' },
            { label: 'Horarios', href: '/planificacion/horarios' },
        ],
    },
    {
        label: 'Admisión',
        icon: <Users size={20} />,
        children: [
            { label: 'Procesos', href: '/admision/procesos' },
            { label: 'Modalidades', href: '/admision/modalidades' },
            { label: 'Postulantes', href: '/admision/postulantes' },
        ],
    },
    {
        label: 'Matrícula',
        icon: <GraduationCap size={20} />,
        children: [
            { label: 'Estudiantes', href: '/matricula/estudiantes' },
            { label: 'Matrículas', href: '/matricula/matriculas' },
            { label: 'Constancias', href: '/matricula/constancias' },
        ],
    },
    {
        label: 'Evaluación',
        icon: <ClipboardCheck size={20} />,
        children: [
            { label: 'Evaluaciones', href: '/evaluacion/evaluaciones' },
            { label: 'Notas', href: '/evaluacion/notas' },
            { label: 'Asistencias', href: '/evaluacion/asistencias' },
            { label: 'Cierre Periodo', href: '/evaluacion/cierres' },
        ],
    },
    { label: 'Reportes', href: '/reportes', icon: <BarChart3 size={20} /> },
    { label: 'Configuración', href: '/configuracion', icon: <Settings size={20} /> },
];

export function Sidebar() {
    const location = useLocation();
    const { user, logout, hasPermission } = useAuthStore();
    const [openMenus, setOpenMenus] = useState<string[]>([]);

    const toggleMenu = (label: string) => {
        setOpenMenus((prev) =>
            prev.includes(label) ? prev.filter((m) => m !== label) : [...prev, label]
        );
    };

    const isActive = (href: string) => location.pathname === href;
    const isMenuActive = (children: NavItem['children']) =>
        children?.some((child) => location.pathname.startsWith(child.href));

    const canView = (item: { permission?: string }) => {
        if (!item.permission) return true;
        return hasPermission(item.permission);
    };

    return (
        <aside className="fixed left-0 top-0 h-screen w-64 bg-slate-900 text-white flex flex-col">
            {/* Logo */}
            <div className="h-16 flex items-center justify-center border-b border-slate-700">
                <h1 className="text-xl font-bold text-blue-400">SIPAA</h1>
            </div>

            {/* Navigation */}
            <nav className="flex-1 overflow-y-auto py-4 px-3">
                <ul className="space-y-1">
                    {navigation.map((item) => (
                        <li key={item.label}>
                            {item.href ? (
                                <Link
                                    to={item.href}
                                    className={cn(
                                        'flex items-center gap-3 px-3 py-2 rounded-lg transition-colors',
                                        isActive(item.href)
                                            ? 'bg-blue-600 text-white'
                                            : 'text-slate-300 hover:bg-slate-800'
                                    )}
                                >
                                    {item.icon}
                                    <span>{item.label}</span>
                                </Link>
                            ) : (
                                <>
                                    <button
                                        onClick={() => toggleMenu(item.label)}
                                        className={cn(
                                            'w-full flex items-center justify-between px-3 py-2 rounded-lg transition-colors',
                                            isMenuActive(item.children)
                                                ? 'bg-slate-800 text-white'
                                                : 'text-slate-300 hover:bg-slate-800'
                                        )}
                                    >
                                        <span className="flex items-center gap-3">
                                            {item.icon}
                                            <span>{item.label}</span>
                                        </span>
                                        <ChevronDown
                                            size={16}
                                            className={cn(
                                                'transition-transform',
                                                openMenus.includes(item.label) && 'rotate-180'
                                            )}
                                        />
                                    </button>
                                    {openMenus.includes(item.label) && item.children && (
                                        <ul className="mt-1 ml-4 space-y-1">
                                            {item.children.filter(canView).map((child) => (
                                                <li key={child.href}>
                                                    <Link
                                                        to={child.href}
                                                        className={cn(
                                                            'block px-3 py-2 rounded-lg text-sm transition-colors',
                                                            isActive(child.href)
                                                                ? 'bg-blue-600 text-white'
                                                                : 'text-slate-400 hover:bg-slate-800 hover:text-white'
                                                        )}
                                                    >
                                                        {child.label}
                                                    </Link>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </>
                            )}
                        </li>
                    ))}
                </ul>
            </nav>

            {/* User */}
            <div className="border-t border-slate-700 p-4">
                <div className="flex items-center gap-3 mb-3">
                    <div className="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center">
                        {user?.name?.charAt(0).toUpperCase() || 'U'}
                    </div>
                    <div className="flex-1 min-w-0">
                        <p className="text-sm font-medium truncate">{user?.name}</p>
                        <p className="text-xs text-slate-400 truncate">{user?.email}</p>
                    </div>
                </div>
                <button
                    onClick={() => logout()}
                    className="w-full flex items-center gap-2 px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 rounded-lg transition-colors"
                >
                    <LogOut size={16} />
                    Cerrar sesión
                </button>
            </div>
        </aside>
    );
}
