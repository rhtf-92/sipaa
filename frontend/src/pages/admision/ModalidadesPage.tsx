import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, Tag, Percent } from 'lucide-react';
import { Button, Input, DataTable, Badge, Modal } from '../../components/ui';

// Datos mock
const mockModalidades = [
    { id: 1, codigo: 'ORD', nombre: 'Ordinario', descripcion: 'Postulantes egresados de educación secundaria', porcentaje_vacantes: 70, requisitos: 'Certificado de estudios, DNI', activo: true },
    { id: 2, codigo: 'TRAS', nombre: 'Traslado Externo', descripcion: 'Postulantes de otras instituciones', porcentaje_vacantes: 10, requisitos: 'Constancia de matrícula, sílabos', activo: true },
    { id: 3, codigo: 'CEPRE', nombre: 'Centro Pre', descripcion: 'Egresados del centro preuniversitario', porcentaje_vacantes: 15, requisitos: 'Certificado centro pre', activo: true },
    { id: 4, codigo: 'DISC', nombre: 'Discapacidad', descripcion: 'Personas con discapacidad', porcentaje_vacantes: 5, requisitos: 'Certificado de discapacidad CONADIS', activo: true },
];

const modalidadSchema = z.object({
    codigo: z.string().min(1, 'Código requerido').max(10, 'Máximo 10 caracteres'),
    nombre: z.string().min(1, 'Nombre requerido').max(100, 'Máximo 100 caracteres'),
    descripcion: z.string().optional(),
    porcentaje_vacantes: z.number().min(0, 'Mínimo 0%').max(100, 'Máximo 100%'),
    requisitos: z.string().optional(),
    activo: z.boolean(),
});

type ModalidadForm = z.infer<typeof modalidadSchema>;

interface ModalidadRow {
    id: number;
    codigo: string;
    nombre: string;
    descripcion: string;
    porcentaje_vacantes: number;
    requisitos: string;
    activo: boolean;
}

export function ModalidadesPage() {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingModalidad, setEditingModalidad] = useState<ModalidadRow | null>(null);

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<ModalidadForm>({
        resolver: zodResolver(modalidadSchema),
    });

    const openCreateModal = () => {
        setEditingModalidad(null);
        reset({
            codigo: '',
            nombre: '',
            descripcion: '',
            porcentaje_vacantes: 10,
            requisitos: '',
            activo: true,
        });
        setIsModalOpen(true);
    };

    const openEditModal = (modalidad: ModalidadRow) => {
        setEditingModalidad(modalidad);
        reset({
            codigo: modalidad.codigo,
            nombre: modalidad.nombre,
            descripcion: modalidad.descripcion,
            porcentaje_vacantes: modalidad.porcentaje_vacantes,
            requisitos: modalidad.requisitos,
            activo: modalidad.activo,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingModalidad(null);
    };

    const onSubmit = async (formData: ModalidadForm) => {
        console.log('Submit:', formData);
        closeModal();
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        {
            key: 'nombre',
            header: 'Modalidad',
            render: (m: ModalidadRow) => (
                <div>
                    <p className="font-medium text-gray-900">{m.nombre}</p>
                    <p className="text-sm text-gray-500">{m.descripcion}</p>
                </div>
            ),
        },
        {
            key: 'porcentaje_vacantes',
            header: 'Vacantes',
            render: (m: ModalidadRow) => (
                <div className="flex items-center gap-2">
                    <Percent size={14} className="text-blue-500" />
                    <span className="font-bold text-lg">{m.porcentaje_vacantes}%</span>
                </div>
            ),
        },
        {
            key: 'requisitos',
            header: 'Requisitos',
            render: (m: ModalidadRow) => (
                <p className="text-sm text-gray-600 max-w-xs truncate">{m.requisitos}</p>
            ),
        },
        {
            key: 'activo',
            header: 'Estado',
            render: (m: ModalidadRow) => (
                <Badge variant={m.activo ? 'success' : 'danger'}>
                    {m.activo ? 'Activo' : 'Inactivo'}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (modalidad: ModalidadRow) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(modalidad); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Eliminar', modalidad.id); }}
                        className="p-1 text-red-600 hover:bg-red-50 rounded"
                    >
                        <Trash2 size={16} />
                    </button>
                </div>
            ),
        },
    ];

    // Calcular total de porcentajes
    const totalPorcentaje = mockModalidades.reduce((acc, m) => acc + m.porcentaje_vacantes, 0);

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <Tag className="text-blue-600" size={28} />
                        Modalidades de Admisión
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de modalidades y cuotas de vacantes</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nueva Modalidad
                </Button>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total Modalidades</p>
                    <p className="text-2xl font-bold text-gray-900">{mockModalidades.length}</p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Activas</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {mockModalidades.filter(m => m.activo).length}
                    </p>
                </div>
                <div className={`p-4 rounded-xl border ${totalPorcentaje === 100 ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200'}`}>
                    <p className={`text-sm ${totalPorcentaje === 100 ? 'text-green-600' : 'text-yellow-600'}`}>
                        Total Asignado
                    </p>
                    <p className={`text-2xl font-bold ${totalPorcentaje === 100 ? 'text-green-700' : 'text-yellow-700'}`}>
                        {totalPorcentaje}%
                    </p>
                </div>
                <div className={`p-4 rounded-xl border ${totalPorcentaje === 100 ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'}`}>
                    <p className={`text-sm ${totalPorcentaje === 100 ? 'text-green-600' : 'text-red-600'}`}>
                        Disponible
                    </p>
                    <p className={`text-2xl font-bold ${totalPorcentaje === 100 ? 'text-green-700' : 'text-red-700'}`}>
                        {100 - totalPorcentaje}%
                    </p>
                </div>
            </div>

            {totalPorcentaje !== 100 && (
                <div className="bg-yellow-50 border border-yellow-200 p-4 rounded-xl">
                    <p className="text-yellow-800 font-medium">
                        ⚠️ La suma de porcentajes debe ser 100%. Actualmente: {totalPorcentaje}%
                    </p>
                </div>
            )}

            <DataTable
                data={mockModalidades}
                columns={columns}
                isLoading={false}
                emptyMessage="No se encontraron modalidades"
            />

            <Modal
                isOpen={isModalOpen}
                onClose={closeModal}
                title={editingModalidad ? 'Editar Modalidad' : 'Nueva Modalidad'}
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="ORD"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Ordinario"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <Input
                        label="Descripción"
                        placeholder="Descripción de la modalidad"
                        error={errors.descripcion?.message}
                        {...register('descripcion')}
                    />

                    <Input
                        label="Porcentaje de Vacantes (%)"
                        type="number"
                        placeholder="10"
                        error={errors.porcentaje_vacantes?.message}
                        {...register('porcentaje_vacantes', { valueAsNumber: true })}
                    />

                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Requisitos</label>
                        <textarea
                            rows={3}
                            placeholder="Lista de requisitos separados por coma"
                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            {...register('requisitos')}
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
                            Modalidad activa
                        </label>
                    </div>

                    <div className="flex justify-end gap-3 pt-4 border-t">
                        <Button type="button" variant="outline" onClick={closeModal}>
                            Cancelar
                        </Button>
                        <Button type="submit">
                            {editingModalidad ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
