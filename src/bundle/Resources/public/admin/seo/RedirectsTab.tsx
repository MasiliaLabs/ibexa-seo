import React, { useCallback, useEffect, useState } from 'react';

import { Alert, ConfirmDialog, DataTable, FormStack, Muted, Pagination, SearchInput, Spinner, TextField, DropdownField, useDebounced } from '@masilia-admin-kit';
import { notify } from '@masilia-admin-kit/lib';
import { Button } from '@masilia-admin-kit/ids';
import type { Api } from './api';
import { t } from './messages';
import type { RedirectDto, RedirectsPage } from './types';

const PER_PAGE = 25;

/** The redirections: searched, paged, added and deleted through the API (each action has its own right on the server). */
export function RedirectsTab({ api }: { api: Api }): React.ReactElement {
    const [search, setSearch] = useState('');
    const debounced = useDebounced(search, 300);
    const [pageIndex, setPageIndex] = useState(0);
    const [data, setData] = useState<RedirectsPage | null>(null);
    const [failed, setFailed] = useState(false);
    const [loading, setLoading] = useState(true);
    const [deleting, setDeleting] = useState<RedirectDto | null>(null);
    const [busy, setBusy] = useState(false);
    const [source, setSource] = useState('');
    const [destination, setDestination] = useState('');
    const [type, setType] = useState<'redirect' | 'rewrite'>('redirect');
    const [problems, setProblems] = useState<Record<string, string>>({});

    const load = useCallback(async () => {
        setLoading(true);
        const result = await api.redirects(pageIndex + 1, PER_PAGE, debounced);
        if (result.ok) {
            setData(result.data);
            setFailed(false);
        } else {
            setFailed(true);
        }
        setLoading(false);
    }, [api, pageIndex, debounced]);

    useEffect(() => { void load(); }, [load]);
    useEffect(() => { setPageIndex(0); }, [debounced]);

    const add = async () => {
        setBusy(true);
        const result = await api.addRedirect(source.trim(), destination.trim(), type);
        setBusy(false);
        if (result.ok) {
            setProblems({});
            setSource('');
            setDestination('');
            notify('success', t('redirects.added'));
            await load();

            return;
        }
        setProblems(Object.fromEntries(result.problems.map((problem) => [problem.path, problem.message])));
        notify('error', result.message);
    };

    const remove = async () => {
        if (deleting === null) {
            return;
        }
        setBusy(true);
        const result = await api.deleteRedirect(deleting.id);
        setBusy(false);
        setDeleting(null);
        if (result.ok) {
            notify('success', t('redirects.deleted'));
            await load();
        } else {
            notify('error', result.message);
        }
    };

    return (
        <FormStack wide>
            <FormStack>
                <TextField label={t('redirects.add.source')} hint={t('redirects.add.source.hint')} value={source} error={problems.source} onChange={setSource} />
                <TextField label={t('redirects.add.destination')} hint={t('redirects.add.destination.hint')} value={destination} error={problems.destination} onChange={setDestination} />
                <DropdownField
                    label={t('redirects.type')}
                    value={type}
                    error={problems.type}
                    options={[{ value: 'redirect', label: t('redirects.type.redirect') }, { value: 'rewrite', label: t('redirects.type.rewrite') }]}
                    onChange={(value) => setType(value === 'rewrite' ? 'rewrite' : 'redirect')}
                />
                <div><Button type="primary" disabled={busy || source.trim() === '' || destination.trim() === ''} onClick={() => void add()}>{t('redirects.add')}</Button></div>
            </FormStack>

            <SearchInput value={search} onChange={setSearch} placeholder={t('redirects.search')} clearLabel={t('redirects.search.clear')} />
            {failed ? <Alert type="error" title={t('ui.load_failed')} /> : null}
            {loading && data === null ? <p role="status"><Muted><Spinner label={t('ui.loading')} /> {t('ui.loading')}</Muted></p> : null}
            {data !== null ? (
                <>
                    <DataTable<RedirectDto>
                        label={t('redirects.headline')}
                        rows={data.items}
                        rowKey={(row) => String(row.id)}
                        empty={{ info: t('redirects.empty') }}
                        columns={[
                            { key: 'source', header: t('redirects.source'), render: (row) => row.source },
                            { key: 'destination', header: t('redirects.destination'), render: (row) => row.destination },
                            { key: 'type', header: t('redirects.type'), render: (row) => t(`redirects.type.${row.type}`) },
                            { key: 'actions', header: '', actions: true, render: (row) => <Button type="tertiary" size="small" onClick={() => setDeleting(row)}>{t('redirects.delete')}</Button> },
                        ]}
                    />
                    <Pagination
                        totalCount={data.total}
                        itemsPerPage={PER_PAGE}
                        activePageIndex={pageIndex}
                        onPageChange={setPageIndex}
                        disabled={loading}
                        info={(viewing, total) => t('redirects.page_info', { viewing, total })}
                    />
                </>
            ) : null}
            {deleting !== null ? (
                <ConfirmDialog
                    title={t('redirects.delete.title')}
                    confirmLabel={t('redirects.delete')}
                    cancelLabel={t('redirects.cancel')}
                    danger
                    busy={busy}
                    onConfirm={() => void remove()}
                    onCancel={() => setDeleting(null)}
                >
                    {t('redirects.delete.text', { source: deleting.source })}
                </ConfirmDialog>
            ) : null}
        </FormStack>
    );
}
