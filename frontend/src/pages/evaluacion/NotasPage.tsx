import { useState } from 'react';
import { Save, FileSpreadsheet } from 'lucide-react';
import { Button, DataTable, Badge } from '../../components/ui';
import { useProgramas, usePeriodos, useUnidadesDidacticas } from '../../hooks';

// Datos mock para demostración
const mockNotas = [
    { id: 1, codigo: 'EST-001', nombre: 'García López, Juan Carlos', nota_1: 14, nota_2: 16, nota_3: 15, nota_4: null, promedio: 15, estado: 'Aprobado' },
    { id: 2, codigo: 'EST-002', nombre: 'Martínez Ruiz, María Elena', nota_1: 18, nota_2: 17, nota_3: 19, nota_4: null, promedio: 18, estado: 'Aprobado' },
    { id: 3, codigo: 'EST-003', nombre: 'Rodríguez Pérez, Carlos Alberto', nota_1: 10, nota_2: 11, nota_3: 9, nota_4: null, promedio: 10, estado: 'Desaprobado' },
    { id: 4, codigo: 'EST-004', nombre: 'López García, Ana María', nota_1: 15, nota_2: 14, nota_3: 16, nota_4: null, promedio: 15, estado: 'Aprobado' },
    { id: 5, codigo: 'EST-005', nombre: 'Sánchez Torres, Pedro Luis', nota_1: 12, nota_2: 13, nota_3: 11, nota_4: null, promedio: 12, estado: 'Aprobado' },
];

interface NotaRow {
    id: number;
    codigo: string;
    nombre: string;
    nota_1: number | null;
    nota_2: number | null;
    nota_3: number | null;
    nota_4: number | null;
    promedio: number | null;
    estado: string;
}

export function NotasPage() {
    const [periodoId, setPeriodoId] = useState<number | undefined>();
    const [programaId, setProgramaId] = useState<number | undefined>();
    const [unidadId, setUnidadId] = useState<number | undefined>();

    const { data: periodosData } = usePeriodos({ per_page: 100 });
    const { data: programasData } = useProgramas({ per_page: 100, activo: true });
    const { data: unidadesData } = useUnidadesDidacticas({ per_page: 100, programa_estudio_id: programaId });

    const getEstadoBadge = (estado: string) => {
        return estado === 'Aprobado' ? 'success' : 'danger';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Estudiante' },
        {
            key: 'nota_1',
            header: 'N1',
            render: (row: NotaRow) => (
                <input
                    type="number"
                    min="0"
                    max="20"
                    step="0.5"
                    defaultValue={row.nota_1 ?? ''}
                    className="w-14 px-2 py-1 text-center border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
            ),
        },
        {
            key: 'nota_2',
            header: 'N2',
            render: (row: NotaRow) => (
                <input
                    type="number"
                    min="0"
                    max="20"
                    step="0.5"
                    defaultValue={row.nota_2 ?? ''}
                    className="w-14 px-2 py-1 text-center border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
            ),
        },
        {
            key: 'nota_3',
            header: 'N3',
            render: (row: NotaRow) => (
                <input
                    type="number"
                    min="0"
                    max="20"
                    step="0.5"
                    defaultValue={row.nota_3 ?? ''}
                    className="w-14 px-2 py-1 text-center border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
            ),
        },
        {
            key: 'nota_4',
            header: 'N4',
            render: (row: NotaRow) => (
                <input
                    type="number"
                    min="0"
                    max="20"
                    step="0.5"
                    defaultValue={row.nota_4 ?? ''}
                    className="w-14 px-2 py-1 text-center border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
            ),
        },
        {
            key: 'promedio',
            header: 'Prom.',
            render: (row: NotaRow) => (
                <span className={`font-bold text-lg ${(row.promedio ?? 0) >= 13 ? 'text-green-600' : 'text-red-600'}`}>
                    {row.promedio ?? '-'}
                </span>
            ),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (row: NotaRow) => (
                <Badge variant={getEstadoBadge(row.estado)}>{row.estado}</Badge>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <FileSpreadsheet className="text-blue-600" size={28} />
                        Registro de Notas
                    </h1>
                    <p className="text-gray-500 mt-1">Ingreso y gestión de calificaciones</p>
                </div>
                <div className="flex gap-2">
                    <Button variant="outline">
                        Exportar Excel
                    </Button>
                    <Button>
                        <Save size={20} className="mr-2" />
                        Guardar Notas
                    </Button>
                </div>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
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

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total Estudiantes</p>
                    <p className="text-2xl font-bold text-gray-900">{mockNotas.length}</p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">Aprobados</p>
                    <p className="text-2xl font-bold text-green-700">
                        {mockNotas.filter(n => n.estado === 'Aprobado').length}
                    </p>
                </div>
                <div className="bg-red-50 p-4 rounded-xl border border-red-200">
                    <p className="text-sm text-red-600">Desaprobados</p>
                    <p className="text-2xl font-bold text-red-700">
                        {mockNotas.filter(n => n.estado === 'Desaprobado').length}
                    </p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Promedio General</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {(mockNotas.reduce((acc, n) => acc + (n.promedio ?? 0), 0) / mockNotas.length).toFixed(1)}
                    </p>
                </div>
            </div>

            <DataTable
                data={mockNotas}
                columns={columns}
                isLoading={false}
                emptyMessage="No hay estudiantes para mostrar"
            />
        </div>
    );
}
