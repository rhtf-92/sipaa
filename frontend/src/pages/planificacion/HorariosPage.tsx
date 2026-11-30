import { scalarText } from '../../lib/utils';
import { ResourcePage } from '../../components/academic/ResourcePage';
import { activeField, nested, number, periods, pick, programs, shift, source, text, unit } from '../../components/academic/fields';

export function HorariosPage() {
    return <ResourcePage title="Horarios académicos" endpoint="/planificacion/horarios"
        createPermission="crear_horarios" editPermission="editar_horarios" deletePermission="eliminar_horarios"
        columns={[
            { key: 'dia_semana', header: 'Día' },
            { key: 'hora_inicio', header: 'Hora', render: (row) => [row.hora_inicio, row.hora_fin].map((v) => scalarText(v, '').slice(0, 5)).join(' – ') },
            { key: 'unidad_didactica', header: 'Unidad', render: (row) => nested(row, 'unidad_didactica') },
            { key: 'docente', header: 'Docente', render: (row) => nested(row, 'docente', 'nombre_completo') },
            { key: 'ambiente', header: 'Ambiente', render: (row) => nested(row, 'ambiente') },
            { key: 'seccion', header: 'Sección' },
        ]}
        fields={[
            periods, programs, unit, shift,
            source('docente_id', 'Docente', '/planificacion/docentes', 'nombre_completo'),
            source('ambiente_id', 'Ambiente', '/institucion/ambientes'),
            number('ciclo', 'Ciclo', 1, 10, 1), text('seccion', 'Sección'),
            pick('dia_semana', 'Día', ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo']),
            { name: 'hora_inicio', label: 'Hora de inicio', type: 'time', step: 1, required: true },
            { name: 'hora_fin', label: 'Hora de fin', type: 'time', step: 1, required: true },
            number('capacidad_maxima', 'Capacidad', 1, 100, 30), activeField,
        ]} />;
}
