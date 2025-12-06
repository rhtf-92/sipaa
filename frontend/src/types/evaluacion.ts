// Tipos para el módulo de Evaluación

export interface RegistroNota {
    id: number;
    matricula_id: number;
    unidad_didactica_id: number;
    periodo_lectivo_id: number;
    nota_1: number | null;
    nota_2: number | null;
    nota_3: number | null;
    nota_4: number | null;
    promedio_parcial: number | null;
    examen_final: number | null;
    promedio_final: number | null;
    estado: 'Pendiente' | 'Procesado' | 'Publicado';
    observaciones: string;
    estudiante?: {
        id: number;
        codigo: string;
        nombre_completo: string;
    };
    unidad_didactica?: {
        id: number;
        codigo: string;
        nombre: string;
    };
    created_at: string;
    updated_at: string;
}

export interface RegistroAsistencia {
    id: number;
    matricula_id: number;
    unidad_didactica_id: number;
    fecha: string;
    estado: 'Presente' | 'Ausente' | 'Tardanza' | 'Justificado';
    observaciones: string;
    estudiante?: {
        id: number;
        codigo: string;
        nombre_completo: string;
    };
    unidad_didactica?: {
        id: number;
        nombre: string;
    };
    created_at: string;
    updated_at: string;
}

export interface ResumenAsistencia {
    estudiante_id: number;
    codigo: string;
    nombre_completo: string;
    total_clases: number;
    presentes: number;
    ausentes: number;
    tardanzas: number;
    justificados: number;
    porcentaje_asistencia: number;
}

export interface CierrePeriodo {
    id: number;
    periodo_lectivo_id: number;
    unidad_didactica_id: number;
    seccion: string;
    fecha_cierre: string;
    estado: 'Pendiente' | 'En Proceso' | 'Cerrado';
    observaciones: string;
    created_at: string;
    updated_at: string;
}
