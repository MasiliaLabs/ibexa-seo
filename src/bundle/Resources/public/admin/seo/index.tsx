import React, { StrictMode } from 'react';
import type { ReactNode } from 'react';

import { SeoApp } from './SeoApp';
import type { PageConfig } from './types';

const ROOT_ID = 'masilia-seo-root';

interface ReactDomClient {
    createRoot: (container: Element) => { render: (node: ReactNode) => void };
}

/** The addresses the Twig of the page puts on the root element (`data-*`). */
function configFrom(container: HTMLElement): PageConfig {
    const data = container.dataset;

    return {
        withSettings: data.withSettings === '1',
        redirects: data.redirects ?? '',
        check: data.check ?? '',
        sites: data.sites ?? '',
        imports: data.imports ?? '',
        download: data.download ?? '',
        settings: data.settings ?? '',
    };
}

/** Ibexa loads the React DOM client API as the global `ReactDOMClient`; `react-dom/client` must not be imported. */
function mount(): void {
    const client = (window as unknown as { ReactDOMClient?: ReactDomClient }).ReactDOMClient;
    const container = document.getElementById(ROOT_ID);
    if (client === undefined || container === null) {
        return;
    }

    client.createRoot(container).render(<StrictMode><SeoApp config={configFrom(container)} /></StrictMode>);
}

mount();
