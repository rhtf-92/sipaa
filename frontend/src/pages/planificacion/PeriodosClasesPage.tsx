import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, date, nested, number, text, years } from '../../components/academic/fields';

export function PeriodosClasesPage() {
    return <ResourcePage title="Periodos de clase" endpoint="/planificacion/periodos-clases" search
        createPermission="crear_periodos_clases" editPermission="editar_periodos_clases" deletePermission="eliminar_periodos_clases"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre', header: 'Periodo de clase' },
            { key: 'periodo_lectivo', header: 'Periodo lectivo', render: (row) => nested(row, 'periodo_lectivo') },
            { key: 'fecha_inicio', header: 'Inicio' }, { key: 'fecha_fin', header: 'Fin' },
        ]}
        fields={[
            years, text('codigo', 'Código'), text('nombre', 'Nombre'), number('numero_orden', 'Orden', 1, undefined, 1),
            date('fecha_inicio', 'Inicio'), date('fecha_fin', 'Fin'), activeField,
        ]} />;
}
