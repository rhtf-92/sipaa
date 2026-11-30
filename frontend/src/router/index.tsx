import { createBrowserRouter, Navigate, RouterProvider } from 'react-router-dom';
import { lazy, Suspense } from 'react';
import { DashboardLayout } from '../components/layout';

// Lazy loaded pages
const LoginPage = lazy(() => import('../pages/auth/LoginPage').then(m => ({ default: m.LoginPage })));
const DashboardPage = lazy(() => import('../pages/dashboard/DashboardPage').then(m => ({ default: m.DashboardPage })));

// Institución
const SedesPage = lazy(() => import('../pages/institucion/SedesPage').then(m => ({ default: m.SedesPage })));
const ProgramasPage = lazy(() => import('../pages/institucion/ProgramasPage').then(m => ({ default: m.ProgramasPage })));
const PlanesPage = lazy(() => import('../pages/institucion/PlanesPage').then(m => ({ default: m.PlanesPage })));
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
const PeriodosClasesPage = lazy(() => import('../pages/planificacion/PeriodosClasesPage').then(m => ({ default: m.PeriodosClasesPage })));
const HorariosPage = lazy(() => import('../pages/planificacion/HorariosPage').then(m => ({ default: m.HorariosPage })));

// Admisión
const ProcesosAdmisionPage = lazy(() => import('../pages/admision/ProcesosAdmisionPage').then(m => ({ default: m.ProcesosAdmisionPage })));
const ModalidadesPage = lazy(() => import('../pages/admision/ModalidadesPage').then(m => ({ default: m.ModalidadesPage })));
const MetasAdmisionPage = lazy(() => import('../pages/admision/MetasAdmisionPage').then(m => ({ default: m.MetasAdmisionPage })));
const PostulantesPage = lazy(() => import('../pages/admision/PostulantesPage').then(m => ({ default: m.PostulantesPage })));

// Evaluación
const EvaluacionesPage = lazy(() => import('../pages/evaluacion/EvaluacionesPage').then(m => ({ default: m.EvaluacionesPage })));
const NotasPage = lazy(() => import('../pages/evaluacion/NotasPage').then(m => ({ default: m.NotasPage })));
const AsistenciaPage = lazy(() => import('../pages/evaluacion/AsistenciaPage').then(m => ({ default: m.AsistenciaPage })));
const CierrePeriodoPage = lazy(() => import('../pages/evaluacion/CierrePeriodoPage').then(m => ({ default: m.CierrePeriodoPage })));

// Reportes y Configuración
const ReportesPage = lazy(() => import('../pages/reportes/ReportesPage').then(m => ({ default: m.ReportesPage })));
const UsuariosPage = lazy(() => import('../pages/configuracion/UsuariosPage').then(m => ({ default: m.UsuariosPage })));
const RolesPage = lazy(() => import('../pages/configuracion/RolesPage').then(m => ({ default: m.RolesPage })));

// Protected Route Wrapper
import type { ReactNode } from 'react';
import { useAuthStore } from '../store/authStore';

function ProtectedRoute({ children }: { children: ReactNode }) {
    const { isAuthenticated, isLoading } = useAuthStore();
    if (isLoading) return <PageLoader />;
    if (!isAuthenticated) {
        return <Navigate to="/login" replace />;
    }
    return <>{children}</>;
}

function PublicRoute({ children }: { children: ReactNode }) {
    const { isAuthenticated, isLoading } = useAuthStore();
    if (isLoading) return <PageLoader />;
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

function PageAccess({ permissions, children }: { permissions: string[]; children: ReactNode }) {
    const can = useAuthStore((state) => state.hasPermission);
    useAuthStore((state) => state.user);

    if (!permissions.some(can)) {
        return <p role="alert" className="rounded bg-white p-6">No tiene acceso a esta página.</p>;
    }
    return <SuspenseWrapper>{children}</SuspenseWrapper>;
}

const router = createBrowserRouter([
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
                element: <PageAccess permissions={["ver_sedes"]}><SedesPage /></PageAccess>,
            },
            {
                path: 'institucion/programas',
                element: <PageAccess permissions={["ver_programas"]}><ProgramasPage /></PageAccess>,
            },
            {
                path: 'institucion/periodos',
                element: <PageAccess permissions={["ver_periodos"]}><PeriodosPage /></PageAccess>,
            },
            {
                path: 'institucion/turnos',
                element: <PageAccess permissions={["ver_turnos"]}><TurnosPage /></PageAccess>,
            },
            {
                path: 'institucion/ambientes',
                element: <PageAccess permissions={["ver_ambientes"]}><AmbientesPage /></PageAccess>,
            },
            { path: 'institucion/planes', element: <PageAccess permissions={['ver_planes']}><PlanesPage /></PageAccess> },
            // Planificación
            {
                path: 'planificacion/periodos-clases',
                element: <PageAccess permissions={["ver_periodos_clases"]}><PeriodosClasesPage /></PageAccess>,
            },
            {
                path: 'planificacion/unidades-didacticas',
                element: <PageAccess permissions={["ver_unidades_didacticas"]}><UnidadesDidacticasPage /></PageAccess>,
            },
            {
                path: 'planificacion/docentes',
                element: <PageAccess permissions={["ver_docentes"]}><DocentesPage /></PageAccess>,
            },
            {
                path: 'planificacion/horarios',
                element: <PageAccess permissions={["ver_horarios"]}><HorariosPage /></PageAccess>,
            },
            // Admisión
            {
                path: 'admision/procesos',
                element: <PageAccess permissions={["ver_procesos_admision"]}><ProcesosAdmisionPage /></PageAccess>,
            },
            {
                path: 'admision/modalidades',
                element: <PageAccess permissions={["ver_modalidades"]}><ModalidadesPage /></PageAccess>,
            },
            {
                path: 'admision/postulantes',
                element: <PageAccess permissions={["ver_postulantes"]}><PostulantesPage /></PageAccess>,
            },
            { path: 'admision/metas', element: <PageAccess permissions={['ver_metas_admision']}><MetasAdmisionPage /></PageAccess> },
            // Matrícula
            {
                path: 'matricula/estudiantes',
                element: <PageAccess permissions={["ver_estudiantes"]}><EstudiantesPage /></PageAccess>,
            },
            {
                path: 'matricula/matriculas',
                element: <PageAccess permissions={["ver_matriculas"]}><MatriculasPage /></PageAccess>,
            },
            {
                path: 'matricula/constancias',
                element: <PageAccess permissions={["ver_constancias"]}><ConstanciasPage /></PageAccess>,
            },
            // Evaluación
            {
                path: 'evaluacion/evaluaciones',
                element: <PageAccess permissions={["ver_evaluaciones"]}><EvaluacionesPage /></PageAccess>,
            },
            {
                path: 'evaluacion/notas',
                element: <PageAccess permissions={["ver_notas"]}><NotasPage /></PageAccess>,
            },
            {
                path: 'evaluacion/asistencias',
                element: <PageAccess permissions={["ver_asistencias"]}><AsistenciaPage /></PageAccess>,
            },
            {
                path: 'evaluacion/cierres',
                element: <PageAccess permissions={["ver_cierres_periodo"]}><CierrePeriodoPage /></PageAccess>,
            },
            // Reportes
            {
                path: 'reportes',
                element: <PageAccess permissions={["ver_reportes_matricula", "ver_reportes_admision", "ver_reportes_evaluacion"]}><ReportesPage /></PageAccess>,
            },
            // Configuración
            {
                path: 'configuracion',
                element: <PageAccess permissions={["ver_usuarios"]}><Navigate to="/configuracion/usuarios" replace /></PageAccess>,
            },
            {
                path: 'configuracion/usuarios',
                element: <PageAccess permissions={["ver_usuarios"]}><UsuariosPage /></PageAccess>,
            },
            {
                path: 'configuracion/roles',
                element: <PageAccess permissions={["ver_usuarios"]}><RolesPage /></PageAccess>,
            },
        ],
    },
    {
        path: '*',
        element: <Navigate to="/dashboard" replace />,
    },
]);

export function AppRouter() {
    return <RouterProvider router={router} />;
}
