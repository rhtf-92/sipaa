import { useState } from 'react';
import { Plus, Search, Eye, FileText } from 'lucide-react';
import { Button, DataTable, Badge, Pagination } from '../../components/ui';
import { useMatriculas, usePeriodos } from '../../hooks';
import type { Matricula } from '../../types/matricula';
import { formatDate } from '../../lib/utils';

export function MatriculasPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [periodoFilter, setPeriodoFilter] = useState<number | undefined>();
    const [estadoFilter, setEstadoFilter] = useState<string | undefined>();

    const { data, isLoading } = useMatriculas({
        page,
        per_page: 10,
        search,
        periodo_lectivo_id: periodoFilter,
        estado: estadoFilter,
    });

    const { data: periodosData } = usePeriodos({ per_page: 100 });

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Activa': 'success',
            'Pendiente': 'warning',
            'Anulada': 'danger',
            'Finalizada': 'info',
        };
        return variants[estado] || 'default';
    };

    const getCondicionBadge = (condicion: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'default'> = {
            'Regular': 'success',
            'Irregular': 'warning',
            'Repitente': 'danger',
        };
        return variants[condicion] || 'default';
    };

    const columns = [
        { key: 'codigo_matricula', header: 'Código' },
        {
            key: 'estudiante',
            header: 'Estudiante',
            render: (m: Matricula) => (
                <div>
                    <p className="font-medium text-gray-900">{m.estudiante?.nombre_completo || '-'}</p>
                    <p className="text-sm text-gray-500">{m.estudiante?.codigo}</p>
                </div>
            ),
        },
        {
            key: 'ciclo',
            header: 'Ciclo',
            render: (m: Matricula) => (
                <span className="font-medium text-blue-600">Ciclo {m.ciclo}</span>
            ),
        },
        { key: 'seccion', header: 'Sección' },
        {
            key: 'condicion',
            header: 'Condición',
            render: (m: Matricula) => (
                <Badge variant={getCondicionBadge(m.condicion)}>{m.condicion}</Badge>
            ),
        },
        {
            key: 'fecha_matricula',
            header: 'Fecha',
            render: (m: Matricula) => formatDate(m.fecha_matricula),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (m: Matricula) => (
                <Badge variant={getEstadoBadge(m.estado)}>{m.estado}</Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (matricula: Matricula) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Ver', matricula.id); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                        title="Ver detalles"
                    >
                        <Eye size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Ficha', matricula.id); }}
                        className="p-1 text-green-600 hover:bg-green-50 rounded"
                        title="Generar ficha"
                    >
                        <FileText size={16} />
                    </button>
                </div>
            ),
        },
    ];

    const estados = ['Activa', 'Pendiente', 'Anulada', 'Finalizada'];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <FileText className="text-blue-600" size={28} />
                        Matrículas
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de matrículas de estudiantes</p>
                </div>
                <Button>
                    <Plus size={20} className="mr-2" />
                    Nueva Matrícula
                </Button>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                        <input
                            type="text"
                            placeholder="Buscar matrículas..."
                            value={search}
                            onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                            className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>

                    <select
                        value={periodoFilter || ''}
                        onChange={(e) => { setPeriodoFilter(e.target.value ? Number(e.target.value) : undefined); setPage(1); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los periodos</option>
                        {periodosData?.data?.map((p) => (
                            <option key={p.id} value={p.id}>{p.nombre}</option>
                        ))}
                    </select>

                    <select
                        value={estadoFilter || ''}
                        onChange={(e) => { setEstadoFilter(e.target.value || undefined); setPage(1); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los estados</option>
                        {estados.map((e) => (
                            <option key={e} value={e}>{e}</option>
                        ))}
                    </select>

                    <Button variant="outline" onClick={() => { setSearch(''); setPeriodoFilter(undefined); setEstadoFilter(undefined); setPage(1); }}>
                        Limpiar filtros
                    </Button>
                </div>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total Matrículas</p>
                    <p className="text-2xl font-bold text-gray-900">{data?.meta?.total || 0}</p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">Activas</p>
                    <p className="text-2xl font-bold text-green-700">
                        {data?.data?.filter(m => m.estado === 'Activa').length || 0}
                    </p>
                </div>
                <div className="bg-yellow-50 p-4 rounded-xl border border-yellow-200">
                    <p className="text-sm text-yellow-600">Pendientes</p>
                    <p className="text-2xl font-bold text-yellow-700">
                        {data?.data?.filter(m => m.estado === 'Pendiente').length || 0}
                    </p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Finalizadas</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {data?.data?.filter(m => m.estado === 'Finalizada').length || 0}
                    </p>
                </div>
            </div>

            <DataTable
                data={data?.data || []}
                columns={columns}
                isLoading={isLoading}
                emptyMessage="No se encontraron matrículas"
            />

            {data?.meta && (
                <Pagination
                    currentPage={data.meta.current_page}
                    totalPages={data.meta.last_page}
                    onPageChange={setPage}
                />
            )}
        </div>
    );
}
