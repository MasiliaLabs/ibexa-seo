/** One redirection (URL wildcard), as the API gives it. */
export interface RedirectDto {
    id: number;
    source: string;
    destination: string;
    type: 'redirect' | 'rewrite';
}

export interface RedirectsPage {
    items: RedirectDto[];
    total: number;
    page: number;
    limit: number;
}

export interface SiteDto {
    identifier: string;
    name: string;
    manage: boolean;
}

export interface Finding {
    level: 'error' | 'warning' | 'note' | 'fixed';
    message: string;
}

/** The settings of a site as stored: only the keys a site has set, whatever their shape. */
export type SettingsMap = Record<string, unknown>;

/** The addresses the page gives to the script (see the Twig of the page). */
export interface PageConfig {
    withSettings: boolean;
    redirects: string;
    check: string;
    sites: string;
    /** the address of the settings of a site, with "__SITE__" where the identifier goes */
    settings: string;
}
