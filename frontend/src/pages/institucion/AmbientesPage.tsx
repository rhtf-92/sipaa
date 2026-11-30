import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search, Building } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, Modal } from '../../components/ui';
import { useAmbientes, useCreateAmbiente, useUpdateAmbiente, useDeleteAmbiente, useSedes } from '../../hooks';
import type { Ambiente } from '../../types/institucion';

const ambienteSchema = z.object({
    sede_id: z.number().min(1, 'Sede requerida'),
    codigo: z.string().min(1, 'Código requerido').max(20, 'Máximo 20 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(100, 'Máximo 100 caracteres'),
    tipo: z.string().min(1, 'Tipo requerido'),
    capacidad: z.number().min(1, 'Capacidad mínima 1').max(500, 'Capacidad máxima 500'),
    activo: z.boolean(),
});

type AmbienteForm = z.infer<typeof ambienteSchema>;

const tiposAmbiente = [
    { value: 'Aula', label: 'Aula' },
    { value: 'Laboratorio', label: 'Laboratorio' },
    { value: 'Taller', label: 'Taller' },
    { value: 'Auditorio', label: 'Auditorio' },
    { value: 'Biblioteca', label: 'Biblioteca' },
    { value: 'Sala de Reuniones', label: 'Sala de Reuniones' },
];

export function AmbientesPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingAmbiente, setEditingAmbiente] = useState<Ambiente | null>(null);

    const { data, isLoading } = useAmbientes({ page, per_page: 10, search });
    const { data: sedesData } = useSedes({ per_page: 100, activo: true });
    const createMutation = useCreateAmbiente();
    const updateMutation = useUpdateAmbiente();
    const deleteMutation = useDeleteAmbiente();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<AmbienteForm>({
        resolver: zodResolver(ambienteSchema),
    });

    const openCreateModal = () => {
        setEditingAmbiente(null);
        reset({
            sede_id: sedesData?.data?.[0]?.id || 0,
            codigo: '',
            nombre: '',
            tipo: 'Aula',
            capacidad: 30,
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (ambiente: Ambiente) => {
        setEditingAmbiente(ambiente);
        reset({
            sede_id: ambiente.sede_id,
            codigo: ambiente.codigo,
            nombre: ambiente.nombre,
            tipo: ambiente.tipo,
            capacidad: ambiente.capacidad,
            activo: ambiente.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingAmbiente(null);
        reset();
    };

    const onSubmit = async (formData: AmbienteForm) => {
        try {
            if (editingAmbiente) {
                await updateMutation.mutateAsync({ id: editingAmbiente.id, data: formData });
            } else {
                await createMutation.mutateAsync(formData);
            }
            closeModal();
        } catch (error) {
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        if (confirm('¿Está seguro de eliminar este ambiente?')) {
            await deleteMutation.mutateAsync(id);
        }
    };

    const getTipoBadge = (tipo: string) => {
        const colors: Record<string, 'info' | 'success' | 'warning' | 'default'> = {
            'Aula': 'info',
            'Laboratorio': 'success',
            'Taller': 'warning',
            'Auditorio': 'default',
        };
        return colors[tipo] || 'default';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Nombre' },
        {
            key: 'sede',
            header: 'Sede',
            render: (a: Ambiente) => a.sede?.nombre || '-',
        },
        {
            key: 'tipo',
            header: 'Tipo',
            render: (a: Ambiente) => (
                <Badge variant={getTipoBadge(a.tipo)}>{a.tipo}</Badge>
            ),
        },
        {
            key: 'capacidad',
            header: 'Capacidad',
            render: (a: Ambiente) => (
                <span className="font-medium">{a.capacidad} personas</span>
            ),
        },
        {
            key: 'activo',
            header: 'Estado',
            render: (ambiente: Ambiente) => (
                <Badge variant={ambiente.activo ? 'success' : 'danger'}>
                    {ambiente.activo ? 'Activo' : 'Inactivo'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (ambiente: Ambiente) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(ambiente); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); void handleDelete(ambiente.id); }}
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
                        <Building className="text-blue-600" size={28} />
                        Ambientes
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de aulas, laboratorios y espacios</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Ambiente
                </Button>
            </div>

            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar ambientes..."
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
                emptyMessage="No se encontraron ambientes"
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
                title={editingAmbiente ? 'Editar Ambiente' : 'Nuevo Ambiente'}
                size="lg"
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Sede
                        </label>
                        <select
                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            {...register('sede_id', { valueAsNumber: true })}
                        >
                            <option value="">Seleccione una sede</option>
                            {sedesData?.data?.map((sede) => (
                                <option key={sede.id} value={sede.id}>{sede.nombre}</option>
                            ))}
                        </select>
                        {errors.sede_id && <p className="mt-1 text-sm text-red-600">{errors.sede_id.message}</p>}
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="Ej: AULA-101"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Aula 101"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">
                                Tipo
                            </label>
                            <select
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                {...register('tipo')}
                            >
                                {tiposAmbiente.map((t) => (
                                    <option key={t.value} value={t.value}>{t.label}</option>
                                ))}
                            </select>
                            {errors.tipo && <p className="mt-1 text-sm text-red-600">{errors.tipo.message}</p>}
                        </div>
                        <Input
                            label="Capacidad"
                            type="number"
                            placeholder="30"
                            error={errors.capacidad?.message}
                            {...register('capacidad', { valueAsNumber: true })}
                        />
                    </div>

                    <div className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            id="activo"
                            className="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                            {...register('activo')}
                        />
                        <label htmlFor="activo" className="text-sm text-gray-700">
                            Ambiente activo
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
                            {editingAmbiente ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
