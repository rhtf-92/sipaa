export interface Estudiante {
    id: number;
    user_id: number;
    programa_estudio_id: number;
    sede_id: number;
    turno_id: number;
    codigo: string;
    tipo_documento: string;
    numero_documento: string;
    apellido_paterno: string;
    apellido_materno: string;
    nombres: string;
    nombre_completo: string;
    sexo: string;
    fecha_nacimiento: string;
    email: string;
    celular?: string;
    ciclo_actual: number;
    fecha_ingreso: string;
    estado: string;
    activo: boolean;
}

export interface Matricula {
    id: number;
    estudiante_id: number;
    periodo_lectivo_id: number;
    turno_id: number;
    codigo_matricula: string;
    ciclo: number;
    seccion: string;
    tipo: string;
    condicion: string;
    estado: string;
    fecha_matricula: string;
    estudiante?: Estudiante;
}

export interface DetalleMatricula {
    id: number;
    matricula_id: number;
    unidad_didactica_id: number;
    estado: string;
    fecha_registro: string;
}

export interface Constancia {
    id: number;
    estudiante_id: number;
    matricula_id?: number;
    tipo: string;
    codigo: string;
    fecha_emision: string;
    fecha_vencimiento?: string;
    activo: boolean;
}
