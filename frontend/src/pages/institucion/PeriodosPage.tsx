import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search, Calendar } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, Modal } from '../../components/ui';
import { usePeriodos, useCreatePeriodo, useUpdatePeriodo, useDeletePeriodo } from '../../hooks';
import type { PeriodoLectivo } from '../../types/institucion';
import { formatDate } from '../../lib/utils';

const periodoSchema = z.object({
    codigo: z.string().min(1, 'Código requerido').max(20, 'Máximo 20 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(100, 'Máximo 100 caracteres'),
    fecha_inicio: z.string().min(1, 'Fecha inicio requerida'),
    fecha_fin: z.string().min(1, 'Fecha fin requerida'),
    estado: z.string().min(1, 'Estado requerido'),
    activo: z.boolean(),
});

type PeriodoForm = z.infer<typeof periodoSchema>;

const estados = [
    { value: 'Planificado', label: 'Planificado' },
    { value: 'En Curso', label: 'En Curso' },
    { value: 'Finalizado', label: 'Finalizado' },
    { value: 'Cancelado', label: 'Cancelado' },
];

export function PeriodosPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingPeriodo, setEditingPeriodo] = useState<PeriodoLectivo | null>(null);

    const { data, isLoading } = usePeriodos({ page, per_page: 10, search });
    const createMutation = useCreatePeriodo();
    const updateMutation = useUpdatePeriodo();
    const deleteMutation = useDeletePeriodo();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<PeriodoForm>({
        resolver: zodResolver(periodoSchema),
    });

    const openCreateModal = () => {
        setEditingPeriodo(null);
        reset({
            codigo: '',
            nombre: '',
            fecha_inicio: '',
            fecha_fin: '',
            estado: 'Planificado',
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (periodo: PeriodoLectivo) => {
        setEditingPeriodo(periodo);
        reset({
            codigo: periodo.codigo,
            nombre: periodo.nombre,
            fecha_inicio: periodo.fecha_inicio?.split('T')[0] || '',
            fecha_fin: periodo.fecha_fin?.split('T')[0] || '',
            estado: periodo.estado,
            activo: periodo.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingPeriodo(null);
        reset();
    };

    const onSubmit = async (formData: PeriodoForm) => {
        try {
            if (editingPeriodo) {
                await updateMutation.mutateAsync({ id: editingPeriodo.id, data: formData });
            } else {
                await createMutation.mutateAsync(formData);
            }
            closeModal();
        } catch (error) {
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        if (confirm('¿Está seguro de eliminar este periodo?')) {
            await deleteMutation.mutateAsync(id);
        }
    };

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'En Curso': 'success',
            'Planificado': 'info',
            'Finalizado': 'default',
            'Cancelado': 'danger',
        };
        return variants[estado] || 'default';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Nombre' },
        {
            key: 'fecha_inicio',
            header: 'Fecha Inicio',
            render: (p: PeriodoLectivo) => formatDate(p.fecha_inicio),
        },
        {
            key: 'fecha_fin',
            header: 'Fecha Fin',
            render: (p: PeriodoLectivo) => formatDate(p.fecha_fin),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (p: PeriodoLectivo) => (
                <Badge variant={getEstadoBadge(p.estado)}>{p.estado}</Badge>
            ),
        },
        {
            key: 'activo',
            header: 'Activo',
            render: (p: PeriodoLectivo) => (
                <Badge variant={p.activo ? 'success' : 'danger'}>
                    {p.activo ? 'Sí' : 'No'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (periodo: PeriodoLectivo) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(periodo); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); void handleDelete(periodo.id); }}
                        className="p-1 text-red-600 hover:bg-red-50 rounded"
                    >
                        <Trash2 size={16} />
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
                        <Calendar className="text-blue-600" size={28} />
                        Periodos Lectivos
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de periodos académicos</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Periodo
                </Button>
            </div>

            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar periodos..."
                        value={search}
                        onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                        className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>
            </div>

            <DataTable
                data={data?.data || []}
                columns={columns}
                isLoading={isLoading}
                emptyMessage="No se encontraron periodos"
            />

            {data?.meta && (
                <Pagination
                    currentPage={data.meta.current_page}
                    totalPages={data.meta.last_page}
                    onPageChange={setPage}
                />
            )}

            <Modal
                isOpen={isModalOpen}
                onClose={closeModal}
                title={editingPeriodo ? 'Editar Periodo' : 'Nuevo Periodo'}
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="Ej: 2024-I"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Primer Semestre 2024"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Fecha Inicio"
                            type="date"
                            error={errors.fecha_inicio?.message}
                            {...register('fecha_inicio')}
                        />
                        <Input
                            label="Fecha Fin"
                            type="date"
                            error={errors.fecha_fin?.message}
                            {...register('fecha_fin')}
                        />
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Estado
                        </label>
                        <select
                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            {...register('estado')}
                        >
                            {estados.map((e) => (
                                <option key={e.value} value={e.value}>{e.label}</option>
                            ))}
                        </select>
                        {errors.estado && <p className="mt-1 text-sm text-red-600">{errors.estado.message}</p>}
                    </div>

                    <div className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            id="activo"
                            className="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                            {...register('activo')}
                        />
                        <label htmlFor="activo" className="text-sm text-gray-700">
                            Periodo activo
                        </label>
                    </div>

                    <div className="flex justify-end gap-3 pt-4 border-t">
                        <Button type="button" variant="outline" onClick={closeModal}>
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            isLoading={createMutation.isPending || updateMutation.isPending}
                        >
                            {editingPeriodo ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
