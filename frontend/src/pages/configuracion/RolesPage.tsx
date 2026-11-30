import { useState } from 'react';
import { Shield, Plus, Edit2, Trash2, Users, Check, X, Save } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle, Button, Modal, Input, Badge } from '../../components/ui';
import { useToast } from '../../components/ui/toastContext';
import { useConfirm } from '../../hooks/useConfirm';
import {
    useRoles,
    useCreateRole,
    useUpdateRole,
    useDeleteRole,
    useSyncRolePermissions,
    usePermisosPorModulo
} from '../../hooks';
import type { Role, CreateRoleRequest, UpdateRoleRequest } from '../../types/usuarios';

export function RolesPage() {
    const toast = useToast();
    const { confirm, ConfirmDialog } = useConfirm();

    // Estados
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [isPermissionsModalOpen, setIsPermissionsModalOpen] = useState(false);
    const [editingRole, setEditingRole] = useState<Role | null>(null);
    const [selectedRoleForPermissions, setSelectedRoleForPermissions] = useState<Role | null>(null);
    const [selectedPermissions, setSelectedPermissions] = useState<string[]>([]);

    // Form state
    const [formData, setFormData] = useState({
        name: '',
        description: '',
    });

    // Queries
    const { data: rolesData, isLoading, error } = useRoles();
    const { data: permisosPorModulo } = usePermisosPorModulo();

    // Mutations
    const createRole = useCreateRole();
    const updateRole = useUpdateRole();
    const deleteRole = useDeleteRole();
    const syncPermissions = useSyncRolePermissions();

    const roles = rolesData?.data || [];
    const permissionModules = permisosPorModulo?.data || {};

    const handleOpenCreate = () => {
        setEditingRole(null);
        setFormData({ name: '', description: '' });
        setIsModalOpen(true);
    };

    const handleOpenEdit = (role: Role) => {
        setEditingRole(role);
        setFormData({
            name: role.name,
            description: role.description || '',
        });
        setIsModalOpen(true);
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        try {
            if (editingRole) {
                const updateData: UpdateRoleRequest & { id: number } = {
                    id: editingRole.id,
                    name: formData.name,
                    description: formData.description || undefined,
                };
                await updateRole.mutateAsync(updateData);
                toast.success('Rol actualizado correctamente');
            } else {
                const createData: CreateRoleRequest = {
                    name: formData.name,
                    description: formData.description || undefined,
                };
                await createRole.mutateAsync(createData);
                toast.success('Rol creado correctamente');
            }
            setIsModalOpen(false);
        } catch (err: unknown) {
            const errorMessage = err instanceof Error ? err.message : 'Error al guardar rol';
            toast.error(errorMessage);
        }
    };

    const handleDelete = async (role: Role) => {
        if (role.users_count > 0) {
            toast.error(`No se puede eliminar el rol "${role.name}" porque tiene ${role.users_count} usuarios asignados.`);
            return;
        }

        const confirmed = await confirm({
            title: 'Eliminar Rol',
            message: `¿Está seguro de eliminar el rol "${role.name}"? Esta acción no se puede deshacer.`,
            confirmText: 'Eliminar',
            cancelText: 'Cancelar',
            variant: 'danger',
        });

        if (confirmed) {
            try {
                await deleteRole.mutateAsync(role.id);
                toast.success('Rol eliminado correctamente');
            } catch (err: unknown) {
                const errorMessage = err instanceof Error ? err.message : 'Error al eliminar rol';
                toast.error(errorMessage);
            }
        }
    };

    const handleOpenPermissions = (role: Role) => {
        setSelectedRoleForPermissions(role);
        setSelectedPermissions((role.permissions || []).map(p => p.name));
        setIsPermissionsModalOpen(true);
    };

    const handleTogglePermission = (permissionName: string) => {
        setSelectedPermissions(prev =>
            prev.includes(permissionName)
                ? prev.filter(p => p !== permissionName)
                : [...prev, permissionName]
        );
    };

    const handleToggleModule = (moduleName: string) => {
        const modulePermissions = permissionModules[moduleName]?.map(p => p.name) || [];
        const allSelected = modulePermissions.every(p => selectedPermissions.includes(p));

        if (allSelected) {
            setSelectedPermissions(prev => prev.filter(p => !modulePermissions.includes(p)));
        } else {
            setSelectedPermissions(prev => [...new Set([...prev, ...modulePermissions])]);
        }
    };

    const handleSavePermissions = async () => {
        if (!selectedRoleForPermissions) return;

        try {
            await syncPermissions.mutateAsync({
                roleId: selectedRoleForPermissions.id,
                permissions: selectedPermissions
            });
            toast.success('Permisos actualizados correctamente');
            setIsPermissionsModalOpen(false);
        } catch (err: unknown) {
            const errorMessage = err instanceof Error ? err.message : 'Error al actualizar permisos';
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

    const isProtectedRole = (roleName: string) => {
        return roleName === 'Super Administrador';
    };

    if (error) {
        return (
            <div className="flex items-center justify-center h-64">
                <p className="text-red-500">Error al cargar roles</p>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {/* Header */}
            <div className="flex justify-between items-center">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <Shield className="text-purple-600" size={28} />
                        Roles y Permisos
                    </h1>
                    <p className="text-gray-500 mt-1">Administra los roles y sus permisos en el sistema</p>
                </div>
                <Button onClick={handleOpenCreate}>
                    <Plus size={20} className="mr-2" />
                    Nuevo Rol
                </Button>
            </div>

            {/* Lista de roles */}
            <div className="grid gap-4">
                {isLoading ? (
                    <Card>
                        <CardContent className="flex items-center justify-center h-64">
                            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-600"></div>
                        </CardContent>
                    </Card>
                ) : (
                    roles.map((role) => (
                        <Card key={role.id} className="hover:shadow-md transition-shadow">
                            <CardContent className="p-6">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-4">
                                        <div className={`w-12 h-12 rounded-lg flex items-center justify-center ${isProtectedRole(role.name)
                                            ? 'bg-red-100'
                                            : 'bg-purple-100'
                                            }`}>
                                            <Shield className={`${isProtectedRole(role.name)
                                                ? 'text-red-600'
                                                : 'text-purple-600'
                                                }`} size={24} />
                                        </div>
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <h3 className="font-semibold text-gray-900">{role.name}</h3>
                                                <Badge color={getRoleBadgeColor(role.name)}>
                                                    {(role.permissions || []).length} permisos
                                                </Badge>
                                            </div>
                                            <p className="text-sm text-gray-500 mt-1">
                                                {role.description || 'Sin descripción'}
                                            </p>
                                            <div className="flex items-center gap-2 mt-2 text-sm text-gray-500">
                                                <Users size={14} />
                                                <span>{role.users_count} usuarios asignados</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => handleOpenPermissions(role)}
                                            disabled={isProtectedRole(role.name)}
                                        >
                                            <Shield size={16} className="mr-1" />
                                            Permisos
                                        </Button>
                                        <button
                                            onClick={() => handleOpenEdit(role)}
                                            disabled={isProtectedRole(role.name)}
                                            className={`p-2 rounded-lg transition-colors ${isProtectedRole(role.name)
                                                ? 'text-gray-300 cursor-not-allowed'
                                                : 'text-blue-600 hover:bg-blue-50'
                                                }`}
                                            title={isProtectedRole(role.name) ? 'No se puede editar este rol' : 'Editar'}
                                        >
                                            <Edit2 size={18} />
                                        </button>
                                        <button
                                            onClick={() => handleDelete(role)}
                                            disabled={isProtectedRole(role.name)}
                                            className={`p-2 rounded-lg transition-colors ${isProtectedRole(role.name)
                                                ? 'text-gray-300 cursor-not-allowed'
                                                : 'text-red-600 hover:bg-red-50'
                                                }`}
                                            title={isProtectedRole(role.name) ? 'No se puede eliminar este rol' : 'Eliminar'}
                                        >
                                            <Trash2 size={18} />
                                        </button>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    ))
                )}

                {!isLoading && roles.length === 0 && (
                    <Card>
                        <CardContent className="text-center py-12">
                            <Shield className="mx-auto mb-4 text-gray-300" size={48} />
                            <p className="text-gray-500">No hay roles definidos</p>
                        </CardContent>
                    </Card>
                )}
            </div>

            {/* Modal Crear/Editar Rol */}
            <Modal
                isOpen={isModalOpen}
                onClose={() => setIsModalOpen(false)}
                title={editingRole ? 'Editar Rol' : 'Nuevo Rol'}
            >
                <form onSubmit={handleSubmit} className="space-y-4">
                    <Input
                        label="Nombre del rol"
                        value={formData.name}
                        onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                        required
                        placeholder="Ej: Coordinador Académico"
                    />
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Descripción (opcional)
                        </label>
                        <textarea
                            value={formData.description}
                            onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                            rows={3}
                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                            placeholder="Describe las responsabilidades de este rol..."
                        />
                    </div>
                    <div className="flex justify-end gap-3 pt-4">
                        <Button type="button" variant="outline" onClick={() => setIsModalOpen(false)}>
                            <X size={18} className="mr-2" />
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={createRole.isPending || updateRole.isPending}>
                            <Save size={18} className="mr-2" />
                            {editingRole ? 'Actualizar' : 'Crear'} Rol
                        </Button>
                    </div>
                </form>
            </Modal>

            {/* Modal Gestionar Permisos */}
            <Modal
                isOpen={isPermissionsModalOpen}
                onClose={() => setIsPermissionsModalOpen(false)}
                title={`Permisos: ${selectedRoleForPermissions?.name}`}
            >
                <div className="max-h-[60vh] overflow-y-auto space-y-4">
                    <p className="text-gray-600 text-sm mb-4">
                        Seleccione los permisos que desea asignar a este rol. Los cambios se guardarán al presionar "Guardar".
                    </p>

                    {Object.entries(permissionModules).map(([moduleName, permissions]) => {
                        // Verificar que permissions sea un array válido
                        const permissionsArray = Array.isArray(permissions) ? permissions : [];
                        const modulePermissionNames = permissionsArray.map(p => p.name);
                        const selectedModuleCount = modulePermissionNames.filter(p =>
                            selectedPermissions.includes(p)
                        ).length;
                        const allSelected = selectedModuleCount === permissionsArray.length && permissionsArray.length > 0;

                        return (
                            <Card key={moduleName}>
                                <CardHeader className="py-3">
                                    <div className="flex items-center justify-between">
                                        <CardTitle className="text-sm capitalize">{moduleName}</CardTitle>
                                        <div className="flex items-center gap-2">
                                            <span className="text-xs text-gray-500">
                                                {selectedModuleCount}/{permissionsArray.length}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() => handleToggleModule(moduleName)}
                                                className={`px-2 py-1 text-xs rounded ${allSelected
                                                    ? 'bg-purple-100 text-purple-700'
                                                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                                    }`}
                                            >
                                                {allSelected ? 'Quitar todos' : 'Seleccionar todos'}
                                            </button>
                                        </div>
                                    </div>
                                </CardHeader>
                                <CardContent className="py-2">
                                    <div className="grid grid-cols-2 gap-2">
                                        {permissionsArray.map((permission) => {
                                            const isSelected = selectedPermissions.includes(permission.name);
                                            return (
                                                <button
                                                    key={permission.id}
                                                    type="button"
                                                    onClick={() => handleTogglePermission(permission.name)}
                                                    className={`flex items-center gap-2 p-2 rounded-lg border text-left transition-colors ${isSelected
                                                        ? 'border-purple-500 bg-purple-50 text-purple-700'
                                                        : 'border-gray-200 hover:border-purple-300'
                                                        }`}
                                                >
                                                    <div className={`w-4 h-4 rounded border flex items-center justify-center ${isSelected
                                                        ? 'border-purple-500 bg-purple-500'
                                                        : 'border-gray-300'
                                                        }`}>
                                                        {isSelected && <Check size={12} className="text-white" />}
                                                    </div>
                                                    <span className="text-sm truncate">{permission.name}</span>
                                                </button>
                                            );
                                        })}
                                    </div>
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>

                <div className="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                    <span className="text-sm text-gray-500">
                        {selectedPermissions.length} permisos seleccionados
                    </span>
                    <div className="flex gap-3">
                        <Button type="button" variant="outline" onClick={() => setIsPermissionsModalOpen(false)}>
                            <X size={18} className="mr-2" />
                            Cancelar
                        </Button>
                        <Button
                            onClick={handleSavePermissions}
                            disabled={syncPermissions.isPending}
                        >
                            <Save size={18} className="mr-2" />
                            Guardar Permisos
                        </Button>
                    </div>
                </div>
            </Modal>

            <ConfirmDialog />
        </div>
    );
}
