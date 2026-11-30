import { ResourcePage } from '../../components/academic/ResourcePage';
import { nested, number, periods, programs, text } from '../../components/academic/fields';
import api from '../../lib/api';

export function CierrePeriodoPage() {
    return <ResourcePage title="Cierres de periodo" endpoint="/evaluacion/cierres"
        createPermission="iniciar_cierre_periodo"
        columns={[
            { key: 'periodo_clase', header: 'Periodo', render: (row) => nested(row, 'periodo_clase') },
            { key: 'programa_estudio', header: 'Programa', render: (row) => nested(row, 'programa_estudio') },
            { key: 'ciclo', header: 'Ciclo' }, { key: 'seccion', header: 'Sección' },
            { key: 'estado', header: 'Estado' }, { key: 'actas_count', header: 'Actas' },
        ]}
        create={{ label: 'Iniciar cierre', fields: [periods, programs, number('ciclo', 'Ciclo', 1, 10, 1), text('seccion', 'Sección')],
            run: (values) => api.post('/evaluacion/cierres/iniciar', values) }}
        actions={[
            { label: 'Procesar cierre', permission: 'procesar_cierre_periodo', available: (row) => row.estado === 'EnProceso',
                run: (row) => api.post('/evaluacion/cierres/' + row.id + '/procesar') },
            { label: 'Anular cierre', permission: 'procesar_cierre_periodo', available: (row) => row.estado !== 'Anulado',
                run: (row) => api.post('/evaluacion/cierres/' + row.id + '/anular') },
        ]} />;
}
