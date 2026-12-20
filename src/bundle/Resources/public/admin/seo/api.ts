import { csrfHeaders, messageFromBody, problemsFromBody, request } from '@masilia-admin-kit/lib';
import type { ApiResult, Fetcher } from '@masilia-admin-kit/lib';
import type { Finding, ImportLogDto, ImportResult, RedirectDto, RedirectsPage, SettingsMap, SiteDto } from './types';

/** The calls of the SEO page: one function for each thing it asks of the server. */
export function createApi(fetcher: Fetcher, failed: string, urls: { redirects: string; check: string; sites: string; settings: string; imports: string; download: string }) {
    const settingsUrl = (site: string, key?: string): string => urls.settings.replace('__SITE__', encodeURIComponent(site)) + (key === undefined ? '' : `/${encodeURIComponent(key)}`);

    return {
        redirects: (page: number, limit: number, search: string) => {
            const query = new URLSearchParams({ page: String(page), limit: String(limit), search });

            return request<RedirectsPage>(fetcher, 'GET', `${urls.redirects}?${query.toString()}`, undefined, failed);
        },
        addRedirect: (source: string, destination: string, type: 'redirect' | 'rewrite') => request<RedirectDto>(fetcher, 'POST', urls.redirects, { source, destination, type }, failed),
        deleteRedirect: (id: number) => request<{ id: number }>(fetcher, 'DELETE', `${urls.redirects}/${id}`, undefined, failed),
        /** The file goes as a multipart form: the token alone, the browser sets the content type with its boundary. */
        importFile: async (file: File): Promise<ApiResult<ImportResult>> => {
            const body = new FormData();
            body.append('file', file);
            try {
                const response = await fetcher(`${urls.redirects}/import`, { method: 'POST', credentials: 'same-origin', headers: csrfHeaders(), body });
                const payload: unknown = await response.json().catch(() => null);

                return response.ok
                    ? { ok: true, data: payload as ImportResult }
                    : { ok: false, status: response.status, message: messageFromBody(payload, failed), problems: problemsFromBody(payload) };
            } catch {
                return { ok: false, status: 0, message: failed, problems: [] };
            }
        },
        imports: () => request<{ items: ImportLogDto[] }>(fetcher, 'GET', urls.imports, undefined, failed),
        downloadUrl: (id: number): string => urls.download.replace('__ID__', String(id)),
        check: () => request<{ findings: Finding[] }>(fetcher, 'GET', urls.check, undefined, failed),
        sites: () => request<{ items: SiteDto[]; keys: string[] }>(fetcher, 'GET', urls.sites, undefined, failed),
        settings: (site: string) => request<{ site: string; settings: SettingsMap }>(fetcher, 'GET', settingsUrl(site), undefined, failed),
        saveSettings: (site: string, settings: SettingsMap) => request<{ site: string; settings: SettingsMap }>(fetcher, 'PUT', settingsUrl(site), { settings }, failed),
    };
}

export type Api = ReturnType<typeof createApi>;
export type { ApiResult };
