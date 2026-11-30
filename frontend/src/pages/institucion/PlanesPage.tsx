import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, date, nested, number, programs, text } from '../../components/academic/fields';

export function PlanesPage() {
    return <ResourcePage title="Planes de estudio" endpoint="/institucion/planes" search
        createPermission="crear_planes" editPermission="editar_planes" deletePermission="eliminar_planes"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre', header: 'Plan' },
            { key: 'programa_estudio', header: 'Programa', render: (row) => nested(row, 'programa_estudio') },
            { key: 'creditos_totales', header: 'Créditos' }, { key: 'horas_totales', header: 'Horas' },
        ]}
        fields={[
            programs, text('codigo', 'Código'), text('nombre', 'Nombre'),
            number('creditos_totales', 'Créditos totales', 1, 500),
            number('horas_totales', 'Horas totales', 1, 10000),
            date('fecha_aprobacion', 'Fecha de aprobación'), text('resolucion', 'Resolución', false), activeField,
        ]} />;
}
