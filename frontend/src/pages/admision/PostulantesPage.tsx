import { useState } from 'react';
import { Search, Eye, UserPlus, CheckCircle, XCircle, Trophy } from 'lucide-react';
import { Button, DataTable, Badge, Pagination } from '../../components/ui';
import { usePostulantes } from '../../hooks/usePostulantes';
import { useProgramas } from '../../hooks';
import type { Postulante } from '../../types/admision';

export function PostulantesPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [programaFilter, setProgramaFilter] = useState<number | undefined>();
    const [estadoFilter, setEstadoFilter] = useState<string | undefined>();

    const { data, isLoading } = usePostulantes({
        page,
        per_page: 10,
        search,
        programa_estudio_id: programaFilter,
        estado: estadoFilter,
    });

    const { data: programasData } = useProgramas({ per_page: 100, activo: true });

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Inscrito': 'info',
            'Apto': 'warning',
            'No Apto': 'danger',
            'Admitido': 'success',
            'No Admitido': 'danger',
            'Matriculado': 'success',
        };
        return variants[estado] || 'default';
    };

    const columns = [
        { key: 'numero_expediente', header: 'Expediente' },
        {
            key: 'nombre_completo',
            header: 'Postulante',
            render: (p: Postulante) => (
                <div>
                    <p className="font-medium text-gray-900">{p.nombre_completo}</p>
                    <p className="text-sm text-gray-500">{p.tipo_documento}: {p.numero_documento}</p>
                </div>
            ),
        },
        {
            key: 'programa',
            header: 'Programa',
            render: (p: Postulante) => (
                <span className="text-sm">{p.programa_estudio?.nombre || '-'}</span>
            ),
        },
        {
            key: 'modalidad',
            header: 'Modalidad',
            render: (p: Postulante) => (
                <Badge variant="info">{p.modalidad?.nombre || '-'}</Badge>
            ),
        },
        {
            key: 'puntaje',
            header: 'Puntaje',
            render: (p: Postulante) => (
                <div className="flex items-center gap-2">
                    {p.puntaje_examen !== null ? (
                        <>
                            <Trophy size={16} className="text-yellow-500" />
                            <span className="font-bold text-lg">{p.puntaje_examen}</span>
                        </>
                    ) : (
                        <span className="text-gray-400">-</span>
                    )}
                </div>
            ),
        },
        {
            key: 'orden_merito',
            header: 'Mérito',
            render: (p: Postulante) => (
                p.orden_merito ? (
                    <span className="font-medium text-blue-600">#{p.orden_merito}</span>
                ) : '-'
            ),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (p: Postulante) => (
                <Badge variant={getEstadoBadge(p.estado)}>{p.estado}</Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (postulante: Postulante) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Ver', postulante.id); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                        title="Ver detalles"
                    >
                        <Eye size={16} />
                    </button>
                    {postulante.estado === 'Apto' && (
                        <>
                            <button
                                onClick={(e) => { e.stopPropagation(); console.log('Admitir', postulante.id); }}
                                className="p-1 text-green-600 hover:bg-green-50 rounded"
                                title="Admitir"
                            >
                                <CheckCircle size={16} />
                            </button>
                            <button
                                onClick={(e) => { e.stopPropagation(); console.log('Rechazar', postulante.id); }}
                                className="p-1 text-red-600 hover:bg-red-50 rounded"
                                title="No admitir"
                            >
                                <XCircle size={16} />
                            </button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    const estados = ['Inscrito', 'Apto', 'No Apto', 'Admitido', 'No Admitido', 'Matriculado'];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <UserPlus className="text-blue-600" size={28} />
                        Postulantes
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de postulantes al proceso de admisión</p>
                </div>
                <Button>
                    <UserPlus size={20} className="mr-2" />
                    Nuevo Postulante
                </Button>
            </div>

            {/* Filters */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                        <input
                            type="text"
                            placeholder="Buscar postulantes..."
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
                        value={estadoFilter || ''}
                        onChange={(e) => { setEstadoFilter(e.target.value || undefined); setPage(1); }}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los estados</option>
                        {estados.map((e) => (
                            <option key={e} value={e}>{e}</option>
                        ))}
                    </select>

                    <Button variant="outline" onClick={() => { setSearch(''); setProgramaFilter(undefined); setEstadoFilter(undefined); setPage(1); }}>
                        Limpiar filtros
                    </Button>
                </div>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total</p>
                    <p className="text-2xl font-bold text-gray-900">{data?.meta?.total || 0}</p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Inscritos</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {data?.data?.filter(p => p.estado === 'Inscrito').length || 0}
                    </p>
                </div>
                <div className="bg-yellow-50 p-4 rounded-xl border border-yellow-200">
                    <p className="text-sm text-yellow-600">Aptos</p>
                    <p className="text-2xl font-bold text-yellow-700">
                        {data?.data?.filter(p => p.estado === 'Apto').length || 0}
                    </p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">Admitidos</p>
                    <p className="text-2xl font-bold text-green-700">
                        {data?.data?.filter(p => p.estado === 'Admitido').length || 0}
                    </p>
                </div>
                <div className="bg-purple-50 p-4 rounded-xl border border-purple-200">
                    <p className="text-sm text-purple-600">Matriculados</p>
                    <p className="text-2xl font-bold text-purple-700">
                        {data?.data?.filter(p => p.estado === 'Matriculado').length || 0}
                    </p>
                </div>
            </div>

            <DataTable
                data={data?.data || []}
                columns={columns}
                isLoading={isLoading}
                emptyMessage="No se encontraron postulantes"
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
