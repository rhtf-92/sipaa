import { useState } from 'react';
import { Search, FileText, Download, Printer, Eye } from 'lucide-react';
import { Button, DataTable, Badge } from '../../components/ui';
import { formatDate } from '../../lib/utils';

// Tipos de constancias disponibles
const tiposConstancia = [
    { value: 'matricula', label: 'Constancia de Matrícula' },
    { value: 'estudios', label: 'Constancia de Estudios' },
    { value: 'notas', label: 'Constancia de Notas' },
    { value: 'egresado', label: 'Constancia de Egresado' },
    { value: 'conducta', label: 'Constancia de Conducta' },
];

// Datos mock
const mockConstancias = [
    { id: 1, numero: 'CONST-2024-0001', estudiante: 'García López, Juan Carlos', codigo: 'EST-001', tipo: 'Constancia de Matrícula', fecha: '2024-03-15', estado: 'Emitida' },
    { id: 2, numero: 'CONST-2024-0002', estudiante: 'Martínez Ruiz, María Elena', codigo: 'EST-002', tipo: 'Constancia de Estudios', fecha: '2024-03-16', estado: 'Emitida' },
    { id: 3, numero: 'CONST-2024-0003', estudiante: 'Rodríguez Pérez, Carlos Alberto', codigo: 'EST-003', tipo: 'Constancia de Notas', fecha: '2024-03-17', estado: 'Pendiente' },
    { id: 4, numero: 'CONST-2024-0004', estudiante: 'López García, Ana María', codigo: 'EST-004', tipo: 'Constancia de Egresado', fecha: '2024-03-18', estado: 'Emitida' },
    { id: 5, numero: 'CONST-2024-0005', estudiante: 'Sánchez Torres, Pedro Luis', codigo: 'EST-005', tipo: 'Constancia de Matrícula', fecha: '2024-03-19', estado: 'Anulada' },
];

interface ConstanciaRow {
    id: number;
    numero: string;
    estudiante: string;
    codigo: string;
    tipo: string;
    fecha: string;
    estado: string;
}

export function ConstanciasPage() {
    const [search, setSearch] = useState('');
    const [tipoFilter, setTipoFilter] = useState<string | undefined>();
    const [estadoFilter, setEstadoFilter] = useState<string | undefined>();

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Emitida': 'success',
            'Pendiente': 'warning',
            'Anulada': 'danger',
        };
        return variants[estado] || 'default';
    };

    const columns = [
        { key: 'numero', header: 'Número' },
        {
            key: 'estudiante',
            header: 'Estudiante',
            render: (c: ConstanciaRow) => (
                <div>
                    <p className="font-medium text-gray-900">{c.estudiante}</p>
                    <p className="text-sm text-gray-500">{c.codigo}</p>
                </div>
            ),
        },
        {
            key: 'tipo',
            header: 'Tipo',
            render: (c: ConstanciaRow) => (
                <Badge variant="info">{c.tipo}</Badge>
            ),
        },
        {
            key: 'fecha',
            header: 'Fecha Emisión',
            render: (c: ConstanciaRow) => formatDate(c.fecha),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (c: ConstanciaRow) => (
                <Badge variant={getEstadoBadge(c.estado)}>{c.estado}</Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (constancia: ConstanciaRow) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Ver', constancia.id); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                        title="Ver"
                    >
                        <Eye size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Descargar', constancia.id); }}
                        className="p-1 text-green-600 hover:bg-green-50 rounded"
                        title="Descargar PDF"
                    >
                        <Download size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Imprimir', constancia.id); }}
                        className="p-1 text-purple-600 hover:bg-purple-50 rounded"
                        title="Imprimir"
                    >
                        <Printer size={16} />
                    </button>
                </div>
            ),
        },
    ];

    const estados = ['Emitida', 'Pendiente', 'Anulada'];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <FileText className="text-blue-600" size={28} />
                        Constancias
                    </h1>
                    <p className="text-gray-500 mt-1">Emisión y gestión de constancias académicas</p>
                </div>
                <Button>
                    <FileText size={20} className="mr-2" />
                    Nueva Constancia
                </Button>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                        <input
                            type="text"
                            placeholder="Buscar por estudiante..."
                            value={search}
                            onChange={(e) => { setSearch(e.target.value); }}
                            className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>

                    <select
                        value={tipoFilter || ''}
                        onChange={(e) => { setTipoFilter(e.target.value || undefined); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los tipos</option>
                        {tiposConstancia.map((t) => (
                            <option key={t.value} value={t.value}>{t.label}</option>
                        ))}
                    </select>

                    <select
                        value={estadoFilter || ''}
                        onChange={(e) => { setEstadoFilter(e.target.value || undefined); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los estados</option>
                        {estados.map((e) => (
                            <option key={e} value={e}>{e}</option>
                        ))}
                    </select>

                    <Button variant="outline" onClick={() => { setSearch(''); setTipoFilter(undefined); setEstadoFilter(undefined); }}>
                        Limpiar filtros
                    </Button>
                </div>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total Constancias</p>
                    <p className="text-2xl font-bold text-gray-900">{mockConstancias.length}</p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">Emitidas</p>
                    <p className="text-2xl font-bold text-green-700">
                        {mockConstancias.filter(c => c.estado === 'Emitida').length}
                    </p>
                </div>
                <div className="bg-yellow-50 p-4 rounded-xl border border-yellow-200">
                    <p className="text-sm text-yellow-600">Pendientes</p>
                    <p className="text-2xl font-bold text-yellow-700">
                        {mockConstancias.filter(c => c.estado === 'Pendiente').length}
                    </p>
                </div>
                <div className="bg-red-50 p-4 rounded-xl border border-red-200">
                    <p className="text-sm text-red-600">Anuladas</p>
                    <p className="text-2xl font-bold text-red-700">
                        {mockConstancias.filter(c => c.estado === 'Anulada').length}
                    </p>
                </div>
            </div>

            <DataTable
                data={mockConstancias}
                columns={columns}
                isLoading={false}
                emptyMessage="No se encontraron constancias"
            />
        </div>
    );
}
