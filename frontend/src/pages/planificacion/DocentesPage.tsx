import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, pick, source, text } from '../../components/academic/fields';

export function DocentesPage() {
    return <ResourcePage title="Docentes" endpoint="/planificacion/docentes" search
        createPermission="crear_docentes" editPermission="editar_docentes" deletePermission="eliminar_docentes"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre_completo', header: 'Docente' },
            { key: 'especialidad', header: 'Especialidad' }, { key: 'grado_academico', header: 'Grado' },
            { key: 'condicion', header: 'Condición' },
        ]}
        fields={[
            source('user_id', 'Cuenta de docente', '/planificacion/docentes/cuentas', 'name'),
            text('codigo', 'Código'), text('especialidad', 'Especialidad', false),
            { ...pick('grado_academico', 'Grado académico', ['Bachiller', 'Licenciado', 'Magister', 'Doctor']), required: false },
            pick('condicion', 'Condición', ['Nombrado', 'Contratado']), activeField,
        ]} />;
}
