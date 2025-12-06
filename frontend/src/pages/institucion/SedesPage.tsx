import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, useToast } from '../../components/ui';
import { Modal } from '../../components/ui/Modal';
import { useSedes, useCreateSede, useUpdateSede, useDeleteSede } from '../../hooks';
import { useConfirm } from '../../hooks/useConfirm';
import type { Sede } from '../../types/institucion';

const sedeSchema = z.object({
    codigo: z.string().min(1, 'Código requerido').max(10, 'Máximo 10 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(100, 'Máximo 100 caracteres'),
    direccion: z.string().optional(),
    telefono: z.string().optional(),
    email: z.string().email('Email inválido').optional().or(z.literal('')),
    activo: z.boolean(),
});

type SedeForm = z.infer<typeof sedeSchema>;

export function SedesPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingSede, setEditingSede] = useState<Sede | null>(null);

    const { data, isLoading } = useSedes({ page, per_page: 10, search });
    const createMutation = useCreateSede();
    const updateMutation = useUpdateSede();
    const deleteMutation = useDeleteSede();
    const toast = useToast();
    const { confirm, ConfirmDialog } = useConfirm();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<SedeForm>({
        resolver: zodResolver(sedeSchema),
    });

    const openCreateModal = () => {
        setEditingSede(null);
        reset({ codigo: '', nombre: '', direccion: '', telefono: '', email: '', activo: true });
        setIsModalOpen(true);
    };

    const openEditModal = (sede: Sede) => {
        setEditingSede(sede);
        reset({
            codigo: sede.codigo,
            nombre: sede.nombre,
            direccion: sede.direccion || '',
            telefono: sede.telefono || '',
            email: sede.email || '',
            activo: sede.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingSede(null);
        reset();
    };

    const onSubmit = async (formData: SedeForm) => {
        try {
            if (editingSede) {
                await updateMutation.mutateAsync({ id: editingSede.id, data: formData });
                toast.success('Sede actualizada', 'Los cambios se guardaron correctamente');
            } else {
                await createMutation.mutateAsync(formData);
                toast.success('Sede creada', 'La sede se creó correctamente');
            }
            closeModal();
        } catch (error) {
            toast.error('Error', 'No se pudo guardar la sede');
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        const confirmed = await confirm({
            title: 'Eliminar Sede',
            message: '¿Está seguro de eliminar esta sede? Esta acción no se puede deshacer.',
            confirmText: 'Eliminar',
            cancelText: 'Cancelar',
            variant: 'danger',
        });

        if (confirmed) {
            try {
                await deleteMutation.mutateAsync(id);
                toast.success('Sede eliminada', 'La sede se eliminó correctamente');
            } catch (error) {
                toast.error('Error', 'No se pudo eliminar la sede');
            }
        }
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Nombre' },
        { key: 'direccion', header: 'Dirección' },
        { key: 'telefono', header: 'Teléfono' },
        {
            key: 'activo',
            header: 'Estado',
            render: (sede: Sede) => (
                <Badge variant={sede.activo ? 'success' : 'danger'}>
                    {sede.activo ? 'Activo' : 'Inactivo'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (sede: Sede) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(sede); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); handleDelete(sede.id); }}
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
            {/* Header */}
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Sedes</h1>
                    <p className="text-gray-500 mt-1">Gestión de sedes institucionales</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nueva Sede
                </Button>
            </div>

            {/* Filters */}
            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar sedes..."
                        value={search}
                        onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                        className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>
            </div>

            {/* Table */}
            <DataTable
                data={data?.data || []}
                columns={columns}
                isLoading={isLoading}
                emptyMessage="No se encontraron sedes"
            />

            {/* Pagination */}
            {data?.meta && (
                <Pagination
                    currentPage={data.meta.current_page}
                    totalPages={data.meta.last_page}
                    onPageChange={setPage}
                />
            )}

            {/* Modal */}
            <Modal
                isOpen={isModalOpen}
                onClose={closeModal}
                title={editingSede ? 'Editar Sede' : 'Nueva Sede'}
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="Ej: SEDE-001"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Nombre de la sede"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <Input
                        label="Dirección"
                        placeholder="Dirección completa"
                        error={errors.direccion?.message}
                        {...register('direccion')}
                    />

                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Teléfono"
                            placeholder="Ej: 01-234567"
                            error={errors.telefono?.message}
                            {...register('telefono')}
                        />
                        <Input
                            label="Email"
                            type="email"
                            placeholder="sede@ejemplo.com"
                            error={errors.email?.message}
                            {...register('email')}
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
                            Sede activa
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
                            {editingSede ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
            <ConfirmDialog />
        </div>
    );
}
