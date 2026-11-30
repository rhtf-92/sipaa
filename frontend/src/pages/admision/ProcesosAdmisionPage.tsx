import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, date, pick, text, years } from '../../components/academic/fields';
import api from '../../lib/api';

const states = ['Planificado', 'Inscripciones', 'EnExamen', 'Evaluando', 'Publicado', 'Cerrado'];

export function ProcesosAdmisionPage() {
    return <ResourcePage title="Procesos de admisión" endpoint="/admision/procesos" search
        createPermission="crear_procesos_admision" editPermission="editar_procesos_admision" deletePermission="eliminar_procesos_admision"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre', header: 'Proceso' },
            { key: 'fecha_inicio_inscripcion', header: 'Inicio' }, { key: 'fecha_fin_inscripcion', header: 'Fin' },
            { key: 'total_vacantes', header: 'Vacantes' }, { key: 'postulantes_count', header: 'Postulantes' },
            { key: 'estado', header: 'Estado' },
        ]}
        fields={[
            years, text('codigo', 'Código'), text('nombre', 'Nombre'),
            date('fecha_inicio_inscripcion', 'Inicio de inscripción'), date('fecha_fin_inscripcion', 'Fin de inscripción'),
            date('fecha_examen', 'Fecha de examen', false), date('fecha_publicacion_resultados', 'Publicación de resultados', false), activeField,
        ]}
        actions={[{
            label: 'Cambiar estado', permission: 'editar_procesos_admision', fields: [pick('estado', 'Estado', states)],
            run: (row, values) => api.patch('/admision/procesos/' + row.id + '/estado', values),
        }]} />;
}
