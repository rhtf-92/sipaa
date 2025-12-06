import { useState } from 'react';
import { Plus, Search, Eye, GraduationCap } from 'lucide-react';
import { Button, DataTable, Badge, Pagination } from '../../components/ui';
import { useEstudiantes, useProgramas, useSedes } from '../../hooks';
import type { Estudiante } from '../../types/matricula';
import { formatDate } from '../../lib/utils';

export function EstudiantesPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [programaFilter, setProgramaFilter] = useState<number | undefined>();
    const [sedeFilter, setSedeFilter] = useState<number | undefined>();

    const { data, isLoading } = useEstudiantes({
        page,
        per_page: 10,
        search,
        programa_estudio_id: programaFilter,
        sede_id: sedeFilter,
    });

    const { data: programasData } = useProgramas({ per_page: 100, activo: true });
    const { data: sedesData } = useSedes({ per_page: 100, activo: true });

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Activo': 'success',
            'Egresado': 'info',
            'Retirado': 'danger',
            'Licencia': 'warning',
            'Trasladado': 'default',
        };
        return variants[estado] || 'default';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        {
            key: 'nombre_completo',
            header: 'Estudiante',
            render: (e: Estudiante) => (
                <div>
                    <p className="font-medium text-gray-900">{e.nombre_completo}</p>
                    <p className="text-sm text-gray-500">{e.email}</p>
                </div>
            ),
        },
        {
            key: 'documento',
            header: 'Documento',
            render: (e: Estudiante) => (
                <span className="text-sm">{e.tipo_documento}: {e.numero_documento}</span>
            ),
        },
        {
            key: 'ciclo_actual',
            header: 'Ciclo',
            render: (e: Estudiante) => (
                <span className="font-medium text-blue-600">Ciclo {e.ciclo_actual}</span>
            ),
        },
        {
            key: 'fecha_ingreso',
            header: 'Ingreso',
            render: (e: Estudiante) => formatDate(e.fecha_ingreso),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (e: Estudiante) => (
                <Badge variant={getEstadoBadge(e.estado)}>{e.estado}</Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (estudiante: Estudiante) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Ver', estudiante.id); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                        title="Ver detalles"
                    >
                        <Eye size={16} />
                    </button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <GraduationCap className="text-blue-600" size={28} />
                        Estudiantes
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión del registro de estudiantes</p>
                </div>
                <Button>
                    <Plus size={20} className="mr-2" />
                    Nuevo Estudiante
                </Button>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                        <input
                            type="text"
                            placeholder="Buscar estudiantes..."
                            value={search}
                            onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                            className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>

                    <select
                        value={programaFilter || ''}
                        onChange={(e) => { setProgramaFilter(e.target.value ? Number(e.target.value) : undefined); setPage(1); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los programas</option>
                        {programasData?.data?.map((p) => (
                            <option key={p.id} value={p.id}>{p.nombre}</option>
                        ))}
                    </select>

                    <select
                        value={sedeFilter || ''}
                        onChange={(e) => { setSedeFilter(e.target.value ? Number(e.target.value) : undefined); setPage(1); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todas las sedes</option>
                        {sedesData?.data?.map((s) => (
                            <option key={s.id} value={s.id}>{s.nombre}</option>
                        ))}
                    </select>

                    <Button variant="outline" onClick={() => { setSearch(''); setProgramaFilter(undefined); setSedeFilter(undefined); setPage(1); }}>
                        Limpiar filtros
                    </Button>
                </div>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total Estudiantes</p>
                    <p className="text-2xl font-bold text-gray-900">{data?.meta?.total || 0}</p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">Activos</p>
                    <p className="text-2xl font-bold text-green-700">
                        {data?.data?.filter(e => e.estado === 'Activo').length || 0}
                    </p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Egresados</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {data?.data?.filter(e => e.estado === 'Egresado').length || 0}
                    </p>
                </div>
                <div className="bg-yellow-50 p-4 rounded-xl border border-yellow-200">
                    <p className="text-sm text-yellow-600">En Licencia</p>
                    <p className="text-2xl font-bold text-yellow-700">
                        {data?.data?.filter(e => e.estado === 'Licencia').length || 0}
                    </p>
                </div>
            </div>

            <DataTable
                data={data?.data || []}
                columns={columns}
                isLoading={isLoading}
                emptyMessage="No se encontraron estudiantes"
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
