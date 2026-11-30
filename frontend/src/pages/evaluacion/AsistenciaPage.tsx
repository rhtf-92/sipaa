import { ResourcePage } from '../../components/academic/ResourcePage';
import { date, nested, pick, source, text } from '../../components/academic/fields';
import api from '../../lib/api';

export function AsistenciaPage() {
    return <ResourcePage title="Asistencia" endpoint="/evaluacion/asistencias"
        createPermission="registrar_asistencias"
        columns={[
            { key: 'fecha', header: 'Fecha' },
            { key: 'estudiante', header: 'Estudiante', render: (row) => nested(row, 'estudiante', 'nombre_completo') },
            { key: 'horario_academico_id', header: 'Horario' }, { key: 'estado', header: 'Asistencia' },
            { key: 'observaciones', header: 'Observaciones' },
        ]}
        create={{
            label: 'Generar lista de asistencia',
            fields: [source('horario_academico_id', 'Horario', '/planificacion/horarios', 'dia_semana'), date('fecha', 'Fecha')],
            run: (values) => api.post('/evaluacion/asistencias/generar-lista', values),
        }}
        actions={[{ label: 'Editar asistencia', permission: 'editar_asistencias',
            fields: [pick('estado', 'Asistencia', ['Presente', 'Ausente', 'Tardanza', 'Justificado']), text('observaciones', 'Observaciones', false)],
            run: (row, values) => api.put('/evaluacion/asistencias/' + row.id, {
                ...values, fecha: row.fecha, matricula_id: row.matricula_id,
                estudiante_id: row.estudiante_id, horario_academico_id: row.horario_academico_id,
            }),
        }]} />;
}
