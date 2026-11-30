import { useState, type ReactNode } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Button, DataTable, Input, Modal, Pagination, useToast } from '../ui';
import { useConfirm } from '../../hooks/useConfirm';
import { useAuthStore } from '../../store/authStore';
import api, { apiMessage } from '../../lib/api';
import type { PaginatedResponse } from '../../types/api';
import { ResourceForm, type Field, type FormValues, type Row } from './ResourceForm';

type Column = { key: string; header: string; render?: (row: Row) => ReactNode };
export type RowAction = {
    label: string;
    permission?: string;
    available?: (row: Row) => boolean;
    fields?: Field[] | ((row: Row) => Field[]);
    run?: (row: Row, values: FormValues) => Promise<unknown>;
    detail?: (row: Row) => ReactNode;
};
type ResourceProps = {
    title: string;
    endpoint: string;
    columns: Column[];
    fields?: Field[];
    createPermission?: string;
    editPermission?: string;
    deletePermission?: string;
    create?: { label: string; fields: Field[]; run: (values: FormValues) => Promise<unknown> };
    editValues?: (row: Row) => Row;
    search?: boolean;
    actions?: RowAction[];
    filters?: Record<string, string | number | undefined>;
    filterControls?: ReactNode;
};

export function ResourcePage(props: ResourceProps) {
    const { endpoint, title, columns, fields = [], actions = [] } = props;
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [editor, setEditor] = useState<{ title: string; fields: Field[]; initial?: Row; save: (values: FormValues) => Promise<unknown> }>();
    const [detail, setDetail] = useState<{ title: string; content: ReactNode }>();
    const can = useAuthStore((state) => state.hasPermission);
    const queryClient = useQueryClient();
    const { error: showError, success } = useToast();
    const { confirm, ConfirmDialog } = useConfirm();
    const list = useQuery({
        queryKey: ['resource', endpoint, page, search, props.filters],
        queryFn: async ({ signal }) => (await api.get<PaginatedResponse<Row>>(endpoint, {
            params: { page, per_page: 20, search: search || undefined, ...props.filters }, signal,
        })).data,
    });

    const visibleActions = (row: Row) => actions.filter(action =>
        (!action.permission || can(action.permission)) && (!action.available || action.available(row)),
    );
    async function refresh() {
        await queryClient.invalidateQueries({ queryKey: ['resource'], refetchType: 'none' });
        await queryClient.refetchQueries({ queryKey: ['resource', endpoint], type: 'active' });
    }

    async function remove(row: Row) {
        if (!await confirm({ title: 'Confirmar eliminación', message: '¿Desea continuar con esta operación?', variant: 'danger' })) return;
        try {
            await api.delete(endpoint + '/' + row.id);
            await refresh();
            success('Registro eliminado');
        } catch (error) {
            showError(apiMessage(error));
        }
    }

    const tableColumns: Column[] = [...columns];
    if (actions.length || props.editPermission || props.deletePermission) {
        tableColumns.push({
            key: 'acciones', header: 'Acciones',
            render: (row) => <div className="flex flex-wrap gap-2">
                {visibleActions(row).map((action) => <Button key={action.label} type="button" size="sm" variant="outline" onClick={() => {
                    if (action.detail) {
                        setDetail({ title: action.label, content: action.detail(row) });
                    } else if (action.run) {
                        const run = action.run;
                        setEditor({
                            title: action.label,
                            fields: typeof action.fields === 'function' ? action.fields(row) : action.fields ?? [],
                            initial: row,
                            save: (values) => run(row, values),
                        });
                    }
                }}>{action.label}</Button>)}
                {props.editPermission && can(props.editPermission) && <Button type="button" size="sm" variant="outline"
                    onClick={() => setEditor({ title: 'Editar registro', fields, initial: props.editValues?.(row) ?? row,
                        save: (values) => api.put(endpoint + '/' + row.id, values) })}>Editar</Button>}
                {props.deletePermission && can(props.deletePermission) && <Button type="button" size="sm" variant="danger"
                    onClick={() => { void remove(row); }}>Eliminar</Button>}
            </div>,
        });
    }

    return (
        <section className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-bold text-gray-900">{title}</h1>
                {props.createPermission && can(props.createPermission) && <Button onClick={() => {
                    const custom = props.create;
                    setEditor({ title: custom?.label ?? 'Nuevo registro', fields: custom?.fields ?? fields,
                        save: custom?.run ?? ((values) => api.post(endpoint, values)) });
                }}>{props.create?.label ?? 'Nuevo registro'}</Button>}
            </div>
            {props.search && <Input label="Buscar" value={search} onChange={(event) => {
                setSearch(event.target.value);
                setPage(1);
            }} />}
            {props.filterControls}
            {list.isError ? <p role="alert" className="rounded bg-red-50 p-4 text-red-800">{apiMessage(list.error)}{' '}
                <Button type="button" variant="outline" size="sm" onClick={() => { void list.refetch(); }}>Reintentar</Button>
            </p> : <>
                <DataTable data={list.data?.data ?? []} columns={tableColumns} isLoading={list.isPending} />
                <Pagination currentPage={page} totalPages={list.data?.meta?.last_page ?? 1} onPageChange={setPage} />
            </>}
            <Modal isOpen={Boolean(editor)} title={editor?.title ?? ''} onClose={() => setEditor(undefined)}>
                {editor && <ResourceForm key={editor.title + ':' + editor.initial?.id} fields={editor.fields} initial={editor.initial}
                    cancel={() => setEditor(undefined)} save={async (values) => {
                        await editor.save(values);
                        await refresh();
                        success('Operación realizada');
                        setEditor(undefined);
                    }} />}
            </Modal>
            <Modal isOpen={Boolean(detail)} title={detail?.title ?? ''} size="lg" onClose={() => setDetail(undefined)}>
                {detail?.content}
            </Modal>
            <ConfirmDialog />
        </section>
    );
}
