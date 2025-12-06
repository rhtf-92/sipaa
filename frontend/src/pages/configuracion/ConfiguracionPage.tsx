import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Settings, Users, Shield, Bell, Database, Palette } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle, Button } from '../../components/ui';

const menuItems = [
    { id: 'general', icon: Settings, label: 'General', description: 'Configuración general del sistema' },
    { id: 'usuarios', icon: Users, label: 'Usuarios', description: 'Gestión de usuarios del sistema' },
    { id: 'roles', icon: Shield, label: 'Roles y Permisos', description: 'Configuración de roles y permisos' },
    { id: 'notificaciones', icon: Bell, label: 'Notificaciones', description: 'Preferencias de notificaciones' },
    { id: 'backup', icon: Database, label: 'Respaldo', description: 'Respaldo y restauración de datos' },
    { id: 'apariencia', icon: Palette, label: 'Apariencia', description: 'Personalización visual' },
];

export function ConfiguracionPage() {
    const navigate = useNavigate();
    const [activeSection, setActiveSection] = useState('general');

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <Settings className="text-blue-600" size={28} />
                    Configuración
                </h1>
                <p className="text-gray-500 mt-1">Administración del sistema SIPAA</p>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {/* Menu lateral */}
                <div className="lg:col-span-1">
                    <Card>
                        <CardContent className="p-2">
                            <nav className="space-y-1">
                                {menuItems.map((item) => (
                                    <button
                                        key={item.id}
                                        onClick={() => setActiveSection(item.id)}
                                        className={`w-full flex items-center gap-3 px-3 py-2 rounded-lg transition-colors ${activeSection === item.id
                                            ? 'bg-blue-50 text-blue-700'
                                            : 'text-gray-600 hover:bg-gray-50'
                                            }`}
                                    >
                                        <item.icon size={20} />
                                        <span className="font-medium">{item.label}</span>
                                    </button>
                                ))}
                            </nav>
                        </CardContent>
                    </Card>
                </div>

                {/* Contenido */}
                <div className="lg:col-span-3">
                    {activeSection === 'general' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Configuración General</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div className="grid grid-cols-2 gap-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Nombre de la Institución</label>
                                        <input
                                            type="text"
                                            defaultValue="Instituto de Educación Superior Tecnológico Público"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Código Modular</label>
                                        <input
                                            type="text"
                                            defaultValue="0123456"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                    </div>
                                </div>
                                <div className="grid grid-cols-2 gap-4">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Email de Contacto</label>
                                        <input
                                            type="email"
                                            defaultValue="contacto@instituto.edu.pe"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
                                        <input
                                            type="text"
                                            defaultValue="(01) 123-4567"
                                            className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        />
                                    </div>
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Dirección</label>
                                    <textarea
                                        rows={2}
                                        defaultValue="Av. Principal 123, Lima, Perú"
                                        className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    />
                                </div>
                                <div className="flex justify-end">
                                    <Button>Guardar Cambios</Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'usuarios' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Gestión de Usuarios</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="text-center py-12">
                                    <Users className="mx-auto text-gray-400" size={48} />
                                    <p className="mt-4 text-gray-500">Módulo de gestión de usuarios</p>
                                    <p className="text-sm text-gray-400">Crear, editar y administrar usuarios del sistema</p>
                                    <Button className="mt-4" onClick={() => navigate('/configuracion/usuarios')}>
                                        <Users size={20} className="mr-2" />
                                        Gestionar Usuarios
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'roles' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Roles y Permisos</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="text-center py-12">
                                    <Shield className="mx-auto text-purple-400" size={48} />
                                    <p className="mt-4 text-gray-500">Módulo de gestión de roles y permisos</p>
                                    <p className="text-sm text-gray-400">Crear, editar roles y asignar permisos</p>
                                    <Button className="mt-4" onClick={() => navigate('/configuracion/roles')}>
                                        <Shield size={20} className="mr-2" />
                                        Gestionar Roles
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'notificaciones' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Preferencias de Notificaciones</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {[
                                    { label: 'Notificaciones por email', description: 'Recibir alertas por correo electrónico' },
                                    { label: 'Notificaciones del sistema', description: 'Alertas dentro del sistema' },
                                    { label: 'Recordatorios de vencimiento', description: 'Avisos de fechas límite' },
                                    { label: 'Actualizaciones de matrícula', description: 'Cambios en estado de matrículas' },
                                ].map((item) => (
                                    <div key={item.label} className="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                        <div>
                                            <p className="font-medium">{item.label}</p>
                                            <p className="text-sm text-gray-500">{item.description}</p>
                                        </div>
                                        <label className="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" defaultChecked className="sr-only peer" />
                                            <div className="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                        </label>
                                    </div>
                                ))}
                                <div className="flex justify-end pt-4">
                                    <Button>Guardar Preferencias</Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'backup' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Respaldo de Datos</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="space-y-6">
                                    <div className="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                        <div className="flex items-center gap-3">
                                            <Database className="text-blue-600" size={24} />
                                            <div>
                                                <p className="font-medium text-blue-800">Último respaldo</p>
                                                <p className="text-sm text-blue-600">2024-12-05 22:00:00</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="grid grid-cols-2 gap-4">
                                        <Button variant="outline">
                                            <Database size={20} className="mr-2" />
                                            Crear Respaldo Manual
                                        </Button>
                                        <Button variant="outline">
                                            Restaurar Respaldo
                                        </Button>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Respaldo Automático</label>
                                        <select className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <option>Diario</option>
                                            <option>Semanal</option>
                                            <option>Mensual</option>
                                            <option>Desactivado</option>
                                        </select>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'apariencia' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Personalización Visual</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-6">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-2">Color Primario</label>
                                    <div className="flex gap-2">
                                        {['#3B82F6', '#10B981', '#8B5CF6', '#F59E0B', '#EF4444', '#EC4899'].map((color) => (
                                            <button
                                                key={color}
                                                className="w-10 h-10 rounded-full border-2 border-white shadow-md"
                                                style={{ backgroundColor: color }}
                                            />
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-2">Tema</label>
                                    <div className="grid grid-cols-2 gap-4">
                                        <button className="p-4 border-2 border-blue-500 rounded-lg bg-white">
                                            <p className="font-medium">Claro</p>
                                        </button>
                                        <button className="p-4 border-2 border-gray-300 rounded-lg bg-gray-800 text-white">
                                            <p className="font-medium">Oscuro</p>
                                        </button>
                                    </div>
                                </div>
                                <div className="flex justify-end">
                                    <Button>Aplicar Cambios</Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </div>
    );
}
