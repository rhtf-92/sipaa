import { useState } from 'react';
import { CalendarCheck, Check, X, Clock, FileText } from 'lucide-react';
import { Button, DataTable, Badge } from '../../components/ui';
import { useProgramas, usePeriodos, useUnidadesDidacticas } from '../../hooks';
import { formatDate } from '../../lib/utils';

// Datos mock para demostración
const mockAsistencia = [
    { id: 1, codigo: 'EST-001', nombre: 'García López, Juan Carlos', presentes: 18, ausentes: 1, tardanzas: 1, justificados: 0, porcentaje: 95 },
    { id: 2, codigo: 'EST-002', nombre: 'Martínez Ruiz, María Elena', presentes: 20, ausentes: 0, tardanzas: 0, justificados: 0, porcentaje: 100 },
    { id: 3, codigo: 'EST-003', nombre: 'Rodríguez Pérez, Carlos Alberto', presentes: 12, ausentes: 5, tardanzas: 2, justificados: 1, porcentaje: 60 },
    { id: 4, codigo: 'EST-004', nombre: 'López García, Ana María', presentes: 17, ausentes: 2, tardanzas: 1, justificados: 0, porcentaje: 85 },
    { id: 5, codigo: 'EST-005', nombre: 'Sánchez Torres, Pedro Luis', presentes: 19, ausentes: 0, tardanzas: 1, justificados: 0, porcentaje: 95 },
];

interface AsistenciaRow {
    id: number;
    codigo: string;
    nombre: string;
    presentes: number;
    ausentes: number;
    tardanzas: number;
    justificados: number;
    porcentaje: number;
}

export function AsistenciaPage() {
    const [periodoId, setPeriodoId] = useState<number | undefined>();
    const [programaId, setProgramaId] = useState<number | undefined>();
    const [unidadId, setUnidadId] = useState<number | undefined>();
    const [fecha, setFecha] = useState(new Date().toISOString().split('T')[0]);

    const { data: periodosData } = usePeriodos({ per_page: 100 });
    const { data: programasData } = useProgramas({ per_page: 100, activo: true });
    const { data: unidadesData } = useUnidadesDidacticas({ per_page: 100, programa_estudio_id: programaId });

    const getPorcentajeBadge = (porcentaje: number) => {
        if (porcentaje >= 90) return 'success';
        if (porcentaje >= 70) return 'warning';
        return 'danger';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Estudiante' },
        {
            key: 'asistencia_hoy',
            header: 'Asistencia',
            render: (_row: AsistenciaRow) => (
                <div className="flex items-center gap-1">
                    <button className="p-2 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition-colors" title="Presente">
                        <Check size={16} />
                    </button>
                    <button className="p-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition-colors" title="Ausente">
                        <X size={16} />
                    </button>
                    <button className="p-2 bg-yellow-100 text-yellow-600 rounded-lg hover:bg-yellow-200 transition-colors" title="Tardanza">
                        <Clock size={16} />
                    </button>
                    <button className="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="Justificado">
                        <FileText size={16} />
                    </button>
                </div>
            ),
        },
        {
            key: 'presentes',
            header: 'P',
            render: (row: AsistenciaRow) => (
                <span className="text-green-600 font-medium">{row.presentes}</span>
            ),
        },
        {
            key: 'ausentes',
            header: 'A',
            render: (row: AsistenciaRow) => (
                <span className="text-red-600 font-medium">{row.ausentes}</span>
            ),
        },
        {
            key: 'tardanzas',
            header: 'T',
            render: (row: AsistenciaRow) => (
                <span className="text-yellow-600 font-medium">{row.tardanzas}</span>
            ),
        },
        {
            key: 'justificados',
            header: 'J',
            render: (row: AsistenciaRow) => (
                <span className="text-blue-600 font-medium">{row.justificados}</span>
            ),
        },
        {
            key: 'porcentaje',
            header: '% Asist.',
            render: (row: AsistenciaRow) => (
                <Badge variant={getPorcentajeBadge(row.porcentaje)}>{row.porcentaje}%</Badge>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <CalendarCheck className="text-blue-600" size={28} />
                        Control de Asistencia
                    </h1>
                    <p className="text-gray-500 mt-1">Registro y seguimiento de asistencia</p>
                </div>
                <div className="flex gap-2">
                    <Button variant="outline">
                        Exportar Reporte
                    </Button>
                    <Button>
                        Guardar Asistencia
                    </Button>
                </div>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <input
                        type="date"
                        value={fecha}
                        onChange={(e) => setFecha(e.target.value)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />

                    <select
                        value={periodoId || ''}
                        onChange={(e) => setPeriodoId(e.target.value ? Number(e.target.value) : undefined)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Seleccione periodo</option>
                        {periodosData?.data?.map((p) => (
                            <option key={p.id} value={p.id}>{p.nombre}</option>
                        ))}
                    </select>

                    <select
                        value={programaId || ''}
                        onChange={(e) => { setProgramaId(e.target.value ? Number(e.target.value) : undefined); setUnidadId(undefined); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Seleccione programa</option>
                        {programasData?.data?.map((p) => (
                            <option key={p.id} value={p.id}>{p.nombre}</option>
                        ))}
                    </select>

                    <select
                        value={unidadId || ''}
                        onChange={(e) => setUnidadId(e.target.value ? Number(e.target.value) : undefined)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        disabled={!programaId}
                    >
                        <option value="">Seleccione unidad didáctica</option>
                        {unidadesData?.data?.map((u) => (
                            <option key={u.id} value={u.id}>{u.nombre}</option>
                        ))}
                    </select>

                    <select
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Seleccione sección</option>
                        <option value="A">Sección A</option>
                        <option value="B">Sección B</option>
                        <option value="C">Sección C</option>
                    </select>
                </div>
            </div>

            {/* Info del día */}
            <div className="bg-blue-50 p-4 rounded-xl border border-blue-200 flex items-center justify-between">
                <div>
                    <p className="text-sm text-blue-600">Fecha seleccionada</p>
                    <p className="text-xl font-bold text-blue-800">{formatDate(fecha)}</p>
                </div>
                <div className="flex gap-6">
                    <div className="text-center">
                        <p className="text-2xl font-bold text-green-600">{mockAsistencia.reduce((acc, a) => acc + a.presentes, 0)}</p>
                        <p className="text-sm text-gray-500">Presentes</p>
                    </div>
                    <div className="text-center">
                        <p className="text-2xl font-bold text-red-600">{mockAsistencia.reduce((acc, a) => acc + a.ausentes, 0)}</p>
                        <p className="text-sm text-gray-500">Ausentes</p>
                    </div>
                    <div className="text-center">
                        <p className="text-2xl font-bold text-yellow-600">{mockAsistencia.reduce((acc, a) => acc + a.tardanzas, 0)}</p>
                        <p className="text-sm text-gray-500">Tardanzas</p>
                    </div>
                </div>
            </div>

            <DataTable
                data={mockAsistencia}
                columns={columns}
                isLoading={false}
                emptyMessage="No hay estudiantes para mostrar"
            />
        </div>
    );
}
