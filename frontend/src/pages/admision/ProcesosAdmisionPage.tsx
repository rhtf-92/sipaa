import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { Plus, Pencil, Trash2, ClipboardList, Calendar, Users } from 'lucide-react';
import { Button, Input, DataTable, Badge, Modal } from '../../components/ui';
import { formatDate } from '../../lib/utils';

// Datos mock
const mockProcesos = [
    { id: 1, codigo: 'ADM-2024-I', nombre: 'Admisión 2024-I', fecha_inicio: '2024-01-15', fecha_fin: '2024-02-15', fecha_examen: '2024-02-20', vacantes: 500, inscritos: 456, estado: 'Finalizado' },
    { id: 2, codigo: 'ADM-2024-II', nombre: 'Admisión 2024-II', fecha_inicio: '2024-07-01', fecha_fin: '2024-07-31', fecha_examen: '2024-08-05', vacantes: 450, inscritos: 389, estado: 'En Curso' },
    { id: 3, codigo: 'ADM-2025-I', nombre: 'Admisión 2025-I', fecha_inicio: '2025-01-10', fecha_fin: '2025-02-10', fecha_examen: '2025-02-15', vacantes: 500, inscritos: 0, estado: 'Planificado' },
];

const procesoSchema = z.object({
    codigo: z.string().min(1, 'Código requerido'),
    nombre: z.string().min(1, 'Nombre requerido'),
    fecha_inicio_inscripcion: z.string().min(1, 'Fecha inicio requerida'),
    fecha_fin_inscripcion: z.string().min(1, 'Fecha fin requerida'),
    fecha_examen: z.string().min(1, 'Fecha examen requerida'),
    vacantes: z.number().min(1, 'Mínimo 1 vacante'),
    costo_inscripcion: z.number().min(0, 'Costo no puede ser negativo'),
    estado: z.string().min(1, 'Estado requerido'),
});

type ProcesoForm = z.infer<typeof procesoSchema>;

interface ProcesoRow {
    id: number;
    codigo: string;
    nombre: string;
    fecha_inicio: string;
    fecha_fin: string;
    fecha_examen: string;
    vacantes: number;
    inscritos: number;
    estado: string;
}

export function ProcesosAdmisionPage() {
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingProceso, setEditingProceso] = useState<ProcesoRow | null>(null);

    const {
        register,
        handleSubmit,
        reset,
        formState: { errors },
    } = useForm<ProcesoForm>({
        resolver: zodResolver(procesoSchema),
    });

    const openCreateModal = () => {
        setEditingProceso(null);
        reset({
            codigo: '',
            nombre: '',
            fecha_inicio_inscripcion: '',
            fecha_fin_inscripcion: '',
            fecha_examen: '',
            vacantes: 100,
            costo_inscripcion: 100,
            estado: 'Planificado',
        });
        setIsModalOpen(true);
    };

    const openEditModal = (proceso: ProcesoRow) => {
        setEditingProceso(proceso);
        reset({
            codigo: proceso.codigo,
            nombre: proceso.nombre,
            fecha_inicio_inscripcion: proceso.fecha_inicio,
            fecha_fin_inscripcion: proceso.fecha_fin,
            fecha_examen: proceso.fecha_examen,
            vacantes: proceso.vacantes,
            costo_inscripcion: 100,
            estado: proceso.estado,
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingProceso(null);
    };

    const onSubmit = async (formData: ProcesoForm) => {
        console.log('Submit:', formData);
        closeModal();
    };

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Planificado': 'info',
            'Inscripciones': 'warning',
            'En Curso': 'success',
            'Finalizado': 'default',
            'Cancelado': 'danger',
        };
        return variants[estado] || 'default';
    };

    const columns = [
        { key: 'codigo', header: 'Código' },
        { key: 'nombre', header: 'Nombre' },
        {
            key: 'periodo',
            header: 'Periodo Inscripción',
            render: (p: ProcesoRow) => (
                <div className="text-sm">
                    <p>{formatDate(p.fecha_inicio)}</p>
                    <p className="text-gray-500">al {formatDate(p.fecha_fin)}</p>
                </div>
            ),
        },
        {
            key: 'fecha_examen',
            header: 'Examen',
            render: (p: ProcesoRow) => (
                <div className="flex items-center gap-2">
                    <Calendar size={14} className="text-blue-500" />
                    <span>{formatDate(p.fecha_examen)}</span>
                </div>
            ),
        },
        {
            key: 'vacantes',
            header: 'Vacantes',
            render: (p: ProcesoRow) => (
                <div className="text-center">
                    <p className="font-bold text-lg">{p.vacantes}</p>
                </div>
            ),
        },
        {
            key: 'inscritos',
            header: 'Inscritos',
            render: (p: ProcesoRow) => (
                <div className="flex items-center gap-2">
                    <Users size={14} className="text-green-500" />
                    <span className="font-medium">{p.inscritos}</span>
                    <span className="text-gray-400 text-sm">({Math.round(p.inscritos / p.vacantes * 100)}%)</span>
                </div>
            ),
        },
        {
            key: 'estado',
            header: 'Estado',
            render: (p: ProcesoRow) => (
                <Badge variant={getEstadoBadge(p.estado)}>{p.estado}</Badge>
            ),
        },
        {
            key: 'actions',
            header: 'Acciones',
            render: (proceso: ProcesoRow) => (
                <div className="flex items-center gap-2">
                    <button
                        onClick={(e) => { e.stopPropagation(); openEditModal(proceso); }}
                        className="p-1 text-blue-600 hover:bg-blue-50 rounded"
                    >
                        <Pencil size={16} />
                    </button>
                    <button
                        onClick={(e) => { e.stopPropagation(); console.log('Eliminar', proceso.id); }}
                        className="p-1 text-red-600 hover:bg-red-50 rounded"
                    >
                        <Trash2 size={16} />
                    </button>
                </div>
            ),
        },
    ];

    const estados = ['Planificado', 'Inscripciones', 'En Curso', 'Finalizado', 'Cancelado'];

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <ClipboardList className="text-blue-600" size={28} />
                        Procesos de Admisión
                    </h1>
                    <p className="text-gray-500 mt-1">Gestión de procesos de admisión académica</p>
                </div>
                <Button onClick={openCreateModal}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Proceso
                </Button>
            </div>

            {/* Stats */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Total Procesos</p>
                    <p className="text-2xl font-bold text-gray-900">{mockProcesos.length}</p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">En Curso</p>
                    <p className="text-2xl font-bold text-green-700">
                        {mockProcesos.filter(p => p.estado === 'En Curso').length}
                    </p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Planificados</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {mockProcesos.filter(p => p.estado === 'Planificado').length}
                    </p>
                </div>
                <div className="bg-gray-50 p-4 rounded-xl border border-gray-200">
                    <p className="text-sm text-gray-600">Finalizados</p>
                    <p className="text-2xl font-bold text-gray-700">
                        {mockProcesos.filter(p => p.estado === 'Finalizado').length}
                    </p>
                </div>
            </div>

            <DataTable
                data={mockProcesos}
                columns={columns}
                isLoading={false}
                emptyMessage="No se encontraron procesos de admisión"
            />

            <Modal
                isOpen={isModalOpen}
                onClose={closeModal}
                title={editingProceso ? 'Editar Proceso' : 'Nuevo Proceso de Admisión'}
                size="lg"
            >
                <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label="Código"
                            placeholder="ADM-2025-I"
                            error={errors.codigo?.message}
                            {...register('codigo')}
                        />
                        <Input
                            label="Nombre"
                            placeholder="Admisión 2025-I"
                            error={errors.nombre?.message}
                            {...register('nombre')}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-4">
                        <Input
                            label="Inicio Inscripción"
                            type="date"
                            error={errors.fecha_inicio_inscripcion?.message}
                            {...register('fecha_inicio_inscripcion')}
                        />
                        <Input
                            label="Fin Inscripción"
                            type="date"
                            error={errors.fecha_fin_inscripcion?.message}
                            {...register('fecha_fin_inscripcion')}
                        />
                        <Input
                            label="Fecha Examen"
                            type="date"
                            error={errors.fecha_examen?.message}
                            {...register('fecha_examen')}
                        />
                    </div>

                    <div className="grid grid-cols-3 gap-4">
                        <Input
                            label="Vacantes"
                            type="number"
                            placeholder="100"
                            error={errors.vacantes?.message}
                            {...register('vacantes', { valueAsNumber: true })}
                        />
                        <Input
                            label="Costo Inscripción (S/.)"
                            type="number"
                            placeholder="100"
                            error={errors.costo_inscripcion?.message}
                            {...register('costo_inscripcion', { valueAsNumber: true })}
                        />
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

                    <div className="flex justify-end gap-3 pt-4 border-t">
                        <Button type="button" variant="outline" onClick={closeModal}>
                            Cancelar
                        </Button>
                        <Button type="submit">
                            {editingProceso ? 'Actualizar' : 'Crear'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </div>
    );
}
