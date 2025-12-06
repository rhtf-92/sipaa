import { createBrowserRouter, Navigate } from 'react-router-dom';
import { lazy, Suspense } from 'react';
import { DashboardLayout } from '../components/layout';

// Lazy loaded pages
const LoginPage = lazy(() => import('../pages/auth/LoginPage').then(m => ({ default: m.LoginPage })));
const DashboardPage = lazy(() => import('../pages/dashboard/DashboardPage').then(m => ({ default: m.DashboardPage })));

// Institución
const SedesPage = lazy(() => import('../pages/institucion/SedesPage').then(m => ({ default: m.SedesPage })));
const ProgramasPage = lazy(() => import('../pages/institucion/ProgramasPage').then(m => ({ default: m.ProgramasPage })));
const PeriodosPage = lazy(() => import('../pages/institucion/PeriodosPage').then(m => ({ default: m.PeriodosPage })));
const TurnosPage = lazy(() => import('../pages/institucion/TurnosPage').then(m => ({ default: m.TurnosPage })));
const AmbientesPage = lazy(() => import('../pages/institucion/AmbientesPage').then(m => ({ default: m.AmbientesPage })));

// Matrícula
const EstudiantesPage = lazy(() => import('../pages/matricula/EstudiantesPage').then(m => ({ default: m.EstudiantesPage })));
const MatriculasPage = lazy(() => import('../pages/matricula/MatriculasPage').then(m => ({ default: m.MatriculasPage })));
const ConstanciasPage = lazy(() => import('../pages/matricula/ConstanciasPage').then(m => ({ default: m.ConstanciasPage })));

// Planificación
const DocentesPage = lazy(() => import('../pages/planificacion/DocentesPage').then(m => ({ default: m.DocentesPage })));
const UnidadesDidacticasPage = lazy(() => import('../pages/planificacion/UnidadesDidacticasPage').then(m => ({ default: m.UnidadesDidacticasPage })));
const HorariosPage = lazy(() => import('../pages/planificacion/HorariosPage').then(m => ({ default: m.HorariosPage })));

// Admisión
const ProcesosAdmisionPage = lazy(() => import('../pages/admision/ProcesosAdmisionPage').then(m => ({ default: m.ProcesosAdmisionPage })));
const ModalidadesPage = lazy(() => import('../pages/admision/ModalidadesPage').then(m => ({ default: m.ModalidadesPage })));
const PostulantesPage = lazy(() => import('../pages/admision/PostulantesPage').then(m => ({ default: m.PostulantesPage })));

// Evaluación
const NotasPage = lazy(() => import('../pages/evaluacion/NotasPage').then(m => ({ default: m.NotasPage })));
const AsistenciaPage = lazy(() => import('../pages/evaluacion/AsistenciaPage').then(m => ({ default: m.AsistenciaPage })));
const CierrePeriodoPage = lazy(() => import('../pages/evaluacion/CierrePeriodoPage').then(m => ({ default: m.CierrePeriodoPage })));

// Reportes y Configuración
const ReportesPage = lazy(() => import('../pages/reportes/ReportesPage').then(m => ({ default: m.ReportesPage })));
const ConfiguracionPage = lazy(() => import('../pages/configuracion/ConfiguracionPage').then(m => ({ default: m.ConfiguracionPage })));
const UsuariosPage = lazy(() => import('../pages/configuracion/UsuariosPage').then(m => ({ default: m.UsuariosPage })));
const RolesPage = lazy(() => import('../pages/configuracion/RolesPage').then(m => ({ default: m.RolesPage })));

// Protected Route Wrapper
import type { ReactNode } from 'react';
import { useAuthStore } from '../store/authStore';

function ProtectedRoute({ children }: { children: ReactNode }) {
    const { isAuthenticated } = useAuthStore();
    if (!isAuthenticated) {
        return <Navigate to="/login" replace />;
    }
    return <>{children}</>;
}

function PublicRoute({ children }: { children: ReactNode }) {
    const { isAuthenticated } = useAuthStore();
    if (isAuthenticated) {
        return <Navigate to="/dashboard" replace />;
    }
    return <>{children}</>;
}

// Loading component
function PageLoader() {
    return (
        <div className="flex items-center justify-center min-h-[400px]">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
        </div>
    );
}

// Suspense wrapper
function SuspenseWrapper({ children }: { children: ReactNode }) {
    return <Suspense fallback={<PageLoader />}>{children}</Suspense>;
}

export const router = createBrowserRouter([
    {
        path: '/login',
        element: (
            <PublicRoute>
                <SuspenseWrapper>
                    <LoginPage />
                </SuspenseWrapper>
            </PublicRoute>
        ),
    },
    {
        path: '/',
        element: (
            <ProtectedRoute>
                <DashboardLayout />
            </ProtectedRoute>
        ),
        children: [
            {
                index: true,
                element: <Navigate to="/dashboard" replace />,
            },
            {
                path: 'dashboard',
                element: <SuspenseWrapper><DashboardPage /></SuspenseWrapper>,
            },
            // Institución
            {
                path: 'institucion/sedes',
                element: <SuspenseWrapper><SedesPage /></SuspenseWrapper>,
            },
            {
                path: 'institucion/programas',
                element: <SuspenseWrapper><ProgramasPage /></SuspenseWrapper>,
            },
            {
                path: 'institucion/periodos',
                element: <SuspenseWrapper><PeriodosPage /></SuspenseWrapper>,
            },
            {
                path: 'institucion/turnos',
                element: <SuspenseWrapper><TurnosPage /></SuspenseWrapper>,
            },
            {
                path: 'institucion/ambientes',
                element: <SuspenseWrapper><AmbientesPage /></SuspenseWrapper>,
            },
            // Planificación
            {
                path: 'planificacion/periodos-clases',
                element: <div className="p-6 bg-white rounded-xl">Periodos de Clases - En desarrollo</div>,
            },
            {
                path: 'planificacion/unidades-didacticas',
                element: <SuspenseWrapper><UnidadesDidacticasPage /></SuspenseWrapper>,
            },
            {
                path: 'planificacion/docentes',
                element: <SuspenseWrapper><DocentesPage /></SuspenseWrapper>,
            },
            {
                path: 'planificacion/horarios',
                element: <SuspenseWrapper><HorariosPage /></SuspenseWrapper>,
            },
            // Admisión
            {
                path: 'admision/procesos',
                element: <SuspenseWrapper><ProcesosAdmisionPage /></SuspenseWrapper>,
            },
            {
                path: 'admision/modalidades',
                element: <SuspenseWrapper><ModalidadesPage /></SuspenseWrapper>,
            },
            {
                path: 'admision/postulantes',
                element: <SuspenseWrapper><PostulantesPage /></SuspenseWrapper>,
            },
            // Matrícula
            {
                path: 'matricula/estudiantes',
                element: <SuspenseWrapper><EstudiantesPage /></SuspenseWrapper>,
            },
            {
                path: 'matricula/matriculas',
                element: <SuspenseWrapper><MatriculasPage /></SuspenseWrapper>,
            },
            {
                path: 'matricula/constancias',
                element: <SuspenseWrapper><ConstanciasPage /></SuspenseWrapper>,
            },
            // Evaluación
            {
                path: 'evaluacion/evaluaciones',
                element: <div className="p-6 bg-white rounded-xl">Gestión de Evaluaciones - En desarrollo</div>,
            },
            {
                path: 'evaluacion/notas',
                element: <SuspenseWrapper><NotasPage /></SuspenseWrapper>,
            },
            {
                path: 'evaluacion/asistencias',
                element: <SuspenseWrapper><AsistenciaPage /></SuspenseWrapper>,
            },
            {
                path: 'evaluacion/cierres',
                element: <SuspenseWrapper><CierrePeriodoPage /></SuspenseWrapper>,
            },
            // Reportes
            {
                path: 'reportes',
                element: <SuspenseWrapper><ReportesPage /></SuspenseWrapper>,
            },
            // Configuración
            {
                path: 'configuracion',
                element: <SuspenseWrapper><ConfiguracionPage /></SuspenseWrapper>,
            },
            {
                path: 'configuracion/usuarios',
                element: <SuspenseWrapper><UsuariosPage /></SuspenseWrapper>,
            },
            {
                path: 'configuracion/roles',
                element: <SuspenseWrapper><RolesPage /></SuspenseWrapper>,
            },
        ],
    },
    {
        path: '*',
        element: <Navigate to="/dashboard" replace />,
    },
]);
