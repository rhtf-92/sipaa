import {
    BarChart3,
    Users,
    GraduationCap,
    FileCheck,
    TrendingUp,
    UserCheck,
    AlertCircle,
} from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '../../components/ui';

// Datos de ejemplo para cuando la API no esté disponible
const mockData = {
    matricula: {
        total: 1234,
        activas: 987,
        pendientes: 156,
        finalizadas: 91,
    },
    admision: {
        total: 456,
        admitidos: 320,
        rechazados: 89,
        pendientes: 47,
    },
    evaluacion: {
        promedio: 14.5,
        aprobados: 876,
        desaprobados: 111,
        asistencia: 92,
    },
    programas: [
        { nombre: 'Enfermería Técnica', estudiantes: 320, porcentaje: 26 },
        { nombre: 'Computación e Informática', estudiantes: 280, porcentaje: 23 },
        { nombre: 'Contabilidad', estudiantes: 240, porcentaje: 19 },
        { nombre: 'Administración de Empresas', estudiantes: 200, porcentaje: 16 },
        { nombre: 'Farmacia Técnica', estudiantes: 194, porcentaje: 16 },
    ],
};

export function ReportesPage() {
    return (
        <div className="space-y-6">
            {/* Header */}
            <div>
                <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <BarChart3 className="text-blue-600" size={28} />
                    Panel de Reportes
                </h1>
                <p className="text-gray-500 mt-1">Estadísticas y métricas del sistema</p>
            </div>

            {/* Resumen General */}
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <Card>
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-gray-500">Total Matrículas</p>
                                <p className="text-3xl font-bold text-gray-900">{mockData.matricula.total.toLocaleString()}</p>
                                <p className="text-sm text-green-600 flex items-center mt-1">
                                    <TrendingUp size={14} className="mr-1" />
                                    +12% vs mes anterior
                                </p>
                            </div>
                            <div className="p-3 bg-blue-100 rounded-xl">
                                <GraduationCap className="text-blue-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-gray-500">Postulantes</p>
                                <p className="text-3xl font-bold text-gray-900">{mockData.admision.total}</p>
                                <p className="text-sm text-green-600 flex items-center mt-1">
                                    <TrendingUp size={14} className="mr-1" />
                                    +8% admitidos
                                </p>
                            </div>
                            <div className="p-3 bg-purple-100 rounded-xl">
                                <Users className="text-purple-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-gray-500">Promedio General</p>
                                <p className="text-3xl font-bold text-gray-900">{mockData.evaluacion.promedio}</p>
                                <p className="text-sm text-green-600 flex items-center mt-1">
                                    <TrendingUp size={14} className="mr-1" />
                                    +0.5 puntos
                                </p>
                            </div>
                            <div className="p-3 bg-green-100 rounded-xl">
                                <FileCheck className="text-green-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="pt-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm text-gray-500">Tasa Aprobación</p>
                                <p className="text-3xl font-bold text-gray-900">
                                    {Math.round((mockData.evaluacion.aprobados / (mockData.evaluacion.aprobados + mockData.evaluacion.desaprobados)) * 100)}%
                                </p>
                                <p className="text-sm text-green-600 flex items-center mt-1">
                                    <TrendingUp size={14} className="mr-1" />
                                    +3% vs periodo anterior
                                </p>
                            </div>
                            <div className="p-3 bg-orange-100 rounded-xl">
                                <UserCheck className="text-orange-600" size={24} />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Estudiantes por Programa */}
            <Card>
                <CardHeader>
                    <CardTitle>Distribución por Programa de Estudios</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="space-y-4">
                        {mockData.programas.map((programa, index) => (
                            <div key={index} className="flex items-center gap-4">
                                <div className="w-48 text-sm text-gray-600 truncate">{programa.nombre}</div>
                                <div className="flex-1 bg-gray-200 rounded-full h-4">
                                    <div
                                        className="bg-gradient-to-r from-blue-500 to-blue-600 h-4 rounded-full flex items-center justify-end pr-2"
                                        style={{ width: `${programa.porcentaje * 3}%` }}
                                    >
                                        <span className="text-xs text-white font-medium">{programa.estudiantes}</span>
                                    </div>
                                </div>
                                <div className="w-12 text-right text-sm font-medium text-gray-600">{programa.porcentaje}%</div>
                            </div>
                        ))}
                    </div>
                </CardContent>
            </Card>

            {/* Alertas */}
            <Card className="border-yellow-200 bg-yellow-50">
                <CardContent className="pt-6">
                    <div className="flex items-start gap-4">
                        <AlertCircle className="text-yellow-600" size={24} />
                        <div>
                            <h3 className="font-semibold text-yellow-800">Atención Requerida</h3>
                            <ul className="mt-2 space-y-1 text-sm text-yellow-700">
                                <li>• {mockData.matricula.pendientes} matrículas pendientes de aprobación</li>
                                <li>• {mockData.admision.pendientes} postulantes pendientes de evaluación</li>
                                <li>• {mockData.evaluacion.desaprobados} estudiantes con riesgo académico</li>
                            </ul>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
