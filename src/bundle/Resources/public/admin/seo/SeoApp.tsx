import React, { useMemo, useState } from 'react';

import { AdminProviders, Tabs } from '@masilia-admin-kit';
import { createApi } from './api';
import { CheckTab } from './CheckTab';
import { t } from './messages';
import { ImportTab } from './ImportTab';
import { RedirectsTab } from './RedirectsTab';
import { SettingsTab } from './SettingsTab';
import type { PageConfig } from './types';

/** The SEO page: the settings of a site (with masilia/ibexa-sites), the redirections and the check. */
export function SeoApp({ config }: { config: PageConfig }): React.ReactElement {
    const api = useMemo(() => createApi((input, init) => window.fetch(input, init), t('ui.failed'), config), [config]);
    const [tab, setTab] = useState(config.withSettings ? 'settings' : 'redirects');

    const tabs = [
        ...(config.withSettings ? [{ id: 'settings', label: t('tab.settings'), content: <SettingsTab api={api} /> }] : []),
        { id: 'redirects', label: t('tab.redirects'), content: <RedirectsTab api={api} /> },
        ...(config.imports !== '' ? [{ id: 'import', label: t('tab.import'), content: <ImportTab api={api} /> }] : []),
        { id: 'check', label: t('tab.check'), content: <CheckTab api={api} /> },
    ];

    return (
        <AdminProviders t={t} className="masilia-seo-react">
            <Tabs label={t('ui.title')} active={tab} onChange={setTab} tabs={tabs} />
        </AdminProviders>
    );
}
