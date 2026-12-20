/**
 * What the picker of an image meta (og:image, twitter:image) shows, decided from three facts: the address in the field, the image the
 * editor just chose, and the image the page uses when the field is empty. No DOM here: index.ts draws what this says.
 */

/** An image as the API gives it (ImageMetaView::toArray). */
export interface ImageView {
    url: string;
    name: string;
    width: number | null;
    height: number | null;
    /** own (chosen), content (of the edited content), root (of the root content of the site) */
    source: 'own' | 'content' | 'root';
}

export type PreviewState =
    /** The editor chose an image in the media library during this visit */
    | { kind: 'chosen'; view: ImageView }
    /** An address is in the field and nothing says where it comes from (typed by hand, or chosen before this picker) */
    | { kind: 'manual'; url: string }
    /** The field is empty: the page uses this image */
    | { kind: 'automatic'; view: ImageView }
    /** The field is empty and nothing gives an image */
    | { kind: 'none' }
    /** The field is empty and the automatic image is not known yet */
    | { kind: 'loading' };

export interface Facts {
    /** What is in the input */
    value: string;
    /** The image of the last choice, as long as the input still holds its address */
    chosen: ImageView | null;
    /** `undefined` while not asked, `null` when nothing gives an image */
    automatic: ImageView | null | undefined;
}

export function previewState({ value, chosen, automatic }: Facts): PreviewState {
    const address = value.trim();
    if (address !== '') {
        return chosen !== null && chosen.url === address ? { kind: 'chosen', view: chosen } : { kind: 'manual', url: address };
    }
    if (automatic === undefined) {
        return { kind: 'loading' };
    }

    return automatic === null ? { kind: 'none' } : { kind: 'automatic', view: automatic };
}

/** The id of a content from a data attribute: a positive whole number, or null (a content that does not exist yet has none). */
export function contentId(raw: string | undefined): number | null {
    if (raw === undefined || !/^[1-9][0-9]*$/.test(raw)) {
        return null;
    }

    return Number(raw);
}

/** `base` with the given parameters, the ones without a value left out. */
export function withQuery(base: string, params: Record<string, string | number | null>): string {
    const query = Object.entries(params)
        .filter((entry): entry is [string, string | number] => entry[1] !== null)
        .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`)
        .join('&');

    return query === '' ? base : `${base}${base.includes('?') ? '&' : '?'}${query}`;
}

/** `1200 × 630`, or an empty string when the size is not known. */
export function sizeText(view: ImageView): string {
    return view.width !== null && view.height !== null ? `${view.width} × ${view.height}` : '';
}

/** Whether the image has the proportions social networks crop to (1.91:1, with a margin), when the size is known. */
export function hasSocialProportions(view: ImageView): boolean | null {
    if (view.width === null || view.height === null || view.height === 0) {
        return null;
    }
    const ratio = view.width / view.height;

    return ratio >= 1.7 && ratio <= 2.1;
}

/**
 * The address of an icon of the Ibexa set, from the address of another icon already on the page (`.../all-icons.svg#edit`): the
 * path of the sprite is the one of the admin, so it is not written here. Null when the page has no icon to take it from.
 */
export function iconHref(sample: string | null | undefined, id: string): string | null {
    if (sample === null || sample === undefined || !sample.includes('#') || !/^[a-z0-9-]+$/.test(id)) {
        return null;
    }

    return `${sample.slice(0, sample.indexOf('#'))}#${id}`;
}
