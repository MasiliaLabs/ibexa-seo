import React, { useCallback, useEffect, useState } from 'react';

import { Alert, ContextButton, ContextSlot, DropdownField, FormStack, Muted, Notice, Spinner, TextAreaField, TextField, ToggleField } from '@masilia-admin-kit';
import { notify } from '@masilia-admin-kit/lib';
import type { Api } from './api';
import { t } from './messages';
import { draftFrom, isChanged, parseLinks, parseMetas, toSettings } from './settingsDraft';
import type { SettingsDraft } from './settingsDraft';
import type { SettingsMap, SiteDto } from './types';

/** The settings of one site: the fields of the form, the save, and the problem the server finds next to the field it is about. */
export function SettingsTab({ api }: { api: Api }): React.ReactElement {
    const [sites, setSites] = useState<SiteDto[] | null>(null);
    const [site, setSite] = useState('');
    const [current, setCurrent] = useState<SettingsMap>({});
    const [draft, setDraft] = useState<SettingsDraft>(draftFrom({}));
    const [saved, setSaved] = useState<SettingsDraft>(draftFrom({}));
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [saving, setSaving] = useState(false);
    const [problems, setProblems] = useState<Record<string, string>>({});

    useEffect(() => {
        void api.sites().then((result) => {
            if (!result.ok) {
                setFailed(true);
                setLoading(false);

                return;
            }
            setSites(result.data.items);
            setSite(result.data.items[0]?.identifier ?? '');
            setLoading(result.data.items.length > 0);
        });
    }, [api]);

    const load = useCallback(async (identifier: string) => {
        if (identifier === '') {
            return;
        }
        setLoading(true);
        setProblems({});
        const result = await api.settings(identifier);
        if (result.ok) {
            setCurrent(result.data.settings);
            setDraft(draftFrom(result.data.settings));
            setSaved(draftFrom(result.data.settings));
            setFailed(false);
        } else {
            setFailed(true);
        }
        setLoading(false);
    }, [api]);

    useEffect(() => { void load(site); }, [site, load]);

    const manage = sites?.find((item) => item.identifier === site)?.manage === true;
    const set = <K extends keyof SettingsDraft>(key: K, value: SettingsDraft[K]) => setDraft((previous) => ({ ...previous, [key]: value }));

    const save = async () => {
        const invalid = parseMetas(draft.metas).invalid;
        const badLinks = parseLinks(draft.links).invalid;
        if (invalid.length > 0 || badLinks) {
            setProblems({ ...(invalid.length > 0 ? { default_metas: t('settings.metas.hint') } : {}), ...(badLinks ? { default_links: t('settings.links.invalid') } : {}) });

            return;
        }
        setSaving(true);
        const result = await api.saveSettings(site, toSettings(draft, current));
        setSaving(false);
        if (result.ok) {
            setProblems({});
            setCurrent(result.data.settings);
            setDraft(draftFrom(result.data.settings));
            setSaved(draftFrom(result.data.settings));
            notify('success', t('settings.saved'));

            return;
        }
        setProblems(Object.fromEntries(result.problems.map((problem) => [problem.path, problem.message])));
        notify('error', result.message);
    };

    if (sites === null && loading) {
        return <p role="status"><Muted><Spinner label={t('ui.loading')} /> {t('ui.loading')}</Muted></p>;
    }
    if (failed && sites === null) {
        return <Alert type="error" title={t('ui.load_failed')} />;
    }
    if (sites === null || sites.length === 0) {
        return <Alert type="info" title={t('settings.no_sites')} />;
    }

    return (
        <FormStack>
            <Notice>{t('settings.intro')}</Notice>
            <DropdownField
                label={t('settings.site')}
                value={site}
                options={sites.map((item) => ({ value: item.identifier, label: item.name }))}
                onChange={(value) => { if (!isChanged(draft, saved) || window.confirm(t('settings.unsaved'))) { setSite(value); } }}
            />
            {!manage ? <Alert type="info" title={t('settings.readonly')} /> : null}
            {failed ? <Alert type="error" title={t('ui.load_failed')} /> : null}
            <TextField label={t('settings.ga')} hint={t('settings.ga.hint')} value={draft.googleGa} disabled={!manage || loading} error={problems.google_gatracker} onChange={(value) => set('googleGa', value)} />
            <ToggleField label={t('settings.anonymize')} onLabel={t('settings.on')} offLabel={t('settings.off')} checked={draft.anonymizeIp} disabled={!manage || loading} error={problems.google_anonymizeIp} onChange={(value) => set('anonymizeIp', value)} />
            <TextField label={t('settings.google_verification')} hint={t('settings.verification.hint')} value={draft.googleVerification} disabled={!manage || loading} error={problems.google_verification} onChange={(value) => set('googleVerification', value)} />
            <TextField label={t('settings.bing_verification')} hint={t('settings.verification.hint')} value={draft.bingVerification} disabled={!manage || loading} error={problems.bing_verification} onChange={(value) => set('bingVerification', value)} />
            <TextAreaField label={t('settings.robots.allow')} hint={t('settings.robots.hint')} value={draft.robotsAllow} disabled={!manage || loading} error={problems.robots} onChange={(value) => set('robotsAllow', value)} />
            <TextAreaField label={t('settings.robots.disallow')} value={draft.robotsDisallow} disabled={!manage || loading} error={problems.robots} onChange={(value) => set('robotsDisallow', value)} />
            <TextAreaField label={t('settings.metas')} hint={t('settings.metas.hint')} value={draft.metas} disabled={!manage || loading} error={problems.default_metas} onChange={(value) => set('metas', value)} />
            <TextAreaField label={t('settings.links')} hint={t('settings.links.hint')} value={draft.links} disabled={!manage || loading} error={problems.default_links} onChange={(value) => set('links', value)} />
            {manage ? <ContextSlot name="save"><ContextButton variant="primary" disabled={saving || loading || !isChanged(draft, saved)} onClick={() => void save()}>{t('settings.save')}</ContextButton></ContextSlot> : null}
        </FormStack>
    );
}
