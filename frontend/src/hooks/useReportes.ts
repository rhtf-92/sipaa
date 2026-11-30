import { useQuery } from '@tanstack/react-query';
import api from '../lib/api';

type Breakdown = Record<string, number>;
type Summary = {
    total_matriculas?: number;
    por_estado?: Breakdown;
    total_postulantes?: number;
    total_notas_finales?: number;
    por_situacion?: Breakdown;
    promedio_general?: number | null;
    tasa_aprobacion?: number;
};

export function useReportSummary(
    area: 'matricula' | 'admision' | 'evaluacion',
    enabled = true,
) {
    return useQuery({
        queryKey: ['resource', 'reportes', area, 'resumen'],
        queryFn: async ({ signal }) => (await api.get<{ data: Summary }>('/reportes/' + area + '/resumen', { signal })).data.data,
        enabled,
    });
}
