import { useState } from 'react';
import { Calendar, Clock, ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { Button, Card, CardContent, CardHeader, CardTitle } from '../../components/ui';
import { useProgramas, usePeriodos } from '../../hooks';

// Días de la semana
const diasSemana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

// Horas del día
const horasDelDia = [
    '07:00', '08:00', '09:00', '10:00', '11:00', '12:00',
    '13:00', '14:00', '15:00', '16:00', '17:00', '18:00',
    '19:00', '20:00', '21:00'
];

// Datos mock de horarios
const mockHorarios = [
    { id: 1, dia: 0, hora_inicio: '08:00', hora_fin: '10:00', unidad: 'Matemática Básica', docente: 'Prof. García', ambiente: 'Aula 101', color: 'bg-blue-100 border-blue-300', seccion: 'A' },
    { id: 2, dia: 0, hora_inicio: '10:00', hora_fin: '12:00', unidad: 'Comunicación', docente: 'Prof. López', ambiente: 'Aula 102', color: 'bg-green-100 border-green-300', seccion: 'A' },
    { id: 3, dia: 1, hora_inicio: '08:00', hora_fin: '10:00', unidad: 'Física', docente: 'Prof. Martínez', ambiente: 'Lab. Física', color: 'bg-purple-100 border-purple-300', seccion: 'A' },
    { id: 4, dia: 1, hora_inicio: '14:00', hora_fin: '16:00', unidad: 'Química', docente: 'Prof. Rodríguez', ambiente: 'Lab. Química', color: 'bg-orange-100 border-orange-300', seccion: 'A' },
    { id: 5, dia: 2, hora_inicio: '08:00', hora_fin: '10:00', unidad: 'Inglés', docente: 'Prof. Smith', ambiente: 'Aula 103', color: 'bg-pink-100 border-pink-300', seccion: 'A' },
    { id: 6, dia: 3, hora_inicio: '10:00', hora_fin: '12:00', unidad: 'Computación', docente: 'Prof. Torres', ambiente: 'Lab. Computo', color: 'bg-cyan-100 border-cyan-300', seccion: 'A' },
    { id: 7, dia: 4, hora_inicio: '08:00', hora_fin: '10:00', unidad: 'Matemática Básica', docente: 'Prof. García', ambiente: 'Aula 101', color: 'bg-blue-100 border-blue-300', seccion: 'A' },
];

export function HorariosPage() {
    const [programaId, setProgramaId] = useState<number | undefined>();
    const [periodoId, setPeriodoId] = useState<number | undefined>();
    const [seccion, setSeccion] = useState('A');
    const [semanaActual, setSemanaActual] = useState(0);

    const { data: programasData } = useProgramas({ per_page: 100, activo: true });
    const { data: periodosData } = usePeriodos({ per_page: 100 });

    // Obtener horarios para una celda específica
    const getHorariosCelda = (diaIndex: number, hora: string) => {
        return mockHorarios.filter(h =>
            h.dia === diaIndex &&
            h.hora_inicio === hora &&
            h.seccion === seccion
        );
    };

    return (
        <div className="space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <Calendar className="text-blue-600" size={28} />
                        Gestión de Horarios
                    </h1>
                    <p className="text-gray-500 mt-1">Planificación de horarios académicos</p>
                </div>
                <Button>
                    <Plus size={20} className="mr-2" />
                    Agregar Clase
                </Button>
            </div>

            {/* Filtros */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Seleccione ciclo</option>
                        {[1, 2, 3, 4, 5, 6].map((c) => (
                            <option key={c} value={c}>Ciclo {c}</option>
                        ))}
                    </select>

                    <select
                        value={seccion}
                        onChange={(e) => setSeccion(e.target.value)}
                        className="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="A">Sección A</option>
                        <option value="B">Sección B</option>
                        <option value="C">Sección C</option>
                    </select>

                    <div className="flex items-center gap-2">
                        <button
                            onClick={() => setSemanaActual(s => s - 1)}
                            className="p-2 hover:bg-gray-100 rounded-lg"
                        >
                            <ChevronLeft size={20} />
                        </button>
                        <span className="text-sm font-medium">Semana {semanaActual + 1}</span>
                        <button
                            onClick={() => setSemanaActual(s => s + 1)}
                            className="p-2 hover:bg-gray-100 rounded-lg"
                        >
                            <ChevronRight size={20} />
                        </button>
                    </div>
                </div>
            </div>

            {/* Calendario de Horarios */}
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Clock size={20} />
                        Horario Semanal - Sección {seccion}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse">
                            <thead>
                                <tr>
                                    <th className="border border-gray-200 bg-gray-50 p-2 w-20 text-sm font-medium">
                                        Hora
                                    </th>
                                    {diasSemana.map((dia) => (
                                        <th key={dia} className="border border-gray-200 bg-gray-50 p-2 text-sm font-medium">
                                            {dia}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {horasDelDia.map((hora) => (
                                    <tr key={hora}>
                                        <td className="border border-gray-200 bg-gray-50 p-2 text-sm font-medium text-center">
                                            {hora}
                                        </td>
                                        {diasSemana.map((_, diaIndex) => {
                                            const horarios = getHorariosCelda(diaIndex, hora);
                                            return (
                                                <td key={diaIndex} className="border border-gray-200 p-1 h-16 align-top">
                                                    {horarios.map((h) => (
                                                        <div
                                                            key={h.id}
                                                            className={`${h.color} border rounded p-1 text-xs cursor-pointer hover:opacity-80 transition-opacity`}
                                                        >
                                                            <p className="font-medium truncate">{h.unidad}</p>
                                                            <p className="text-gray-600 truncate">{h.docente}</p>
                                                            <p className="text-gray-500 truncate">{h.ambiente}</p>
                                                        </div>
                                                    ))}
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            {/* Leyenda */}
            <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <h3 className="font-medium text-gray-700 mb-3">Leyenda de Colores</h3>
                <div className="flex flex-wrap gap-4">
                    {[
                        { color: 'bg-blue-100 border-blue-300', label: 'Matemáticas' },
                        { color: 'bg-green-100 border-green-300', label: 'Comunicación' },
                        { color: 'bg-purple-100 border-purple-300', label: 'Ciencias' },
                        { color: 'bg-orange-100 border-orange-300', label: 'Laboratorio' },
                        { color: 'bg-pink-100 border-pink-300', label: 'Idiomas' },
                        { color: 'bg-cyan-100 border-cyan-300', label: 'Tecnología' },
                    ].map((item) => (
                        <div key={item.label} className="flex items-center gap-2">
                            <div className={`w-4 h-4 rounded border ${item.color}`}></div>
                            <span className="text-sm text-gray-600">{item.label}</span>
                        </div>
                    ))}
                </div>
            </div>

            {/* Resumen */}
            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                    <p className="text-sm text-gray-500">Clases Programadas</p>
                    <p className="text-2xl font-bold text-gray-900">{mockHorarios.filter(h => h.seccion === seccion).length}</p>
                </div>
                <div className="bg-blue-50 p-4 rounded-xl border border-blue-200">
                    <p className="text-sm text-blue-600">Horas Semanales</p>
                    <p className="text-2xl font-bold text-blue-700">
                        {mockHorarios.filter(h => h.seccion === seccion).length * 2}h
                    </p>
                </div>
                <div className="bg-green-50 p-4 rounded-xl border border-green-200">
                    <p className="text-sm text-green-600">Docentes Asignados</p>
                    <p className="text-2xl font-bold text-green-700">
                        {new Set(mockHorarios.filter(h => h.seccion === seccion).map(h => h.docente)).size}
                    </p>
                </div>
                <div className="bg-purple-50 p-4 rounded-xl border border-purple-200">
                    <p className="text-sm text-purple-600">Ambientes Usados</p>
                    <p className="text-2xl font-bold text-purple-700">
                        {new Set(mockHorarios.filter(h => h.seccion === seccion).map(h => h.ambiente)).size}
                    </p>
                </div>
            </div>
        </div>
    );
}
