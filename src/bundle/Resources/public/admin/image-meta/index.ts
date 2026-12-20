import { openUdw, udwHost } from '@masilia-admin-kit/lib';

import { contentId, hasSocialProportions, iconHref, previewState, sizeText, withQuery } from './imageMeta';
import type { ImageView, PreviewState } from './imageMeta';

/**
 * The picker of an image meta in the content edit form: the text input of the meta stays what is sent; this adds the preview of the
 * image, a button to choose one in the media library (the admin's Universal Discovery Widget) and one to remove it, and shows the
 * image the page uses when the field is empty. Without this script the field is the plain input.
 */

const SELECTOR = '[data-masilia-seo-image-meta-field]';

interface Labels {
    choose: string;
    change: string;
    remove: string;
    automaticContent: string;
    automaticRoot: string;
    noImage: string;
    recommended: string;
    unavailable: string;
}

function labelsOf(root: HTMLElement): Labels {
    const d = root.dataset;

    return {
        choose: d.labelChoose ?? 'Choose an image',
        change: d.labelChange ?? 'Change',
        remove: d.labelRemove ?? 'Remove',
        automaticContent: d.labelAutomaticContent ?? 'Automatic: the image of the content',
        automaticRoot: d.labelAutomaticRoot ?? 'Automatic: the image of the site',
        noImage: d.labelNoImage ?? 'This content has no image',
        recommended: d.labelRecommended ?? '1200 × 630 recommended',
        unavailable: d.labelUnavailable ?? 'The media library is not available on this page',
    };
}

async function getJson(url: string): Promise<ImageView | null> {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

        return response.ok ? ((await response.json()) as ImageView) : null;
    } catch {
        return null;
    }
}

function element<K extends keyof HTMLElementTagNameMap>(tag: K, className: string, text?: string): HTMLElementTagNameMap[K] {
    const node = document.createElement(tag);
    node.className = className;
    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function button(label: string, onClick: () => void, primary = false): HTMLButtonElement {
    const node = element('button', `ibexa-btn ibexa-btn--${primary ? 'secondary' : 'ghost'} ibexa-btn--small masilia-seo-image-meta__button`, label);
    node.type = 'button';
    node.addEventListener('click', onClick);

    return node;
}

function enhance(root: HTMLElement): void {
    const foundInput = root.querySelector<HTMLInputElement>('input');
    const foundPreview = root.querySelector<HTMLElement>('[data-role="preview"]');
    if (foundInput === null || foundPreview === null || root.dataset.enhanced === 'true') {
        return;
    }
    root.dataset.enhanced = 'true';
    // Not null from here on, also inside the functions below (the narrowing of a `const` does not reach a hoisted function).
    const input: HTMLInputElement = foundInput;
    const preview: HTMLElement = foundPreview;

    const labels = labelsOf(root);
    const meta = root.dataset.meta ?? 'og:image';
    const editedId = contentId(root.dataset.editedContentId);
    let chosen: ImageView | null = null;
    let automatic: ImageView | null | undefined;
    let message = '';
    let asked = false;

    const loadAutomatic = (): void => {
        if (asked) {
            return;
        }
        asked = true;
        void getJson(withQuery(root.dataset.automaticUrl ?? '', { editedContentId: editedId, meta })).then((view) => {
            automatic = view;
            render();
        });
    };

    const setValue = (value: string): void => {
        input.value = value;
        // The edit form listens to its inputs to know the content changed.
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const take = (id: number): void => {
        message = '';
        void getJson(withQuery(root.dataset.chosenUrl ?? '', { contentId: id, editedContentId: editedId })).then((view) => {
            if (view === null) {
                message = labels.noImage;
            } else {
                chosen = view;
                setValue(view.url);
            }
            render();
        });
    };

    const open = (): void => {
        const host = udwHost();
        const reactGlobal = (globalThis as unknown as { React?: { createElement: (type: unknown, props: Record<string, unknown>) => unknown } }).React;
        if (host === null || reactGlobal === undefined) {
            message = labels.unavailable;
            input.hidden = false;
            render();

            return;
        }
        let config: Record<string, unknown> = {};
        try {
            config = JSON.parse(root.dataset.udwConfig ?? '{}') as Record<string, unknown>;
        } catch {
            config = {};
        }
        openUdw(host, { config, title: labels.choose, onConfirm: (picked) => take(picked.contentId) }, reactGlobal.createElement.bind(reactGlobal));
    };

    const remove = (): void => {
        chosen = null;
        message = '';
        setValue('');
        render();
    };

    const picture = (url: string, alt: string): HTMLElement => {
        const frame = element('div', 'masilia-seo-image-meta__frame');
        const image = element('img', 'masilia-seo-image-meta__image');
        image.src = url;
        image.alt = alt;
        image.loading = 'lazy';
        frame.append(image);

        return frame;
    };

    const caption = (state: PreviewState): HTMLElement => {
        const text = element('div', 'masilia-seo-image-meta__caption');
        const line = (value: string, className = 'masilia-seo-image-meta__line'): void => {
            if (value !== '') {
                text.append(element('div', className, value));
            }
        };
        if (state.kind === 'chosen' || state.kind === 'automatic') {
            const view = state.view;
            if (state.kind === 'automatic') {
                line(view.source === 'root' ? labels.automaticRoot : labels.automaticContent, 'masilia-seo-image-meta__line masilia-seo-image-meta__line--automatic');
            }
            line(view.name, 'masilia-seo-image-meta__line masilia-seo-image-meta__line--name');
            line(sizeText(view));
            if (hasSocialProportions(view) === false) {
                line(labels.recommended, 'masilia-seo-image-meta__line masilia-seo-image-meta__line--warning');
            }
        } else if (state.kind === 'manual') {
            line(state.url, 'masilia-seo-image-meta__line masilia-seo-image-meta__line--url');
        }

        return text;
    };

    function render(): void {
        const state = previewState({ value: input.value, chosen, automatic });
        if (state.kind === 'loading') {
            loadAutomatic();
        }
        preview.replaceChildren();

        const row = element('div', 'masilia-seo-image-meta__row');
        if (state.kind === 'chosen' || state.kind === 'automatic') {
            row.append(picture(state.view.url, state.view.name));
        } else if (state.kind === 'manual') {
            row.append(picture(state.url, ''));
        }
        row.append(caption(state));
        preview.append(row);

        const actions = element('div', 'masilia-seo-image-meta__actions');
        const hasValue = state.kind === 'chosen' || state.kind === 'manual';
        actions.append(button(hasValue ? labels.change : labels.choose, open, true));
        if (hasValue) {
            actions.append(button(labels.remove, remove));
        }
        preview.append(actions);
        if (message !== '') {
            preview.append(element('div', 'masilia-seo-image-meta__message', message));
        }
    }

    // The input holds the address that is sent: it is drawn by the picker, so it is hidden once the picker works.
    input.hidden = true;
    // A hidden control that is `required` and empty would block the submit of the form with no way to focus it.
    input.required = false;
    input.addEventListener('input', () => {
        if (chosen !== null && chosen.url !== input.value.trim()) {
            chosen = null;
        }
    });
    render();
}

/** The icon of a meta (`icon:` of its configuration, an id of the Ibexa set) in front of its label: Ibexa prints the label itself. */
function decorateLabels(scope: ParentNode): void {
    // An icon of the sprite of the Ibexa set (not of a third-party sprite): its address gives the one of the others.
    const use = document.querySelector('svg.ibexa-icon use[*|href*="all-icons.svg"]');
    const sample = use?.getAttribute('xlink:href') ?? use?.getAttribute('href');
    scope.querySelectorAll<HTMLElement>('label[data-masilia-icon]').forEach((label) => {
        const href = iconHref(sample, label.dataset.masiliaIcon ?? '');
        if (href === null || label.querySelector('.masilia-seo-meta-label__icon') !== null) {
            return;
        }
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'ibexa-icon ibexa-icon--small masilia-seo-meta-label__icon');
        const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        use.setAttribute('href', href);
        use.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', href);
        svg.append(use);
        label.prepend(svg);
    });
}

function enhanceAll(scope: ParentNode = document): void {
    scope.querySelectorAll<HTMLElement>(SELECTOR).forEach(enhance);
    decorateLabels(scope);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => enhanceAll());
} else {
    enhanceAll();
}
