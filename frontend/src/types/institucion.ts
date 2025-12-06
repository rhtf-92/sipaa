export interface Sede {
    id: number;
    codigo: string;
    nombre: string;
    direccion?: string;
    telefono?: string;
    email?: string;
    activo: boolean;
}

export interface ProgramaEstudio {
    id: number;
    codigo: string;
    nombre: string;
    descripcion?: string;
    duracion_semestres: number;
    grado_academico?: string;
    titulo_otorgado?: string;
    activo: boolean;
}

export interface PeriodoLectivo {
    id: number;
    codigo: string;
    nombre: string;
    fecha_inicio: string;
    fecha_fin: string;
    estado: string;
    activo: boolean;
}

export interface Turno {
    id: number;
    codigo: string;
    nombre: string;
    hora_inicio: string;
    hora_fin: string;
    activo: boolean;
}

export interface Ambiente {
    id: number;
    sede_id: number;
    codigo: string;
    nombre: string;
    tipo: string;
    capacidad: number;
    activo: boolean;
    sede?: Sede;
}
