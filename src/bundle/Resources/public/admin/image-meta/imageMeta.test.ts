import assert from 'node:assert/strict';
import { test } from 'node:test';

import { contentId, hasSocialProportions, iconHref, previewState, sizeText, withQuery } from './imageMeta';
import type { ImageView } from './imageMeta';

const view = (over: Partial<ImageView> = {}): ImageView => ({ url: '/var/a.jpg', name: 'A', width: 1200, height: 630, source: 'own', ...over });

test('an address that is the last choice is shown as chosen', () => {
    const chosen = view();
    assert.deepEqual(previewState({ value: '/var/a.jpg', chosen, automatic: undefined }), { kind: 'chosen', view: chosen });
});

test('an address nobody chose here is shown as typed by hand, and kept', () => {
    assert.deepEqual(previewState({ value: ' /var/b.jpg ', chosen: view(), automatic: null }), { kind: 'manual', url: '/var/b.jpg' });
    assert.deepEqual(previewState({ value: 'https://x.org/c.png', chosen: null, automatic: undefined }), { kind: 'manual', url: 'https://x.org/c.png' });
});

test('an empty field shows the image the page will use, or says there is none, or waits', () => {
    const automatic = view({ source: 'root', url: '/var/home.jpg' });
    assert.deepEqual(previewState({ value: '', chosen: null, automatic }), { kind: 'automatic', view: automatic });
    assert.deepEqual(previewState({ value: '   ', chosen: view(), automatic: null }), { kind: 'none' });
    assert.deepEqual(previewState({ value: '', chosen: null, automatic: undefined }), { kind: 'loading' });
});

test('the id of the edited content is a positive whole number or nothing', () => {
    assert.equal(contentId('42'), 42);
    for (const raw of [undefined, '', '0', '-3', 'abc', '4.2', '007']) {
        assert.equal(contentId(raw), null, String(raw));
    }
});

test('the query leaves out what has no value and encodes the rest', () => {
    assert.equal(withQuery('/seo/api/image-meta/automatic', { editedContentId: 30, meta: 'og:image' }), '/seo/api/image-meta/automatic?editedContentId=30&meta=og%3Aimage');
    assert.equal(withQuery('/seo/api/image-meta/automatic', { editedContentId: null, meta: 'og:image' }), '/seo/api/image-meta/automatic?meta=og%3Aimage');
    assert.equal(withQuery('/a?x=1', { y: 2 }), '/a?x=1&y=2');
    assert.equal(withQuery('/a', { y: null }), '/a');
});

test('the size is written when known, and the proportions of a social card are checked', () => {
    assert.equal(sizeText(view()), '1200 × 630');
    assert.equal(sizeText(view({ width: null })), '');
    assert.equal(hasSocialProportions(view()), true);
    assert.equal(hasSocialProportions(view({ width: 800, height: 800 })), false);
    assert.equal(hasSocialProportions(view({ height: null })), null);
});

test('the address of an icon is the sprite of the admin with the id asked for', () => {
    assert.equal(iconHref('/bundles/x/all-icons.svg#edit', 'facebook'), '/bundles/x/all-icons.svg#facebook');
    assert.equal(iconHref(null, 'facebook'), null);
    assert.equal(iconHref('/no-fragment.svg', 'facebook'), null);
    assert.equal(iconHref('/a.svg#b', 'bad id"><script>'), null);
});
