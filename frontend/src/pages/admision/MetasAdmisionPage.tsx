import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, nested, number, programs, shift, source } from '../../components/academic/fields';

export function MetasAdmisionPage() {
    return <ResourcePage title="Vacantes de admisión" endpoint="/admision/metas"
        createPermission="crear_metas_admision" editPermission="editar_metas_admision" deletePermission="eliminar_metas_admision"
        columns={[
            { key: 'proceso_admision', header: 'Proceso', render: (row) => nested(row, 'proceso_admision') },
            { key: 'programa_estudio', header: 'Programa', render: (row) => nested(row, 'programa_estudio') },
            { key: 'sede', header: 'Sede', render: (row) => nested(row, 'sede') },
            { key: 'modalidad_admision', header: 'Modalidad', render: (row) => nested(row, 'modalidad_admision') },
            { key: 'turno', header: 'Turno', render: (row) => nested(row, 'turno') },
            { key: 'vacantes', header: 'Vacantes' }, { key: 'vacantes_ocupadas', header: 'Ocupadas' },
        ]}
        fields={[
            source('proceso_admision_id', 'Proceso', '/admision/procesos'), programs,
            source('sede_id', 'Sede', '/institucion/sedes'), source('modalidad_admision_id', 'Modalidad', '/admision/modalidades'),
            shift, number('vacantes', 'Vacantes', 1, 500), activeField,
        ]} />;
}
