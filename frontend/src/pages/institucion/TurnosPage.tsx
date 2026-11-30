import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search, Clock } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, Modal } from '../../components/ui';
import { useTurnos, useCreateTurno, useUpdateTurno, useDeleteTurno } from '../../hooks';
import type { Turno } from '../../types/institucion';

const turnoSchema = z.object({
    codigo: z.string().min(1, 'Código requerido').max(10, 'Máximo 10 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(50, 'Máximo 50 caracteres'),
    hora_inicio: z.string().min(1, 'Hora inicio requerida'),
    hora_fin: z.string().min(1, 'Hora fin requerida'),
    activo: z.boolean(),
});

type TurnoForm = z.infer<typeof turnoSchema>;

export function TurnosPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingTurno, setEditingTurno] = useState<Turno | null>(null);

    const { data, isLoading } = useTurnos({ page, per_page: 10, search });
    const createMutation = useCreateTurno();
    const updateMutation = useUpdateTurno();
    const deleteMutation = useDeleteTurno();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<TurnoForm>({
        resolver: zodResolver(turnoSchema),
    });

    const openCreateModal = () => {
        setEditingTurno(null);
        reset({
            codigo: '',
            nombre: '',
            hora_inicio: '08:00',
            hora_fin: '13:00',
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (turno: Turno) => {
        setEditingTurno(turno);
        reset({
            codigo: turno.codigo,
            nombre: turno.nombre,
            hora_inicio: turno.hora_inicio,
            hora_fin: turno.hora_fin,
            activo: turno.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingTurno(null);
        reset();
    };

    const onSubmit = async (formData: TurnoForm) => {
        try {
            if (editingTurno) {
                await updateMutation.mutateAsync({ id: editingTurno.id, data: formData });
            } else {
                await createMutation.mutateAsync(formData);
            }
            closeModal();
        } catch (error) {
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        if (confirm('¿Está seguro de eliminar este turno?')) {
            await deleteMutation.mutateAsync(id);
        }
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Nombre' },
        {
            key: 'hora_inicio',
            header: 'Hora Inicio',
            render: (t: Turno) => (
                <span className="font-mono text-sm">{t.hora_inicio}</span>
            ),
        },
        {
            key: 'hora_fin',
            header: 'Hora Fin',
            render: (t: Turno) => (
                <span className="font-mono text-sm">{t.hora_fin}</span>
            ),
        },
        {
            key: 'activo',
            header: 'Estado',
            render: (turno: Turno) => (
                <Badge variant={turno.activo ? 'success' : 'danger'}>
                    {turno.activo ? 'Activo' : 'Inactivo'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (turno: Turno) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(turno); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); void handleDelete(turno.id); }}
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
                        <Clock className="text-blue-600" size={28} />
                        Turnos
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de turnos académicos</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Turno
                </Button>
            </div>

            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar turnos..."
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
                emptyMessage="No se encontraron turnos"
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
                title={editingTurno ? 'Editar Turno' : 'Nuevo Turno'}
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="Ej: M, T, N"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Mañana, Tarde, Noche"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Hora Inicio"
                            type="time"
                            error={errors.hora_inicio?.message}
                            {...register('hora_inicio')}
                        />
                        <Input
                            label="Hora Fin"
                            type="time"
                            error={errors.hora_fin?.message}
                            {...register('hora_fin')}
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
                            Turno activo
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
                            {editingTurno ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
