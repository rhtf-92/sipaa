import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Search, UserCog, Mail, Phone } from 'lucide-react';
import { Button, Input, DataTable, Badge, Pagination, Modal } from '../../components/ui';
import { useDocentes, useCreateDocente, useUpdateDocente, useDeleteDocente } from '../../hooks/useDocentes';
import type { Docente } from '../../types/planificacion';

const docenteSchema = z.object({
    codigo: z.string().min(1, 'Código requerido').max(20, 'Máximo 20 caracteres'),
    tipo_documento: z.string().min(1, 'Tipo de documento requerido'),
    numero_documento: z.string().min(1, 'Número de documento requerido').max(20, 'Máximo 20 caracteres'),
    nombres: z.string().min(1, 'Nombres requeridos').max(100, 'Máximo 100 caracteres'),
    apellido_paterno: z.string().min(1, 'Apellido paterno requerido').max(50, 'Máximo 50 caracteres'),
    apellido_materno: z.string().max(50, 'Máximo 50 caracteres').optional(),
    genero: z.enum(['M', 'F']),
    email: z.string().email('Email inválido'),
    telefono: z.string().max(20, 'Máximo 20 caracteres').optional(),
    especialidad: z.string().max(100, 'Máximo 100 caracteres').optional(),
    grado_academico: z.string().max(100, 'Máximo 100 caracteres').optional(),
    tipo_contrato: z.string().min(1, 'Tipo de contrato requerido'),
    estado: z.string().min(1, 'Estado requerido'),
    activo: z.boolean(),
});

type DocenteForm = z.infer<typeof docenteSchema>;

const tiposDocumento = ['DNI', 'CE', 'Pasaporte'];
const tiposContrato = ['Nombrado', 'Contratado', 'CAS', 'Part-time'];
const estados = ['Activo', 'Licencia', 'Cesante', 'Jubilado'];

export function DocentesPage() {
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingDocente, setEditingDocente] = useState<Docente | null>(null);

    const { data, isLoading } = useDocentes({ page, per_page: 10, search });
    const createMutation = useCreateDocente();
    const updateMutation = useUpdateDocente();
    const deleteMutation = useDeleteDocente();

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<DocenteForm>({
        resolver: zodResolver(docenteSchema),
    });

    const openCreateModal = () => {
        setEditingDocente(null);
        reset({
            codigo: '',
            tipo_documento: 'DNI',
            numero_documento: '',
            nombres: '',
            apellido_paterno: '',
            apellido_materno: '',
            genero: 'M',
            email: '',
            telefono: '',
            especialidad: '',
            grado_academico: '',
            tipo_contrato: 'Contratado',
            estado: 'Activo',
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (docente: Docente) => {
        setEditingDocente(docente);
        reset({
            codigo: docente.codigo,
            tipo_documento: docente.tipo_documento,
            numero_documento: docente.numero_documento,
            nombres: docente.nombres,
            apellido_paterno: docente.apellido_paterno,
            apellido_materno: docente.apellido_materno || '',
            genero: docente.genero,
            email: docente.email,
            telefono: docente.telefono || '',
            especialidad: docente.especialidad || '',
            grado_academico: docente.grado_academico || '',
            tipo_contrato: docente.tipo_contrato,
            estado: docente.estado,
            activo: docente.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingDocente(null);
        reset();
    };

    const onSubmit = async (formData: DocenteForm) => {
        try {
            if (editingDocente) {
                await updateMutation.mutateAsync({ id: editingDocente.id, data: formData });
            } else {
                await createMutation.mutateAsync(formData);
            }
            closeModal();
        } catch (error) {
            console.error('Error:', error);
        }
    };

    const handleDelete = async (id: number) => {
        if (confirm('¿Está seguro de eliminar este docente?')) {
            await deleteMutation.mutateAsync(id);
        }
    };

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Activo': 'success',
            'Licencia': 'warning',
            'Cesante': 'danger',
            'Jubilado': 'info',
        };
        return variants[estado] || 'default';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        {
            key: 'nombre_completo',
            header: 'Docente',
            render: (d: Docente) => (
                <div>
                    <p className="font-medium text-gray-900">{d.nombre_completo}</p>
                    <p className="text-sm text-gray-500">{d.especialidad || 'Sin especialidad'}</p>
                </div>
            ),
        },
        {
            key: 'contacto',
            header: 'Contacto',
            render: (d: Docente) => (
                <div className="space-y-1">
                    <p className="text-sm flex items-center gap-1">
                        <Mail size={14} className="text-gray-400" />
                        {d.email}
                    </p>
                    {d.telefono && (
                        <p className="text-sm flex items-center gap-1">
                            <Phone size={14} className="text-gray-400" />
                            {d.telefono}
                        </p>
                    )}
                </div>
            ),
        },
        { key: 'grado_academico', header: 'Grado' },
        {
            key: 'tipo_contrato',
            header: 'Contrato',
            render: (d: Docente) => (
                <Badge variant="info">{d.tipo_contrato}</Badge>
            ),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (d: Docente) => (
                <Badge variant={getEstadoBadge(d.estado)}>{d.estado}</Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (docente: Docente) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(docente); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); handleDelete(docente.id); }}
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
                        <UserCog className="text-blue-600" size={28} />
                        Docentes
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión del personal docente</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Docente
                </Button>
            </div>

            <div className="flex items-center gap-4">
                <div className="relative flex-1 max-w-md">
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                    <input
                        type="text"
                        placeholder="Buscar docentes..."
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
                emptyMessage="No se encontraron docentes"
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
                title={editingDocente ? 'Editar Docente' : 'Nuevo Docente'}
                size="lg"
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-3 gap-4">
                        <Input
                            label="Código"
                            placeholder="DOC-001"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Tipo Doc.</label>
                            <select
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                {...register('tipo_documento')}
                            >
                                {tiposDocumento.map((t) => (
                                    <option key={t} value={t}>{t}</option>
                                ))}
                            </select>
                        </div>
                        <Input
                            label="Número Documento"
                            placeholder="12345678"
                            error={errors.numero_documento?.message}
                            {...register('numero_documento')}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-4">
                        <Input
                            label="Nombres"
                            placeholder="Juan Carlos"
                            error={errors.nombres?.message}
                            {...register('nombres')}
                        />
                        <Input
                            label="Apellido Paterno"
                            placeholder="García"
                            error={errors.apellido_paterno?.message}
                            {...register('apellido_paterno')}
                        />
                        <Input
                            label="Apellido Materno"
                            placeholder="López"
                            error={errors.apellido_materno?.message}
                            {...register('apellido_materno')}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Género</label>
                            <select
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                {...register('genero')}
                            >
                                <option value="M">Masculino</option>
                                <option value="F">Femenino</option>
                            </select>
                        </div>
                        <Input
                            label="Email"
                            type="email"
                            placeholder="docente@email.com"
                            error={errors.email?.message}
                            {...register('email')}
                        />
                        <Input
                            label="Teléfono"
                            placeholder="999888777"
                            error={errors.telefono?.message}
                            {...register('telefono')}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Especialidad"
                            placeholder="Matemáticas"
                            error={errors.especialidad?.message}
                            {...register('especialidad')}
                        />
                        <Input
                            label="Grado Académico"
                            placeholder="Magíster"
                            error={errors.grado_academico?.message}
                            {...register('grado_academico')}
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Tipo Contrato</label>
                            <select
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                {...register('tipo_contrato')}
                            >
                                {tiposContrato.map((t) => (
                                    <option key={t} value={t}>{t}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                            <select
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                {...register('estado')}
                            >
                                {estados.map((e) => (
                                    <option key={e} value={e}>{e}</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            id="activo"
                            className="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                            {...register('activo')}
                        />
                        <label htmlFor="activo" className="text-sm text-gray-700">
                            Docente activo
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
                            {editingDocente ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
