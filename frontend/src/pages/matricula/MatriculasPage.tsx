import { scalarText } from '../../lib/utils';
import { ResourcePage } from '../../components/academic/ResourcePage';
import { date, nested, number, periods, pick, shift, source, student, text, unit, years } from '../../components/academic/fields';
import { useQuery } from '@tanstack/react-query';
import api, { apiMessage } from '../../lib/api';
import type { ApiResponse } from '../../types/api';
import type { Row } from '../../components/academic/ResourceForm';

function EnrollmentDetail({ id }: { id: number }) {
    const { data, error, isPending } = useQuery({
        queryKey: ['resource', 'enrollment-detail', id],
        queryFn: async ({ signal }) => (await api.get<ApiResponse<Row>>('/matricula/matriculas/' + id, { signal })).data.data,
    });
    if (isPending) return <p role="status">Cargando matrícula…</p>;
    if (error) return <p role="alert">{apiMessage(error)}</p>;
    const details = (data?.detalles ?? []) as Row[];
    return <>
        <p className="mb-4">Código {scalarText(data?.codigo_matricula)} · {scalarText(data?.estado)}</p>
        {details.length ? <ul className="list-disc space-y-2 pl-6">{details.map((detail) =>
            <li key={detail.id}>{nested(detail, 'unidad_didactica')} · {scalarText(detail.estado)} · Detalle {detail.id}</li>,
        )}</ul> : <p>Esta matrícula todavía no tiene unidades registradas.</p>}
    </>;
}

const fields = [
    student, years, { ...periods, required: false }, shift,
    number('ciclo', 'Ciclo', 1, 10, 1), text('seccion', 'Sección'),
    date('fecha_matricula', 'Fecha de matrícula'),
    pick('tipo', 'Tipo', ['Regular', 'Extemporanea', 'Reingreso', 'Traslado'], 'Regular'),
    pick('condicion', 'Condición', ['Nuevo', 'Promovido', 'Repitente', 'Reingresante'], 'Nuevo'),
    text('observaciones', 'Observaciones', false),
];

export function MatriculasPage() {
    return <ResourcePage title="Matrículas" endpoint="/matricula/matriculas" search
        createPermission="crear_matriculas" editPermission="editar_matriculas" deletePermission="eliminar_matriculas"
        columns={[
            { key: 'codigo_matricula', header: 'Código' },
            { key: 'estudiante', header: 'Estudiante', render: (row) => nested(row, 'estudiante', 'nombre_completo') },
            { key: 'periodo_lectivo', header: 'Periodo', render: (row) => nested(row, 'periodo_lectivo') },
            { key: 'seccion', header: 'Sección' }, { key: 'estado', header: 'Estado' },
        ]}
        fields={fields}
        actions={[
            { label: 'Ver matrícula', detail: (row) => <EnrollmentDetail id={row.id} /> },
            { label: 'Cambiar estado', permission: 'cambiar_estado_matricula', available: (row) => row.estado !== 'Anulado',
                fields: [pick('estado', 'Estado', ['Pendiente', 'Matriculado', 'Reservado', 'Anulado'])],
                run: (row, values) => api.patch('/matricula/matriculas/' + row.id + '/estado', values) },
            { label: 'Agregar unidad', permission: 'gestionar_unidades_matricula', available: (row) => row.estado !== 'Anulado',
                fields: [unit, source('horario_academico_id', 'Horario', '/planificacion/horarios', 'dia_semana', false)],
                run: (row, values) => api.post('/matricula/matriculas/' + row.id + '/agregar-unidad', values) },
            { label: 'Retirar unidad', permission: 'gestionar_unidades_matricula', available: (row) => row.estado !== 'Anulado',
                fields: [number('detalle_id', 'Código del detalle de matrícula')],
                run: (row, values) => api.post('/matricula/matriculas/' + row.id + '/retirar-unidad', values) },
        ]} />;
}
