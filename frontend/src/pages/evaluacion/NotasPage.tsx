import { useState } from 'react';
import { ResourcePage } from '../../components/academic/ResourcePage';
import { enrollment, nested, number, periods, text } from '../../components/academic/fields';
import { Button } from '../../components/ui';
import { useAuthStore } from '../../store/authStore';
import api from '../../lib/api';

export function NotasPage() {
    const [final, setFinal] = useState(false);
    const can = useAuthStore((state) => state.hasPermission);
    const showFinal = final && can('ver_notas_finales');

    return <div className="space-y-4">
        {can('ver_notas_finales') && <div className="flex gap-2">
            <Button variant={!showFinal ? 'primary' : 'outline'} onClick={() => setFinal(false)}>Por evaluación</Button>
            <Button variant={showFinal ? 'primary' : 'outline'} onClick={() => setFinal(true)}>Notas finales</Button>
        </div>}
        {showFinal ? <ResourcePage key="final" title="Notas finales" endpoint="/evaluacion/notas-finales"
            columns={[
                { key: 'matricula_id', header: 'Matrícula' },
                { key: 'unidad_didactica', header: 'Unidad', render: (row) => nested(row, 'unidad_didactica') },
                { key: 'nota_final', header: 'Nota final' }, { key: 'situacion', header: 'Situación' },
                { key: 'cerrado', header: 'Estado', render: (row) => row.cerrado ? 'Cerrada' : 'Abierta' },
            ]}
            createPermission="calcular_notas_finales"
            create={{ label: 'Calcular notas', fields: [enrollment, periods],
                run: (values) => api.post('/evaluacion/notas-finales/calcular', values) }}
            actions={[{ label: 'Cerrar nota', permission: 'cerrar_notas_finales', available: (row) => !row.cerrado && row.nota_final != null,
                run: (row) => api.post('/evaluacion/notas-finales/' + row.id + '/cerrar') }]}
        /> : <ResourcePage key="evaluations" title="Notas por evaluación" endpoint="/evaluacion/notas"
            columns={[
                { key: 'estudiante', header: 'Estudiante', render: (row) => nested(row, 'estudiante', 'nombre_completo') },
                { key: 'evaluacion', header: 'Evaluación', render: (row) => nested(row, 'evaluacion') },
                { key: 'nota', header: 'Nota' }, { key: 'estado', header: 'Estado' },
            ]}
            actions={[
                { label: 'Registrar nota', permission: 'registrar_notas',
                    fields: [{ ...number('nota', 'Nota', 0, 20), step: 0.01 }, text('observaciones', 'Observaciones', false)],
                    run: (row, values) => api.post('/evaluacion/notas/registrar', {
                        ...values, evaluacion_id: row.evaluacion_id, estudiante_id: row.estudiante_id,
                    }) },
                { label: 'Justificar', permission: 'editar_notas', fields: [text('observaciones', 'Motivo')],
                    run: (row, values) => api.post('/evaluacion/notas/' + row.id + '/justificar', values) },
            ]}
        />}
    </div>;
}
