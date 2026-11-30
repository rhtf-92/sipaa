import { ResourcePage } from '../../components/academic/ResourcePage';
import { date, nested, number, periods, pick, source, text, unit } from '../../components/academic/fields';
import api from '../../lib/api';

export function EvaluacionesPage() {
    return <ResourcePage title="Evaluaciones" endpoint="/evaluacion/evaluaciones" search
        createPermission="crear_evaluaciones" editPermission="editar_evaluaciones" deletePermission="eliminar_evaluaciones"
        columns={[
            { key: 'codigo', header: 'Código' }, { key: 'nombre', header: 'Evaluación' },
            { key: 'unidad_didactica', header: 'Unidad', render: (row) => nested(row, 'unidad_didactica') },
            { key: 'fecha_programada', header: 'Fecha' }, { key: 'estado', header: 'Estado' },
        ]}
        fields={[
            periods, unit, source('docente_id', 'Docente', '/planificacion/docentes', 'nombre_completo'),
            text('codigo', 'Código'), text('nombre', 'Nombre'),
            pick('tipo', 'Tipo', ['Examen', 'Practica', 'Trabajo', 'Exposicion', 'Proyecto', 'Otro']),
            date('fecha_programada', 'Fecha programada'), number('nota_maxima', 'Nota máxima', 1, 20, 20),
            { ...number('peso', 'Peso', 0, 100, 100), step: 0.01 }, text('descripcion', 'Descripción', false),
        ]}
        actions={[{
            label: 'Cambiar estado', permission: 'editar_evaluaciones',
            available: (row) => row.estado === 'Programada' || row.estado === 'EnCurso',
            fields: (row) => [pick('nuevo_estado', 'Estado', row.estado === 'Programada' ? ['EnCurso', 'Anulada'] : ['Cerrada', 'Anulada'])],
            run: (row, values) => api.patch('/evaluacion/evaluaciones/' + row.id + '/estado', { estado: values.nuevo_estado }),
        }]} />;
}
