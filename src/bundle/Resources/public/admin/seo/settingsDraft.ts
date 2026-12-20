import type { SettingsMap } from './types';

/** What the form of the settings holds: texts, as the fields show them. */
export interface SettingsDraft {
    googleGa: string;
    anonymizeIp: boolean;
    googleVerification: string;
    bingVerification: string;
    robotsAllow: string;
    robotsDisallow: string;
    metas: string;
    links: string;
}

function lines(value: unknown): string[] {
    return Array.isArray(value) ? value.filter((item): item is string => typeof item === 'string') : [];
}

function text(value: unknown): string {
    return typeof value === 'string' ? value : '';
}

function record(value: unknown): Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value) ? (value as Record<string, unknown>) : {};
}

/** The lines of a textarea: trimmed, without the empty ones. */
export function splitLines(value: string): string[] {
    return value.split(/\r?\n/).map((line) => line.trim()).filter((line) => line !== '');
}

/** "name=text" lines to the map the API takes; a line without "=" or without a name is left out and reported by the caller. */
export function parseMetas(value: string): { metas: Record<string, string>; invalid: string[] } {
    const metas: Record<string, string> = {};
    const invalid: string[] = [];
    for (const line of splitLines(value)) {
        const at = line.indexOf('=');
        const name = at > 0 ? line.slice(0, at).trim() : '';
        const content = at > 0 ? line.slice(at + 1).trim() : '';
        if (name === '' || content === '') {
            invalid.push(line);
        } else {
            metas[name] = content;
        }
    }

    return { metas, invalid };
}

/** The JSON of the links field: null for an empty field, an error when it is not a JSON object (the server checks the rest). */
export function parseLinks(value: string): { links: Record<string, unknown> | null; invalid: boolean } {
    if (value.trim() === '') {
        return { links: null, invalid: false };
    }
    try {
        const parsed: unknown = JSON.parse(value);

        return typeof parsed === 'object' && parsed !== null && !Array.isArray(parsed) ? { links: parsed as Record<string, unknown>, invalid: false } : { links: null, invalid: true };
    } catch {
        return { links: null, invalid: true };
    }
}

export function draftFrom(settings: SettingsMap): SettingsDraft {
    const robots = record(settings.robots);
    const metas = record(settings.default_metas);

    return {
        googleGa: text(settings.google_gatracker),
        anonymizeIp: settings.google_anonymizeIp === true,
        googleVerification: text(settings.google_verification),
        bingVerification: text(settings.bing_verification),
        robotsAllow: lines(robots.allow).join('\n'),
        robotsDisallow: lines(robots.disallow).join('\n'),
        links: Object.keys(record(settings.default_links)).length === 0 ? '' : JSON.stringify(record(settings.default_links), null, 2),
        metas: Object.entries(metas).filter((entry): entry is [string, string] => typeof entry[1] === 'string').map(([name, content]) => `${name}=${content}`).join('\n'),
    };
}

/**
 * The body of the save: every key the form owns, an empty field as null (the server forgets the key and the YAML applies again).
 * The robots keep the crawler rules and the sitemaps the site already has: the form only edits the allowed and disallowed paths.
 */
export function toSettings(draft: SettingsDraft, current: SettingsMap): SettingsMap {
    const allow = splitLines(draft.robotsAllow);
    const disallow = splitLines(draft.robotsDisallow);
    const robots = record(current.robots);
    const kept = { rules: robots.rules, sitemap: robots.sitemap };
    const hasKept = (Array.isArray(kept.rules) && kept.rules.length > 0) || (Array.isArray(kept.sitemap) && kept.sitemap.length > 0);
    const { metas } = parseMetas(draft.metas);

    return {
        google_gatracker: draft.googleGa.trim() === '' ? null : draft.googleGa.trim(),
        google_anonymizeIp: draft.anonymizeIp ? true : null,
        google_verification: draft.googleVerification.trim() === '' ? null : draft.googleVerification.trim(),
        bing_verification: draft.bingVerification.trim() === '' ? null : draft.bingVerification.trim(),
        robots: allow.length === 0 && disallow.length === 0 && !hasKept ? null : { ...(hasKept ? kept : {}), allow, disallow },
        default_metas: Object.keys(metas).length === 0 ? null : metas,
        default_links: parseLinks(draft.links).links,
    };
}

export function isChanged(a: SettingsDraft, b: SettingsDraft): boolean {
    return JSON.stringify(a) !== JSON.stringify(b);
}
