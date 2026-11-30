import { useId, useState, type FormEvent } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Button } from '../ui';
import api, { apiMessage } from '../../lib/api';
import { scalarText } from '../../lib/utils';
import type { PaginatedResponse } from '../../types/api';

export type Row = { id: number } & Record<string, unknown>;
export type FormValues = Record<string, string | number | boolean | null>;
export type Field = {
    name: string;
    label: string;
    type?: 'text' | 'number' | 'date' | 'time' | 'email' | 'checkbox';
    required?: boolean;
    defaultValue?: string | number | boolean;
    options?: readonly string[];
    source?: string;
    optionLabel?: string;
    params?: Record<string, string | number | undefined>;
    disabled?: boolean;
    min?: number;
    max?: number;
    step?: number;
};

const inputClass = 'mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500';

function RemoteSelect({ field, id, value }: { field: Field; id: string; value: string }) {
    const [selected, setSelected] = useState({ value, label: value ? `Registro ${value}` : '' });
    const [draft, setDraft] = useState('');
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const { data, isError, isPending } = useQuery({
        queryKey: ['resource', field.source, 'options', field.params, search, page],
        queryFn: async ({ signal }) => (await api.get<PaginatedResponse<Row> & { last_page?: number }>(field.source!, {
            params: { ...field.params, page, per_page: 20, search: search || undefined }, signal,
        })).data,
    });
    const lastPage = data?.meta?.last_page ?? data?.last_page ?? 1;
    const options = data?.data ?? [];

    function applySearch() {
        setSearch(draft.trim());
        setPage(1);
    }

    return (
        <>
            <div className="flex items-end gap-2">
                <input type="search" aria-label={`Buscar ${field.label.toLowerCase()}`} placeholder="Buscar"
                    className={inputClass} value={draft} maxLength={150} disabled={field.disabled}
                    onChange={(event) => setDraft(event.currentTarget.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            applySearch();
                        }
                    }} />
                <Button type="button" variant="outline" disabled={field.disabled} onClick={applySearch}>Buscar</Button>
            </div>
            <select id={id} name={field.name} className={inputClass} value={selected.value} required={field.required} disabled={field.disabled}
                onChange={(event) => {
                    const option = event.currentTarget.selectedOptions[0];
                    setSelected({ value: event.currentTarget.value, label: option?.text ?? '' });
                }}>
                <option value="">Seleccione</option>
                {selected.value && !options.some((item) => String(item.id) === selected.value) &&
                    <option value={selected.value}>{selected.label}</option>}
                {options.map((item) => <option key={item.id} value={item.id}>
                    {scalarText(item[field.optionLabel ?? 'nombre'] ?? item.codigo ?? item.id)}
                </option>)}
            </select>
            {(page > 1 || lastPage > 1) && <div className="mt-2 flex flex-wrap items-center gap-2">
                <Button type="button" variant="outline" aria-label={`Página anterior de ${field.label.toLowerCase()}`}
                    disabled={field.disabled || page === 1} onClick={() => setPage(page - 1)}>Anterior</Button>
                <span className="text-sm" aria-live="polite">Página {page}{data ? ` de ${lastPage}` : ''}</span>
                <Button type="button" variant="outline" aria-label={`Página siguiente de ${field.label.toLowerCase()}`}
                    disabled={field.disabled || isPending || page >= lastPage} onClick={() => setPage(page + 1)}>Siguiente</Button>
            </div>}
            {isPending && <p role="status" className="mt-1 text-sm">Cargando opciones…</p>}
            {data && options.length === 0 && <p role="status" className="mt-1 text-sm">No se encontraron opciones.</p>}
            {isError && <p role="alert" className="text-sm text-red-700">No se pudo cargar {field.label.toLowerCase()}.</p>}
        </>
    );
}

function FormField({ field, value }: { field: Field; value: unknown }) {
    const id = useId();
    const text = scalarText(value ?? field.defaultValue, '');
    if (field.type === 'checkbox') {
        return <label className="flex items-center gap-2">
            <input type="checkbox" name={field.name} defaultChecked={Boolean(value ?? field.defaultValue)} disabled={field.disabled} />
            {field.label}
        </label>;
    }
    return (
        <div>
            <label htmlFor={id} className="text-sm font-medium text-gray-700">{field.label}</label>
            {field.source ? <RemoteSelect field={field} id={id} value={text} />
                : field.options ? <select id={id} name={field.name} defaultValue={text} required={field.required} disabled={field.disabled} className={inputClass}>
                    <option value="">Seleccione</option>
                    {field.options.map((option) => <option key={option}>{option}</option>)}
                </select>
                : <input id={id} name={field.name} className={inputClass} type={field.type ?? 'text'}
                    defaultValue={text} required={field.required} disabled={field.disabled} min={field.min} max={field.max} step={field.step} />}
        </div>
    );
}

export function ResourceForm({ fields, initial, save, cancel, label = 'Guardar' }: {
    fields: Field[];
    initial?: Row;
    save: (values: FormValues) => Promise<void>;
    cancel: () => void;
    label?: string;
}) {
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (submitting) return;
        const form = new FormData(event.currentTarget);
        const values: FormValues = {};
        for (const field of fields) {
            if (field.disabled) continue;
            if (field.type === 'checkbox') {
                values[field.name] = form.has(field.name);
                continue;
            }
            const raw = form.get(field.name);
            const value = typeof raw === 'string' ? raw.trim() : '';
            values[field.name] = !value ? null : field.source || field.type === 'number'
                ? Number(value)
                : field.type === 'time' && value.length === 5 ? value + ':00' : value;
        }

        setSubmitting(true);
        setError('');
        try {
            await save(values);
        } catch (failure) {
            setError(apiMessage(failure));
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <form className="space-y-4" onSubmit={(event) => { void submit(event); }}>
            <fieldset disabled={submitting} className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {fields.map((field) => <FormField key={field.name} field={field} value={initial?.[field.name]} />)}
            </fieldset>
            {error && <p role="alert" className="rounded bg-red-50 p-3 text-red-800">{error}</p>}
            <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" onClick={cancel} disabled={submitting}>Cancelar</Button>
                <Button type="submit" isLoading={submitting}>{label}</Button>
            </div>
        </form>
    );
}
