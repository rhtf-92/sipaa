import { useReportSummary } from '../../hooks/useReportes';
import { useAuthStore } from '../../store/authStore';
import { apiMessage } from '../../lib/api';

const reports = [
    { area: 'matricula', title: 'Matrícula', permission: 'ver_reportes_matricula' },
    { area: 'admision', title: 'Admisión', permission: 'ver_reportes_admision' },
    { area: 'evaluacion', title: 'Evaluación', permission: 'ver_reportes_evaluacion' },
] as const;

function ReportCard({ area, title }: Pick<(typeof reports)[number], 'area' | 'title'>) {
    const report = useReportSummary(area);
    const data = report.data;
    const total = data?.total_matriculas ?? data?.total_postulantes ?? data?.total_notas_finales;
    const breakdown = data?.por_estado ?? data?.por_situacion;
    return <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <h2 className="text-lg font-semibold">{title}</h2>
        {report.isPending && <p role="status">Cargando…</p>}
        {report.isError && <p role="alert" className="text-red-700">{apiMessage(report.error)}</p>}
        {data && <>
            <p className="my-3 text-3xl font-bold">{total?.toLocaleString('es-PE') ?? '—'}</p>
            <dl className="space-y-2">
                {Object.entries(breakdown ?? {}).map(([label, count]) => <div key={label} className="flex justify-between gap-3">
                    <dt className="capitalize">{label}</dt><dd>{count.toLocaleString('es-PE')}</dd>
                </div>)}
                {area === 'evaluacion' && <div className="flex justify-between gap-3">
                    <dt>Promedio de notas cerradas</dt><dd>{data.promedio_general?.toFixed(2) ?? '—'}</dd>
                </div>}
            </dl>
        </>}
    </section>;
}

export function ReportOverview() {
    const can = useAuthStore((state) => state.hasPermission);
    const allowed = reports.filter((report) => can(report.permission));
    return allowed.length > 0
        ? <div className="grid gap-4 lg:grid-cols-3">
            {allowed.map((report) => <ReportCard key={report.area} {...report} />)}
        </div>
        : null;
}

export function ReportesPage() {
    return <div className="space-y-4">
        <h1 className="text-2xl font-bold text-gray-900">Reportes académicos</h1>
        <ReportOverview />
    </div>;
}
