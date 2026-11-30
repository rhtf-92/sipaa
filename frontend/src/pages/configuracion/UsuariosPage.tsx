import { useState } from 'react';
import { Users, Plus, Search, Edit2, Trash2, Shield, Mail, Calendar, X, Save } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle, Button, Modal, Input, Badge } from '../../components/ui';
import { useToast } from '../../components/ui/toastContext';
import { useConfirm } from '../../hooks/useConfirm';
import {
    useUsuarios,
    useCreateUsuario,
    useUpdateUsuario,
    useDeleteUsuario,
    useAssignRole,
    useRoles
} from '../../hooks';
import type { User, CreateUserRequest, UpdateUserRequest } from '../../types/usuarios';

export function UsuariosPage() {
    const toast = useToast();
    const { confirm, ConfirmDialog } = useConfirm();

    // Estados
    const [search, setSearch] = useState('');
    const [roleFilter, setRoleFilter] = useState('');
    const [page, setPage] = useState(1);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isRoleModalOpen, setIsRoleModalOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<User | null>(null);
    const [selectedUserForRole, setSelectedUserForRole] = useState<User | null>(null);

    // Form state
    const [formData, setFormData] = useState({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: '',
    });

    // Queries
    const { data: usuariosData, isLoading, error } = useUsuarios({
        search: search || undefined,
        role: roleFilter || undefined,
        page,
        per_page: 10
    });
    const { data: rolesData } = useRoles();

    // Mutations
    const createUsuario = useCreateUsuario();
    const updateUsuario = useUpdateUsuario();
    const deleteUsuario = useDeleteUsuario();
    const assignRole = useAssignRole();

    const usuarios = usuariosData?.data || [];
    const roles = rolesData?.data || [];

    const handleOpenCreate = () => {
        setEditingUser(null);
        setFormData({ name: '', email: '', password: '', password_confirmation: '', role: '' });
        setIsModalOpen(true);
    };

    const handleOpenEdit = (user: User) => {
        setEditingUser(user);
        setFormData({
            name: user.name,
            email: user.email,
            password: '',
            password_confirmation: '',
            role: (user.roles || [])[0]?.name || '',
        });
        setIsModalOpen(true);
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        try {
            if (editingUser) {
                const updateData: UpdateUserRequest & { id: number } = {
                    id: editingUser.id,
                    name: formData.name,
                    email: formData.email,
                };
                if (formData.password) {
                    updateData.password = formData.password;
                    updateData.password_confirmation = formData.password_confirmation;
                }
                await updateUsuario.mutateAsync(updateData);
                toast.success('Usuario actualizado correctamente');
            } else {
                const createData: CreateUserRequest = {
                    name: formData.name,
                    email: formData.email,
                    password: formData.password,
                    password_confirmation: formData.password_confirmation,
                    role: formData.role || undefined,
                };
                await createUsuario.mutateAsync(createData);
                toast.success('Usuario creado correctamente');
            }
            setIsModalOpen(false);
        } catch (err: unknown) {
            const errorMessage = err instanceof Error ? err.message : 'Error al guardar usuario';
            toast.error(errorMessage);
        }
    };

    const handleDelete = async (user: User) => {
        const confirmed = await confirm({
            title: 'Eliminar Usuario',
            message: `¿Está seguro de eliminar al usuario "${user.name}"? Esta acción no se puede deshacer.`,
            confirmText: 'Eliminar',
            cancelText: 'Cancelar',
            variant: 'danger',
        });

        if (confirmed) {
            try {
                await deleteUsuario.mutateAsync(user.id);
                toast.success('Usuario eliminado correctamente');
            } catch (err: unknown) {
                const errorMessage = err instanceof Error ? err.message : 'Error al eliminar usuario';
                toast.error(errorMessage);
            }
        }
    };

    const handleOpenRoleModal = (user: User) => {
        setSelectedUserForRole(user);
        setIsRoleModalOpen(true);
    };

    const handleAssignRole = async (roleName: string) => {
        if (!selectedUserForRole) return;

        try {
            await assignRole.mutateAsync({ userId: selectedUserForRole.id, role: roleName });
            toast.success(`Rol "${roleName}" asignado correctamente`);
            setIsRoleModalOpen(false);
        } catch (err: unknown) {
            const errorMessage = err instanceof Error ? err.message : 'Error al asignar rol';
            toast.error(errorMessage);
        }
    };

    const getRoleBadgeColor = (roleName: string): 'blue' | 'green' | 'yellow' | 'red' | 'purple' | 'gray' => {
        const colorMap: Record<string, 'blue' | 'green' | 'yellow' | 'red' | 'purple' | 'gray'> = {
            'Super Administrador': 'red',
            'Director General': 'purple',
            'Gestor Pedagógico': 'blue',
            'Secretario Académico': 'green',
            'Docente': 'yellow',
            'Estudiante': 'gray',
        };
        return colorMap[roleName] || 'gray';
    };

    if (error) {
        return (
            <div className="flex items-center justify-center h-64">
                <p className="text-red-500">Error al cargar usuarios</p>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-center">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <Users className="text-blue-600" size={28} />
                        Gestión de Usuarios
                    </h1>
                    <p className="text-gray-500 mt-1">Administra los usuarios del sistema SIPAA</p>
                </div>
                <Button onClick={handleOpenCreate}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Usuario
                </Button>
            </div>

            {/* Filtros */}
            <Card>
                <CardContent className="p-4">
                    <div className="flex gap-4">
                        <div className="flex-1 relative">
                            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                            <input
                                type="text"
                                placeholder="Buscar por nombre o email..."
                                value={search}
                                onChange={(e) => { setSearch(e.target.value); setPage(1); }}
                                className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            />
                        </div>
                        <select
                            value={roleFilter}
                            onChange={(e) => { setRoleFilter(e.target.value); setPage(1); }}
                            className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                            <option value="">Todos los roles</option>
                            {roles.map((role) => (
                                <option key={role.id} value={role.name}>{role.name}</option>
                            ))}
                        </select>
                    </div>
                </CardContent>
            </Card>

            {/* Tabla de usuarios */}
            <Card>
                <CardHeader>
                    <CardTitle>Usuarios ({usuariosData?.meta?.total || 0})</CardTitle>
                </CardHeader>
                <CardContent>
                    {isLoading ? (
                        <div className="flex items-center justify-center h-64">
                            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full">
                                <thead>
                                    <tr className="border-b border-gray-200">
                                        <th className="text-left py-3 px-4 font-medium text-gray-600">Usuario</th>
                                        <th className="text-left py-3 px-4 font-medium text-gray-600">Email</th>
                                        <th className="text-left py-3 px-4 font-medium text-gray-600">Rol</th>
                                        <th className="text-left py-3 px-4 font-medium text-gray-600">Creado</th>
                                        <th className="text-center py-3 px-4 font-medium text-gray-600">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {usuarios.map((user) => (
                                        <tr key={user.id} className="border-b border-gray-100 hover:bg-gray-50">
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-3">
                                                    <div className="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                                                        <span className="text-blue-600 font-medium">
                                                            {user.name.charAt(0).toUpperCase()}
                                                        </span>
                                                    </div>
                                                    <span className="font-medium text-gray-900">{user.name}</span>
                                                </div>
                                            </td>
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-2 text-gray-600">
                                                    <Mail size={16} />
                                                    {user.email}
                                                </div>
                                            </td>
                                            <td className="py-3 px-4">
                                                {(user.roles || []).length > 0 ? (
                                                    <Badge color={getRoleBadgeColor((user.roles || [])[0].name)}>
                                                        {(user.roles || [])[0].name}
                                                    </Badge>
                                                ) : (
                                                    <span className="text-gray-400 text-sm">Sin rol</span>
                                                )}
                                            </td>
                                            <td className="py-3 px-4">
                                                <div className="flex items-center gap-2 text-gray-500 text-sm">
                                                    <Calendar size={14} />
                                                    {new Date(user.created_at).toLocaleDateString('es-PE')}
                                                </div>
                                            </td>
                                            <td className="py-3 px-4">
                                                <div className="flex items-center justify-center gap-2">
                                                    <button
                                                        onClick={() => handleOpenRoleModal(user)}
                                                        className="p-2 text-purple-600 hover:bg-purple-50 rounded-lg transition-colors"
                                                        title="Asignar Rol"
                                                    >
                                                        <Shield size={18} />
                                                    </button>
                                                    <button
                                                        onClick={() => handleOpenEdit(user)}
                                                        className="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                        title="Editar"
                                                    >
                                                        <Edit2 size={18} />
                                                    </button>
                                                    <button
                                                        onClick={() => handleDelete(user)}
                                                        className="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                                        title="Eliminar"
                                                    >
                                                        <Trash2 size={18} />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>

                            {usuarios.length === 0 && (
                                <div className="text-center py-12 text-gray-500">
                                    <Users className="mx-auto mb-4 text-gray-300" size={48} />
                                    <p>No se encontraron usuarios</p>
                                </div>
                            )}

                            {/* Paginación */}
                            {usuariosData?.meta && usuariosData.meta.last_page > 1 && (
                                <div className="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                                    <span className="text-sm text-gray-500">
                                        Página {usuariosData.meta.current_page} de {usuariosData.meta.last_page}
                                    </span>
                                    <div className="flex gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={page === 1}
                                            onClick={() => setPage(page - 1)}
                                        >
                                            Anterior
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={page === usuariosData.meta.last_page}
                                            onClick={() => setPage(page + 1)}
                                        >
                                            Siguiente
                                        </Button>
                                    </div>
                                </div>
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Modal Crear/Editar Usuario */}
            <Modal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                title={editingUser ? 'Editar Usuario' : 'Nuevo Usuario'}
            >
                <form onSubmit={handleSubmit} className="space-y-4">
                    <Input
                        label="Nombre completo"
                        value={formData.name}
                        onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                        required
                        placeholder="Ingrese el nombre completo"
                    />
                    <Input
                        label="Correo electrónico"
                        type="email"
                        value={formData.email}
                        onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                        required
                        placeholder="ejemplo@sipaa.edu.pe"
                    />
                    <Input
                        label={editingUser ? 'Nueva contraseña (dejar en blanco para mantener)' : 'Contraseña'}
                        type="password"
                        value={formData.password}
                        onChange={(e) => setFormData({ ...formData, password: e.target.value })}
                        required={!editingUser}
                        placeholder="Mínimo 8 caracteres"
                    />
                    {(formData.password || !editingUser) && (
                        <Input
                            label="Confirmar contraseña"
                            type="password"
                            value={formData.password_confirmation}
                            onChange={(e) => setFormData({ ...formData, password_confirmation: e.target.value })}
                            required={!editingUser || !!formData.password}
                            placeholder="Repita la contraseña"
                        />
                    )}
                    {!editingUser && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Rol (opcional)</label>
                            <select
                                value={formData.role}
                                onChange={(e) => setFormData({ ...formData, role: e.target.value })}
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                            >
                                <option value="">Sin rol asignado</option>
                                {roles.map((role) => (
                                    <option key={role.id} value={role.name}>{role.name}</option>
                                ))}
                            </select>
                        </div>
                    )}
                    <div className="flex justify-end gap-3 pt-4">
                        <Button type="button" variant="outline" onClick={() => setIsModalOpen(false)}>
                            <X size={18} className="mr-2" />
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={createUsuario.isPending || updateUsuario.isPending}>
                            <Save size={18} className="mr-2" />
                            {editingUser ? 'Actualizar' : 'Crear'} Usuario
                        </Button>
                    </div>
                </form>
            </Modal>

            {/* Modal Asignar Rol */}
            <Modal
                isOpen={isRoleModalOpen}
                onClose={() => setIsRoleModalOpen(false)}
                title={`Asignar Rol a ${selectedUserForRole?.name}`}
            >
                <div className="space-y-3">
                    <p className="text-gray-600 mb-4">
                        Seleccione el rol que desea asignar. Esto reemplazará cualquier rol existente.
                    </p>
                    {roles.map((role) => (
                        <button
                            key={role.id}
                            onClick={() => handleAssignRole(role.name)}
                            className={`w-full flex items-center justify-between p-4 border rounded-lg transition-colors ${(selectedUserForRole?.roles || [])[0]?.name === role.name
                                ? 'border-blue-500 bg-blue-50'
                                : 'border-gray-200 hover:border-blue-300 hover:bg-gray-50'
                                }`}
                        >
                            <div className="flex items-center gap-3">
                                <Shield className={`${(selectedUserForRole?.roles || [])[0]?.name === role.name ? 'text-blue-600' : 'text-gray-400'
                                    }`} size={20} />
                                <div className="text-left">
                                    <p className="font-medium">{role.name}</p>
                                    <p className="text-sm text-gray-500">{role.users_count} usuarios</p>
                                </div>
                            </div>
                            {(selectedUserForRole?.roles || [])[0]?.name === role.name && (
                                <Badge color="blue">Actual</Badge>
                            )}
                        </button>
                    ))}
                </div>
            </Modal>

            <ConfirmDialog />
        </div>
    );
}
