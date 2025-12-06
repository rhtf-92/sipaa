// Tipos para el módulo de Admisión

export interface ProcesoAdmision {
    id: number;
    codigo: string;
    nombre: string;
    descripcion: string;
    fecha_inicio_inscripcion: string;
    fecha_fin_inscripcion: string;
    fecha_examen: string;
    fecha_publicacion_resultados: string;
    vacantes: number;
    costo_inscripcion: number;
    estado: 'Planificado' | 'Inscripciones' | 'En Evaluacion' | 'Finalizado' | 'Cancelado';
    activo: boolean;
    created_at: string;
    updated_at: string;
}

export interface Modalidad {
    id: number;
    codigo: string;
    nombre: string;
    descripcion: string;
    porcentaje_vacantes: number;
    requisitos: string;
    activo: boolean;
    created_at: string;
    updated_at: string;
}

export interface Postulante {
    id: number;
    proceso_admision_id: number;
    modalidad_id: number;
    programa_estudio_id: number;
    numero_expediente: string;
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
    colegio_procedencia: string;
    anio_egreso: number;
    puntaje_examen: number | null;
    orden_merito: number | null;
    estado: 'Inscrito' | 'Apto' | 'No Apto' | 'Admitido' | 'No Admitido' | 'Matriculado';
    observaciones: string;
    proceso_admision?: ProcesoAdmision;
    modalidad?: Modalidad;
    programa_estudio?: {
        id: number;
        nombre: string;
    };
    created_at: string;
    updated_at: string;
}
