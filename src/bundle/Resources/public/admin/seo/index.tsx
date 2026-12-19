import React, { StrictMode } from 'react';
import type { ReactNode } from 'react';

const ROOT_ID = 'masilia-seo-root';

interface ReactDomClient {
    createRoot: (container: Element) => { render: (node: ReactNode) => void };
}

/** Ibexa loads the React DOM client API as the global `ReactDOMClient`; `react-dom/client` must not be imported. */
function mount(): void {
    const client = (window as unknown as { ReactDOMClient?: ReactDomClient }).ReactDOMClient;
    const container = document.getElementById(ROOT_ID);
    if (client === undefined || container === null) {
        return;
    }

    client.createRoot(container).render(<StrictMode><div /></StrictMode>);
}

mount();
