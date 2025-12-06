import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search, BookOpen } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, Modal } from '../../components/ui';
import { useUnidadesDidacticas, useCreateUnidadDidactica, useUpdateUnidadDidactica, useDeleteUnidadDidactica } from '../../hooks/useUnidadesDidacticas';
import { useProgramas } from '../../hooks';
import type { UnidadDidactica } from '../../types/planificacion';

const unidadSchema = z.object({
    programa_estudio_id: z.number().min(1, 'Programa requerido'),
    codigo: z.string().min(1, 'Código requerido').max(20, 'Máximo 20 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(150, 'Máximo 150 caracteres'),
    descripcion: z.string().optional(),
    ciclo: z.number().min(1, 'Mínimo ciclo 1').max(10, 'Máximo ciclo 10'),
    creditos: z.number().min(1, 'Mínimo 1 crédito').max(10, 'Máximo 10 créditos'),
    horas_teoria: z.number().min(0, 'Mínimo 0 horas'),
    horas_practica: z.number().min(0, 'Mínimo 0 horas'),
    tipo: z.string().min(1, 'Tipo requerido'),
    activo: z.boolean(),
});

type UnidadForm = z.infer<typeof unidadSchema>;

const tiposUnidad = ['Obligatorio', 'Electivo', 'Transversal'];

export function UnidadesDidacticasPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [programaFilter, setProgramaFilter] = useState<number | undefined>();
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingUnidad, setEditingUnidad] = useState<UnidadDidactica | null>(null);

    const { data, isLoading } = useUnidadesDidacticas({ page, per_page: 10, search, programa_estudio_id: programaFilter });
    const { data: programasData } = useProgramas({ per_page: 100, activo: true });
    const createMutation = useCreateUnidadDidactica();
    const updateMutation = useUpdateUnidadDidactica();
    const deleteMutation = useDeleteUnidadDidactica();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<UnidadForm>({
        resolver: zodResolver(unidadSchema),
    });

    const openCreateModal = () => {
        setEditingUnidad(null);
        reset({
            programa_estudio_id: programasData?.data?.[0]?.id || 0,
            codigo: '',
            nombre: '',
            descripcion: '',
            ciclo: 1,
            creditos: 3,
            horas_teoria: 2,
            horas_practica: 2,
            tipo: 'Obligatorio',
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (unidad: UnidadDidactica) => {
        setEditingUnidad(unidad);
        reset({
            programa_estudio_id: unidad.programa_estudio_id,
            codigo: unidad.codigo,
            nombre: unidad.nombre,
            descripcion: unidad.descripcion || '',
            ciclo: unidad.ciclo,
            creditos: unidad.creditos,
            horas_teoria: unidad.horas_teoria,
            horas_practica: unidad.horas_practica,
            tipo: unidad.tipo,
            activo: unidad.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingUnidad(null);
        reset();
    };

    const onSubmit = async (formData: UnidadForm) => {
        try {
            if (editingUnidad) {
                await updateMutation.mutateAsync({ id: editingUnidad.id, data: formData });
            } else {
                await createMutation.mutateAsync(formData);
            }
            closeModal();
        } catch (error) {
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        if (confirm('¿Está seguro de eliminar esta unidad didáctica?')) {
            await deleteMutation.mutateAsync(id);
        }
    };

    const getTipoBadge = (tipo: string) => {
        const variants: Record<string, 'success' | 'warning' | 'info' | 'default'> = {
            'Obligatorio': 'success',
            'Electivo': 'info',
            'Transversal': 'warning',
        };
        return variants[tipo] || 'default';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        {
            key: 'nombre',
            header: 'Unidad Didáctica',
            render: (u: UnidadDidactica) => (
                <div>
                    <p className="font-medium text-gray-900">{u.nombre}</p>
                    <p className="text-sm text-gray-500">{u.programa_estudio?.nombre}</p>
                </div>
            ),
        },
        {
            key: 'ciclo',
            header: 'Ciclo',
            render: (u: UnidadDidactica) => (
                <span className="font-medium text-blue-600">Ciclo {u.ciclo}</span>
            ),
        },
        {
            key: 'creditos',
            header: 'Créditos',
            render: (u: UnidadDidactica) => (
                <span className="font-medium">{u.creditos}</span>
            ),
        },
        {
            key: 'horas',
            header: 'Horas (T/P)',
            render: (u: UnidadDidactica) => (
                <span className="text-sm">{u.horas_teoria}T / {u.horas_practica}P</span>
            ),
        },
        {
            key: 'tipo',
            header: 'Tipo',
            render: (u: UnidadDidactica) => (
                <Badge variant={getTipoBadge(u.tipo)}>{u.tipo}</Badge>
            ),
        },
        {
            key: 'activo',
            header: 'Estado',
            render: (u: UnidadDidactica) => (
                <Badge variant={u.activo ? 'success' : 'danger'}>
                    {u.activo ? 'Activo' : 'Inactivo'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (unidad: UnidadDidactica) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(unidad); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); handleDelete(unidad.id); }}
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
                        <BookOpen className="text-blue-600" size={28} />
                        Unidades Didácticas
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de cursos y asignaturas</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nueva Unidad
                </Button>
            </div>

            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar unidades..."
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
            </div>

            <DataTable
                data={data?.data || []}
                columns={columns}
                isLoading={isLoading}
                emptyMessage="No se encontraron unidades didácticas"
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
                title={editingUnidad ? 'Editar Unidad Didáctica' : 'Nueva Unidad Didáctica'}
                size="lg"
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Programa de Estudio</label>
                        <select
                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            {...register('programa_estudio_id', { valueAsNumber: true })}
                        >
                            <option value="">Seleccione un programa</option>
                            {programasData?.data?.map((p) => (
                                <option key={p.id} value={p.id}>{p.nombre}</option>
                            ))}
                        </select>
                        {errors.programa_estudio_id && <p className="mt-1 text-sm text-red-600">{errors.programa_estudio_id.message}</p>}
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="UD-001"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Matemática Básica"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <Input
                        label="Descripción"
                        placeholder="Descripción de la unidad didáctica"
                        error={errors.descripcion?.message}
                        {...register('descripcion')}
                    />

                    <div className="grid grid-cols-4 gap-4">
                        <Input
                            label="Ciclo"
                            type="number"
                            placeholder="1"
                            error={errors.ciclo?.message}
                            {...register('ciclo', { valueAsNumber: true })}
                        />
                        <Input
                            label="Créditos"
                            type="number"
                            placeholder="3"
                            error={errors.creditos?.message}
                            {...register('creditos', { valueAsNumber: true })}
                        />
                        <Input
                            label="Horas Teoría"
                            type="number"
                            placeholder="2"
                            error={errors.horas_teoria?.message}
                            {...register('horas_teoria', { valueAsNumber: true })}
                        />
                        <Input
                            label="Horas Práctica"
                            type="number"
                            placeholder="2"
                            error={errors.horas_practica?.message}
                            {...register('horas_practica', { valueAsNumber: true })}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                            <select
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                {...register('tipo')}
                            >
                                {tiposUnidad.map((t) => (
                                    <option key={t} value={t}>{t}</option>
                                ))}
                            </select>
                        </div>
                        <div className="flex items-end">
                            <div className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    id="activo"
                                    className="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                    {...register('activo')}
                                />
                                <label htmlFor="activo" className="text-sm text-gray-700">
                                    Unidad activa
                                </label>
                            </div>
                        </div>
                    </div>

                    <div className="flex justify-end gap-3 pt-4 border-t">
                        <Button type="button" variant="outline" onClick={closeModal}>
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            isLoading={createMutation.isPending || updateMutation.isPending}
                        >
                            {editingUnidad ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
