import type { Field, Row } from './ResourceForm';
import { scalarText } from '../../lib/utils';

export const activeField: Field = { name: 'activo', label: 'Activo', type: 'checkbox', defaultValue: true };

export function text(name: string, label: string, required = true): Field {
    return { name, label, required };
}

export function date(name: string, label: string, required = true): Field {
    return { name, label, type: 'date', required };
}

export function number(name: string, label: string, min = 1, max?: number, defaultValue?: number): Field {
    return { name, label, type: 'number', required: true, min, max, defaultValue };
}

export function pick(name: string, label: string, options: readonly string[], defaultValue?: string): Field {
    return { name, label, options, required: true, defaultValue };
}

export function source(name: string, label: string, path: string, optionLabel?: string, required = true): Field {
    return { name, label, source: path, optionLabel, required };
}

export function nested(row: Row, key: string, name = 'nombre'): string {
    const value = row[key];
    if (typeof value === 'object' && value !== null && name in value) return scalarText((value as Record<string, unknown>)[name]);
    return '—';
}

export const periods = source('periodo_clase_id', 'Periodo de clase', '/planificacion/periodos-clases');
export const programs = source('programa_estudio_id', 'Programa', '/institucion/programas');
export const years = source('periodo_lectivo_id', 'Periodo lectivo', '/institucion/periodos');
export const unit = source('unidad_didactica_id', 'Unidad didáctica', '/planificacion/unidades-didacticas');
export const shift = source('turno_id', 'Turno', '/institucion/turnos');
export const student = source('estudiante_id', 'Estudiante', '/matricula/estudiantes', 'nombre_completo');
export const enrollment = source('matricula_id', 'Matrícula', '/matricula/matriculas', 'codigo_matricula');
