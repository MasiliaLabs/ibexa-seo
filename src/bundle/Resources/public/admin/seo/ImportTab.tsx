import React, { useCallback, useEffect, useState } from 'react';

import { Alert, DataTable, ExternalLink, FileField, FormStack, Muted, Notice, Spinner } from '@masilia-admin-kit';
import { notify } from '@masilia-admin-kit/lib';
import { Button } from '@masilia-admin-kit/ids';
import type { Api } from './api';
import { t } from './messages';
import type { ImportItem, ImportLogDto, ImportResult } from './types';

/** The import of redirections from a text file, what it did line by line, and the history of the imports with their logs. */
export function ImportTab({ api }: { api: Api }): React.ReactElement {
    const [file, setFile] = useState<File | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<ImportResult | null>(null);
    const [history, setHistory] = useState<ImportLogDto[] | null>(null);
    const [historyFailed, setHistoryFailed] = useState(false);

    const loadHistory = useCallback(async () => {
        const answer = await api.imports();
        setHistoryFailed(!answer.ok);
        setHistory(answer.ok ? answer.data.items : null);
    }, [api]);

    useEffect(() => { void loadHistory(); }, [loadHistory]);

    const run = async () => {
        if (file === null) {
            return;
        }
        setBusy(true);
        setError(null);
        const answer = await api.importFile(file);
        setBusy(false);
        if (!answer.ok) {
            setResult(null);
            setError(answer.problems[0]?.message ?? answer.message);

            return;
        }
        setResult(answer.data);
        notify('success', t('import.done', { imported: answer.data.totalImported, total: answer.data.totalUrls }));
        await loadHistory();
    };

    return (
        <FormStack wide>
            <Notice>{t('import.intro')}</Notice>
            <FileField
                label={t('import.file')}
                file={file}
                accept=".txt,.csv,text/plain"
                dropText={t('import.drop')}
                orText={t('import.or')}
                buttonText={t('import.upload')}
                removeText={t('import.remove')}
                limitText={t('import.limit')}
                disabled={busy}
                onChange={(picked) => { setFile(picked); setError(null); }}
                onReject={() => setError(t('import.rejected'))}
            />
            {error !== null ? <Alert type="error" title={error} /> : null}
            <div><Button type="primary" disabled={busy || file === null} onClick={() => void run()}>{t('import.run')}</Button></div>
            {busy ? <p role="status"><Muted><Spinner label={t('ui.loading')} /> {t('ui.loading')}</Muted></p> : null}

            {result !== null ? (
                <>
                    <Alert type={result.totalImported === result.totalUrls ? 'success' : 'warning'} title={t('import.done', { imported: result.totalImported, total: result.totalUrls })} />
                    <DataTable<ImportItem>
                        rows={result.items}
                        rowKey={(row) => `${row.source}>${row.destination}`}
                        empty={{ info: t('import.empty') }}
                        columns={[
                            { key: 'source', header: t('import.source'), render: (row) => row.source },
                            { key: 'destination', header: t('import.destination'), render: (row) => row.destination },
                            { key: 'message', header: t('import.message'), render: (row) => row.message },
                        ]}
                    />
                </>
            ) : null}

            <h3>{t('import.history')}</h3>
            {historyFailed ? <Alert type="error" title={t('ui.load_failed')} /> : null}
            {history !== null ? (
                <DataTable<ImportLogDto>
                    rows={history}
                    rowKey={(row) => String(row.id)}
                    empty={{ info: t('import.history.empty') }}
                    columns={[
                        { key: 'name', header: t('import.history.name'), render: (row) => row.name },
                        { key: 'date', header: t('import.history.date'), render: (row) => new Date(row.date).toLocaleString() },
                        { key: 'log', header: t('import.history.log'), actions: true, render: (row) => <ExternalLink href={api.downloadUrl(row.id)} label={t('import.history.download')}>{t('import.history.download')}</ExternalLink> },
                    ]}
                />
            ) : null}
        </FormStack>
    );
}
