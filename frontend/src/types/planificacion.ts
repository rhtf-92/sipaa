// Tipos para el módulo de Planificación

export interface Docente {
    id: number;
    codigo: string;
    tipo_documento: string;
    numero_documento: string;
    nombres: string;
    apellido_paterno: string;
    apellido_materno: string;
    nombre_completo: string;
    genero: 'M' | 'F';
    fecha_nacimiento: string;
    email: string;
    telefono: string;
    direccion: string;
    especialidad: string;
    grado_academico: string;
    titulo_profesional: string;
    fecha_ingreso: string;
    tipo_contrato: string;
    estado: string;
    activo: boolean;
    created_at: string;
    updated_at: string;
}

export interface UnidadDidactica {
    id: number;
    programa_estudio_id: number;
    codigo: string;
    nombre: string;
    descripcion: string;
    ciclo: number;
    creditos: number;
    horas_teoria: number;
    horas_practica: number;
    horas_totales: number;
    tipo: string;
    prerequisitos: string;
    activo: boolean;
    programa_estudio?: {
        id: number;
        nombre: string;
    };
    created_at: string;
    updated_at: string;
}

export interface AsignacionDocente {
    id: number;
    docente_id: number;
    unidad_didactica_id: number;
    periodo_lectivo_id: number;
    seccion: string;
    turno_id: number;
    ambiente_id: number;
    activo: boolean;
    docente?: Docente;
    unidad_didactica?: UnidadDidactica;
    created_at: string;
    updated_at: string;
}

export interface Horario {
    id: number;
    asignacion_docente_id: number;
    dia_semana: number;
    hora_inicio: string;
    hora_fin: string;
    activo: boolean;
    asignacion_docente?: AsignacionDocente;
    created_at: string;
    updated_at: string;
}
