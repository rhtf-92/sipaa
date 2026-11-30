import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, number, text } from '../../components/academic/fields';

export function ModalidadesPage() {
    return <ResourcePage title="Modalidades de admisión" endpoint="/admision/modalidades" search
        createPermission="crear_modalidades" editPermission="editar_modalidades" deletePermission="eliminar_modalidades"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre', header: 'Modalidad' },
            { key: 'requiere_examen', header: 'Examen', render: (row) => row.requiere_examen ? 'Requerido' : 'Opcional' },
            { key: 'puntaje_minimo', header: 'Puntaje mínimo' },
            { key: 'activo', header: 'Estado', render: (row) => row.activo ? 'Activa' : 'Inactiva' },
        ]}
        fields={[
            text('codigo', 'Código'), text('nombre', 'Nombre'), text('descripcion', 'Descripción', false),
            { name: 'requiere_examen', label: 'Requiere examen', type: 'checkbox', defaultValue: true },
            { name: 'es_exonerado', label: 'Exonerado', type: 'checkbox' },
            { ...number('puntaje_minimo', 'Puntaje mínimo', 0, 100, 0), step: 0.01 }, number('orden', 'Orden', 1, undefined, 1), activeField,
        ]} />;
}
