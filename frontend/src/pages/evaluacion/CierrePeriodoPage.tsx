import { useState } from 'react';
import { Lock, CheckCircle, AlertTriangle, FileText, BarChart3 } from 'lucide-react';
import { Button, Card, CardContent, CardHeader, CardTitle, Badge } from '../../components/ui';
import { useProgramas, usePeriodos } from '../../hooks';

// Datos mock de cierre
const mockCierres = [
    { id: 1, unidad: 'Matemática Básica', ciclo: 1, seccion: 'A', docente: 'Prof. García', notas_ingresadas: 45, total_estudiantes: 45, asistencias: 100, estado: 'Listo' },
    { id: 2, unidad: 'Comunicación', ciclo: 1, seccion: 'A', docente: 'Prof. López', notas_ingresadas: 43, total_estudiantes: 45, asistencias: 95, estado: 'Pendiente' },
    { id: 3, unidad: 'Física', ciclo: 1, seccion: 'A', docente: 'Prof. Martínez', notas_ingresadas: 45, total_estudiantes: 45, asistencias: 100, estado: 'Listo' },
    { id: 4, unidad: 'Química', ciclo: 1, seccion: 'A', docente: 'Prof. Rodríguez', notas_ingresadas: 40, total_estudiantes: 45, asistencias: 88, estado: 'Incompleto' },
    { id: 5, unidad: 'Inglés', ciclo: 1, seccion: 'A', docente: 'Prof. Smith', notas_ingresadas: 45, total_estudiantes: 45, asistencias: 100, estado: 'Cerrado' },
];

export function CierrePeriodoPage() {
    const [programaId, setProgramaId] = useState<number | undefined>();
    const [periodoId, setPeriodoId] = useState<number | undefined>();
    const [ciclo, setCiclo] = useState<number | undefined>();

    const { data: programasData } = useProgramas({ per_page: 100, activo: true });
    const { data: periodosData } = usePeriodos({ per_page: 100 });

    const getEstadoBadge = (estado: string) => {
        const variants: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'default'> = {
            'Listo': 'success',
            'Pendiente': 'warning',
            'Incompleto': 'danger',
            'Cerrado': 'info',
        };
        return variants[estado] || 'default';
    };

    const getEstadoIcon = (estado: string) => {
        switch (estado) {
            case 'Listo':
                return <CheckCircle className="text-green-500" size={16} />;
            case 'Cerrado':
                return <Lock className="text-blue-500" size={16} />;
            case 'Incompleto':
            case 'Pendiente':
                return <AlertTriangle className="text-yellow-500" size={16} />;
            default:
                return null;
        }
    };

    const totalListo = mockCierres.filter(c => c.estado === 'Listo').length;
    const totalCerrado = mockCierres.filter(c => c.estado === 'Cerrado').length;
    const totalPendiente = mockCierres.filter(c => c.estado === 'Pendiente' || c.estado === 'Incompleto').length;

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <Lock className="text-blue-600" size={28} />
                        Cierre de Periodo
                    </h1>
                    <p className="text-gray-500 mt-1">Validación y cierre del periodo académico</p>
                </div>
                <div className="flex gap-2">
                    <Button variant="outline">
                        <FileText size={20} className="mr-2" />
                        Generar Actas
                    </Button>
                    <Button disabled={totalPendiente > 0}>
                        <Lock size={20} className="mr-2" />
                        Cerrar Periodo
                    </Button>
                </div>
            </div>

            {/* Filtros */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <select
                        value={periodoId || ''}
                        onChange={(e) => setPeriodoId(e.target.value ? Number(e.target.value) : undefined)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Seleccione periodo</option>
                        {periodosData?.data?.map((p) => (
                            <option key={p.id} value={p.id}>{p.nombre}</option>
                        ))}
                    </select>

                    <select
                        value={programaId || ''}
                        onChange={(e) => setProgramaId(e.target.value ? Number(e.target.value) : undefined)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Seleccione programa</option>
                        {programasData?.data?.map((p) => (
                            <option key={p.id} value={p.id}>{p.nombre}</option>
                        ))}
                    </select>

                    <select
                        value={ciclo || ''}
                        onChange={(e) => setCiclo(e.target.value ? Number(e.target.value) : undefined)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todos los ciclos</option>
                        {[1, 2, 3, 4, 5, 6].map((c) => (
                            <option key={c} value={c}>Ciclo {c}</option>
                        ))}
                    </select>

                    <select
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Todas las secciones</option>
                        <option value="A">Sección A</option>
                        <option value="B">Sección B</option>
                        <option value="C">Sección C</option>
                    </select>
                </div>
            </div>

            {/* Estado General */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <Card>
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-gray-500">Total Unidades</p>
                                <p className="text-2xl font-bold text-gray-900">{mockCierres.length}</p>
                            </div>
                            <div className="p-3 bg-gray-100 rounded-xl">
                                <BarChart3 className="text-gray-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card className="bg-green-50 border-green-200">
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-green-600">Listos para Cierre</p>
                                <p className="text-2xl font-bold text-green-700">{totalListo}</p>
                            </div>
                            <div className="p-3 bg-green-100 rounded-xl">
                                <CheckCircle className="text-green-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card className="bg-blue-50 border-blue-200">
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-blue-600">Cerrados</p>
                                <p className="text-2xl font-bold text-blue-700">{totalCerrado}</p>
                            </div>
                            <div className="p-3 bg-blue-100 rounded-xl">
                                <Lock className="text-blue-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card className="bg-yellow-50 border-yellow-200">
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-yellow-600">Pendientes</p>
                                <p className="text-2xl font-bold text-yellow-700">{totalPendiente}</p>
                            </div>
                            <div className="p-3 bg-yellow-100 rounded-xl">
                                <AlertTriangle className="text-yellow-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            {totalPendiente > 0 && (
                <div className="bg-yellow-50 border border-yellow-200 p-4 rounded-xl flex items-center gap-3">
                    <AlertTriangle className="text-yellow-600" size={24} />
                    <div>
                        <p className="font-medium text-yellow-800">
                            Hay {totalPendiente} unidades pendientes de completar
                        </p>
                        <p className="text-sm text-yellow-700">
                            Complete las notas y asistencias pendientes antes de cerrar el periodo.
                        </p>
                    </div>
                </div>
            )}

            {/* Lista de Unidades */}
            <Card>
                <CardHeader>
                    <CardTitle>Estado por Unidad Didáctica</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="space-y-3">
                        {mockCierres.map((cierre) => (
                            <div
                                key={cierre.id}
                                className={`p-4 rounded-lg border ${cierre.estado === 'Cerrado' ? 'bg-blue-50 border-blue-200' :
                                    cierre.estado === 'Listo' ? 'bg-green-50 border-green-200' :
                                        'bg-white border-gray-200'
                                    }`}
                            >
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-4">
                                        {getEstadoIcon(cierre.estado)}
                                        <div>
                                            <p className="font-medium text-gray-900">{cierre.unidad}</p>
                                            <p className="text-sm text-gray-500">
                                                Ciclo {cierre.ciclo} - Sección {cierre.seccion} | {cierre.docente}
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-6">
                                        <div className="text-center">
                                            <p className="text-sm text-gray-500">Notas</p>
                                            <p className={`font-bold ${cierre.notas_ingresadas === cierre.total_estudiantes ? 'text-green-600' : 'text-yellow-600'}`}>
                                                {cierre.notas_ingresadas}/{cierre.total_estudiantes}
                                            </p>
                                        </div>
                                        <div className="text-center">
                                            <p className="text-sm text-gray-500">Asistencia</p>
                                            <p className={`font-bold ${cierre.asistencias === 100 ? 'text-green-600' : 'text-yellow-600'}`}>
                                                {cierre.asistencias}%
                                            </p>
                                        </div>
                                        <Badge variant={getEstadoBadge(cierre.estado)}>
                                            {cierre.estado}
                                        </Badge>
                                        {cierre.estado === 'Listo' && (
                                            <Button size="sm">
                                                <Lock size={14} className="mr-1" />
                                                Cerrar
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
