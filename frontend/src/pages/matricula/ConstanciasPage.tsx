import { scalarText } from '../../lib/utils';
import { useQuery } from '@tanstack/react-query';
import { ResourcePage } from '../../components/academic/ResourcePage';
import { enrollment, nested, pick, student } from '../../components/academic/fields';
import { Button } from '../../components/ui';
import api, { apiMessage } from '../../lib/api';
import type { Row } from '../../components/academic/ResourceForm';
import type { ApiResponse } from '../../types/api';

const types = ['Constancia de Matrícula', 'Ficha de Matrícula', 'Constancia de Estudios'];

function DocumentFields({ value }: { value: unknown }) {
    if (Array.isArray(value)) {
        return <ol className="list-decimal space-y-2 pl-6">{value.map((item, index) =>
            <li key={index}><DocumentFields value={item} /></li>,
        )}</ol>;
    }
    if (typeof value === 'object' && value !== null) {
        return <dl className="space-y-2">{Object.entries(value).filter(([key]) => key !== 'titulo').map(([key, entry]) =>
            <div key={key} className="border-b border-gray-200 pb-2">
                <dt className="font-semibold capitalize">{key.replaceAll('_', ' ')}</dt>
                <dd><DocumentFields value={entry} /></dd>
            </div>,
        )}</dl>;
    }
    return <span>{value === null || value === undefined ? '—' : scalarText(value)}</span>;
}

function ConstanciaDetail({ id }: { id: number }) {
    const { data, error, isPending } = useQuery({
        queryKey: ['resource', 'constancia', id],
        queryFn: async ({ signal }) => (await api.get<ApiResponse<Row>>('/matricula/constancias/' + id, { signal })).data.data,
    });
    if (isPending) return <p role="status">Cargando constancia…</p>;
    if (error) return <p role="alert">{apiMessage(error)}</p>;
    let content: unknown;
    try {
        content = typeof data?.contenido === 'string' ? JSON.parse(data.contenido) : data?.contenido;
    } catch {
        content = data?.contenido;
    }

    return <>
        <article data-print-document className="space-y-3 bg-white p-3">
            <h2 className="text-xl font-bold">{scalarText(data?.tipo)}</h2>
            <p>Código {scalarText(data?.codigo)} · Emisión {scalarText(data?.fecha_emision)}</p>
            {data?.activo !== true && <p className="font-bold text-red-700">Documento anulado</p>}
            <DocumentFields value={content} />
        </article>
        <Button type="button" className="mt-3 print:hidden" onClick={() => window.print()}>Imprimir o guardar PDF</Button>
    </>;
}

export function ConstanciasPage() {
    return <ResourcePage title="Constancias y fichas" endpoint="/matricula/constancias" search
        createPermission="generar_constancias"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'tipo', header: 'Tipo' },
            { key: 'estudiante', header: 'Estudiante', render: (row) => nested(row, 'estudiante', 'nombre_completo') },
            { key: 'fecha_emision', header: 'Emisión' },
            { key: 'activo', header: 'Estado', render: (row) => row.activo ? 'Emitida' : 'Anulada' },
        ]}
        create={{
            label: 'Emitir documento',
            fields: [pick('tipo', 'Tipo', types), { ...enrollment, required: false }, { ...student, required: false }],
            run: (values) => {
                if (values.tipo === types[2]) return api.post('/matricula/constancias/estudios', { estudiante_id: values.estudiante_id });
                return api.post('/matricula/constancias/' + (values.tipo === types[1] ? 'ficha' : 'matricula'), { matricula_id: values.matricula_id });
            },
        }}
        actions={[
            { label: 'Ver documento', detail: (row) => <ConstanciaDetail id={row.id} /> },
            { label: 'Anular', permission: 'anular_constancias', available: (row) => row.activo === true,
                run: (row) => api.delete('/matricula/constancias/' + row.id) },
        ]} />;
}
