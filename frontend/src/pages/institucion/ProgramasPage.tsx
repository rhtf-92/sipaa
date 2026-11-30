import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, Modal } from '../../components/ui';
import { useProgramas, useCreatePrograma, useUpdatePrograma, useDeletePrograma } from '../../hooks';
import type { ProgramaEstudio } from '../../types/institucion';

const programaSchema = z.object({
    codigo: z.string().min(1, 'Código requerido').max(20, 'Máximo 20 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(150, 'Máximo 150 caracteres'),
    descripcion: z.string().optional(),
    duracion_semestres: z.number().min(1, 'Mínimo 1 semestre').max(10, 'Máximo 10 semestres'),
    grado_academico: z.string().optional(),
    titulo_otorgado: z.string().optional(),
    activo: z.boolean(),
});

type ProgramaForm = z.infer<typeof programaSchema>;

export function ProgramasPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingPrograma, setEditingPrograma] = useState<ProgramaEstudio | null>(null);

    const { data, isLoading } = useProgramas({ page, per_page: 10, search });
    const createMutation = useCreatePrograma();
    const updateMutation = useUpdatePrograma();
    const deleteMutation = useDeletePrograma();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<ProgramaForm>({
        resolver: zodResolver(programaSchema),
    });

    const openCreateModal = () => {
        setEditingPrograma(null);
        reset({
            codigo: '',
            nombre: '',
            descripcion: '',
            duracion_semestres: 6,
            grado_academico: '',
            titulo_otorgado: '',
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (programa: ProgramaEstudio) => {
        setEditingPrograma(programa);
        reset({
            codigo: programa.codigo,
            nombre: programa.nombre,
            descripcion: programa.descripcion || '',
            duracion_semestres: programa.duracion_semestres,
            grado_academico: programa.grado_academico || '',
            titulo_otorgado: programa.titulo_otorgado || '',
            activo: programa.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingPrograma(null);
        reset();
    };

    const onSubmit = async (formData: ProgramaForm) => {
        try {
            if (editingPrograma) {
                await updateMutation.mutateAsync({ id: editingPrograma.id, data: formData });
            } else {
                await createMutation.mutateAsync(formData);
            }
            closeModal();
        } catch (error) {
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        if (confirm('¿Está seguro de eliminar este programa?')) {
            await deleteMutation.mutateAsync(id);
        }
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Nombre' },
        {
            key: 'duracion_semestres',
            header: 'Duración',
            render: (p: ProgramaEstudio) => `${p.duracion_semestres} semestres`
        },
        { key: 'grado_academico', header: 'Grado' },
        {
            key: 'activo',
            header: 'Estado',
            render: (programa: ProgramaEstudio) => (
                <Badge variant={programa.activo ? 'success' : 'danger'}>
                    {programa.activo ? 'Activo' : 'Inactivo'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (programa: ProgramaEstudio) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(programa); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); void handleDelete(programa.id); }}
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
                    <h1 className="text-2xl font-bold text-gray-900">Programas de Estudio</h1>
                    <p className="text-gray-500 mt-1">Gestión de programas académicos</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Programa
                </Button>
            </div>

            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar programas..."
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
                emptyMessage="No se encontraron programas"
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
                title={editingPrograma ? 'Editar Programa' : 'Nuevo Programa'}
                size="lg"
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="Ej: PROG-001"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Nombre del programa"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <Input
                        label="Descripción"
                        placeholder="Descripción del programa"
                        error={errors.descripcion?.message}
                        {...register('descripcion')}
                    />

                    <div className="grid grid-cols-3 gap-4">
                        <Input
                            label="Duración (semestres)"
                            type="number"
                            placeholder="6"
                            error={errors.duracion_semestres?.message}
                            {...register('duracion_semestres', { valueAsNumber: true })}
                        />
                        <Input
                            label="Grado Académico"
                            placeholder="Técnico"
                            error={errors.grado_academico?.message}
                            {...register('grado_academico')}
                        />
                        <Input
                            label="Título Otorgado"
                            placeholder="Título profesional"
                            error={errors.titulo_otorgado?.message}
                            {...register('titulo_otorgado')}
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
                            Programa activo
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
                            {editingPrograma ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
