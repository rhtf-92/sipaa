import { useQuery } from '@tanstack/react-query';
import api from '../lib/api';

interface ReporteMatriculaResumen {
    total_matriculas: number;
    matriculas_activas: number;
    matriculas_pendientes: number;
    por_programa: Record<string, number>;
    por_ciclo: Record<string, number>;
}

interface ReporteAdmisionResumen {
    total_postulantes: number;
    postulantes_admitidos: number;
    por_modalidad: Record<string, number>;
    por_programa: Record<string, number>;
}

interface ReporteEvaluacionResumen {
    total_estudiantes: number;
    promedio_general: number;
    aprobados: number;
    desaprobados: number;
}

export function useReporteMatricula() {
    return useQuery({
        queryKey: ['reportes', 'matricula', 'resumen'],
        queryFn: async () => {
            const response = await api.get<{ data: ReporteMatriculaResumen }>('/reportes/matricula/resumen');
            return response.data.data;
        },
    });
}

export function useReporteAdmision() {
    return useQuery({
        queryKey: ['reportes', 'admision', 'resumen'],
        queryFn: async () => {
            const response = await api.get<{ data: ReporteAdmisionResumen }>('/reportes/admision/resumen');
            return response.data.data;
        },
    });
}

export function useReporteEvaluacion() {
    return useQuery({
        queryKey: ['reportes', 'evaluacion', 'resumen'],
        queryFn: async () => {
            const response = await api.get<{ data: ReporteEvaluacionResumen }>('/reportes/evaluacion/resumen');
            return response.data.data;
        },
    });
}
