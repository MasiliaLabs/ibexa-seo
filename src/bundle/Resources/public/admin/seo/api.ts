import { request } from '@masilia-admin-kit/lib';
import type { ApiResult, Fetcher } from '@masilia-admin-kit/lib';
import type { Finding, RedirectDto, RedirectsPage, SettingsMap, SiteDto } from './types';

/** The calls of the SEO page: one function for each thing it asks of the server. */
export function createApi(fetcher: Fetcher, failed: string, urls: { redirects: string; check: string; sites: string; settings: string }) {
    const settingsUrl = (site: string, key?: string): string => urls.settings.replace('__SITE__', encodeURIComponent(site)) + (key === undefined ? '' : `/${encodeURIComponent(key)}`);

    return {
        redirects: (page: number, limit: number, search: string) => {
            const query = new URLSearchParams({ page: String(page), limit: String(limit), search });

            return request<RedirectsPage>(fetcher, 'GET', `${urls.redirects}?${query.toString()}`, undefined, failed);
        },
        addRedirect: (source: string, destination: string, type: 'redirect' | 'rewrite') => request<RedirectDto>(fetcher, 'POST', urls.redirects, { source, destination, type }, failed),
        deleteRedirect: (id: number) => request<{ id: number }>(fetcher, 'DELETE', `${urls.redirects}/${id}`, undefined, failed),
        check: () => request<{ findings: Finding[] }>(fetcher, 'GET', urls.check, undefined, failed),
        sites: () => request<{ items: SiteDto[]; keys: string[] }>(fetcher, 'GET', urls.sites, undefined, failed),
        settings: (site: string) => request<{ site: string; settings: SettingsMap }>(fetcher, 'GET', settingsUrl(site), undefined, failed),
        saveSettings: (site: string, settings: SettingsMap) => request<{ site: string; settings: SettingsMap }>(fetcher, 'PUT', settingsUrl(site), { settings }, failed),
    };
}

export type Api = ReturnType<typeof createApi>;
export type { ApiResult };
