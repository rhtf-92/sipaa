import { ResourcePage } from '../../components/academic/ResourcePage';
import { date, nested, pick, programs, shift, source, text } from '../../components/academic/fields';
import api from '../../lib/api';

export function PostulantesPage() {
    return <ResourcePage title="Postulantes" endpoint="/admision/postulantes" search
        createPermission="crear_postulantes" editPermission="editar_postulantes" deletePermission="eliminar_postulantes"
        columns={[
            { key: 'codigo_postulante', header: 'Código' }, { key: 'nombre_completo', header: 'Postulante' },
            { key: 'programa_estudio', header: 'Programa', render: (row) => nested(row, 'programa_estudio') },
            { key: 'estado', header: 'Estado' },
        ]}
        fields={[
            source('proceso_admision_id', 'Proceso', '/admision/procesos'), programs,
            source('modalidad_admision_id', 'Modalidad', '/admision/modalidades'),
            source('sede_id', 'Sede', '/institucion/sedes'), shift,
            text('nombres', 'Nombres'), text('apellido_paterno', 'Apellido paterno'), text('apellido_materno', 'Apellido materno'),
            pick('tipo_documento', 'Tipo de documento', ['DNI', 'CE', 'Pasaporte'], 'DNI'),
            text('numero_documento', 'Número de documento'), date('fecha_nacimiento', 'Fecha de nacimiento'),
            pick('sexo', 'Sexo', ['M', 'F']), { name: 'email', label: 'Correo electrónico', type: 'email', required: true },
            text('telefono', 'Teléfono', false),
        ]}
        actions={[
            { label: 'Cambiar estado', permission: 'cambiar_estado_postulante', available: (row) => row.estado !== 'Anulado',
                fields: [pick('estado', 'Estado', ['Inscrito', 'Evaluado', 'Aprobado', 'Desaprobado', 'Ingresante', 'Anulado']),
                    { name: 'puntaje_examen', label: 'Puntaje', type: 'number', min: 0, max: 100, step: 0.01 }],
                run: (row, values) => api.patch('/admision/postulantes/' + row.id + '/estado', values) },
            { label: 'Registrar como estudiante', permission: 'convertir_postulante', available: (row) => row.estado === 'Ingresante',
                run: (row) => api.post('/matricula/estudiantes/desde-postulante', { postulante_id: row.id }) },
        ]} />;
}
