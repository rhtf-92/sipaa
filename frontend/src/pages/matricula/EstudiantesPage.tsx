import { ResourcePage } from '../../components/academic/ResourcePage';
import { date, nested, number, pick, programs, shift, source, text } from '../../components/academic/fields';
import api from '../../lib/api';

export function EstudiantesPage() {
    return <ResourcePage title="Estudiantes" endpoint="/matricula/estudiantes" search
        createPermission="crear_estudiantes" editPermission="editar_estudiantes" deletePermission="eliminar_estudiantes"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre_completo', header: 'Estudiante' },
            { key: 'programa_estudio', header: 'Programa', render: (row) => nested(row, 'programa_estudio') },
            { key: 'ciclo_actual', header: 'Ciclo' }, { key: 'estado', header: 'Estado' },
        ]}
        fields={[
            programs, source('sede_id', 'Sede', '/institucion/sedes'), shift,
            text('nombres', 'Nombres'), text('apellido_paterno', 'Apellido paterno'), text('apellido_materno', 'Apellido materno'),
            pick('tipo_documento', 'Tipo de documento', ['DNI', 'CE', 'Pasaporte'], 'DNI'),
            text('numero_documento', 'Número de documento'), date('fecha_nacimiento', 'Fecha de nacimiento'),
            pick('sexo', 'Sexo', ['M', 'F']), { name: 'email', label: 'Correo electrónico', type: 'email', required: true },
            text('telefono', 'Teléfono', false), date('fecha_ingreso', 'Fecha de ingreso'), number('anio_ingreso', 'Año de ingreso', 2000),
            number('ciclo_actual', 'Ciclo', 1, 10, 1), text('seccion', 'Sección'),
        ]}
        actions={[{
            label: 'Cambiar estado', permission: 'cambiar_estado_estudiante',
            fields: [pick('estado', 'Estado', ['Activo', 'Egresado', 'Retirado', 'Licencia', 'Trasladado'])],
            run: (row, values) => api.patch('/matricula/estudiantes/' + row.id + '/estado', values),
        }]} />;
}
