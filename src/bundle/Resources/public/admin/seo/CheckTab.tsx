import React, { useCallback, useEffect, useState } from 'react';

import { Alert, FormStack, Muted, Notice, Spinner } from '@masilia-admin-kit';
import { Button } from '@masilia-admin-kit/ids';
import type { Api } from './api';
import { t } from './messages';
import type { Finding } from './types';

const TYPES: Record<Finding['level'], 'error' | 'warning' | 'info' | 'success'> = { error: 'error', warning: 'warning', note: 'info', fixed: 'success' };

/** What `masilia:seo:check` finds, without fixing anything. */
export function CheckTab({ api }: { api: Api }): React.ReactElement {
    const [findings, setFindings] = useState<Finding[] | null>(null);
    const [failed, setFailed] = useState(false);
    const [loading, setLoading] = useState(true);

    const load = useCallback(async () => {
        setLoading(true);
        const result = await api.check();
        setFailed(!result.ok);
        setFindings(result.ok ? result.data.findings : null);
        setLoading(false);
    }, [api]);

    useEffect(() => { void load(); }, [load]);

    return (
        <FormStack>
            <Notice>{t('check.intro')}</Notice>
            {loading ? <p role="status"><Muted><Spinner label={t('ui.loading')} /> {t('ui.loading')}</Muted></p> : null}
            {failed ? <Alert type="error" title={t('ui.load_failed')} /> : null}
            {findings !== null && findings.length === 0 ? <Alert type="success" title={t('check.ok')} /> : null}
            {findings?.map((finding, index) => <Alert key={index} type={TYPES[finding.level]} title={finding.message} />)}
            <div><Button type="secondary" disabled={loading} onClick={() => void load()}>{t('check.refresh')}</Button></div>
        </FormStack>
    );
}
