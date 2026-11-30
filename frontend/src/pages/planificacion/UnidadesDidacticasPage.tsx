import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, nested, number, pick, source, text } from '../../components/academic/fields';

export function UnidadesDidacticasPage() {
    return <ResourcePage title="Unidades didácticas" endpoint="/planificacion/unidades-didacticas" search
        createPermission="crear_unidades_didacticas" editPermission="editar_unidades_didacticas" deletePermission="eliminar_unidades_didacticas"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre', header: 'Unidad' },
            { key: 'plan_estudio', header: 'Plan de estudio', render: (row) => nested(row, 'plan_estudio') },
            { key: 'creditos', header: 'Créditos' }, { key: 'ciclo', header: 'Ciclo' }, { key: 'tipo', header: 'Tipo' },
        ]}
        fields={[
            source('plan_estudio_id', 'Plan de estudio', '/institucion/planes'), text('codigo', 'Código'), text('nombre', 'Nombre'),
            number('creditos', 'Créditos', 0, 20), number('horas_teoria', 'Horas de teoría', 0, 100, 0),
            number('horas_practica', 'Horas de práctica', 0, 100, 0), number('ciclo', 'Ciclo', 1, 10, 1),
            pick('tipo', 'Tipo', ['Obligatorio', 'Electivo']), activeField,
        ]} />;
}
