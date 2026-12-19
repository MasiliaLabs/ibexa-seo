import assert from 'node:assert/strict';
import { test } from 'node:test';

import { draftFrom, isChanged, parseLinks, parseMetas, splitLines, toSettings } from './settingsDraft';

test('the form shows what a site has set', () => {
    const draft = draftFrom({ google_gatracker: 'G-ABC123', google_anonymizeIp: true, robots: { allow: ['/a'], disallow: ['/b', '/c'] }, default_metas: { description: 'Hello = world' } });

    assert.equal(draft.googleGa, 'G-ABC123');
    assert.equal(draft.anonymizeIp, true);
    assert.equal(draft.robotsDisallow, '/b\n/c');
    assert.equal(draft.metas, 'description=Hello = world');
});

test('a site that sets nothing gives an empty form and a save that forgets every key', () => {
    const settings = toSettings(draftFrom({}), {});

    assert.deepEqual(settings, { google_gatracker: null, google_anonymizeIp: null, google_verification: null, bing_verification: null, robots: null, default_metas: null, default_links: null });
});

test('the robots keep the crawler rules and the sitemaps of the site', () => {
    const current = { robots: { allow: [], disallow: ['/x'], rules: [{ user_agents: ['GPTBot'], disallow: ['/'] }], sitemap: [{ url: 'https://e.org/s.xml' }] } };
    const draft = { ...draftFrom(current), robotsDisallow: '/x\n /y \n\n' };

    assert.deepEqual(toSettings(draft, current).robots, { rules: current.robots.rules, sitemap: current.robots.sitemap, allow: [], disallow: ['/x', '/y'] });
});

test('emptying the paths forgets the robots when nothing else is kept', () => {
    const current = { robots: { allow: ['/a'], disallow: [] } };

    assert.equal(toSettings({ ...draftFrom(current), robotsAllow: '' }, current).robots, null);
});

test('metas are read line by line and bad lines are reported', () => {
    assert.deepEqual(parseMetas('description=A\n\nbad line\n=x\nkeywords= a = b '), { metas: { description: 'A', keywords: 'a = b' }, invalid: ['bad line', '=x'] });
    assert.deepEqual(splitLines('  a \r\n\r\n b'), ['a', 'b']);
});

test('a change is seen', () => {
    const draft = draftFrom({});

    assert.equal(isChanged(draft, { ...draft }), false);
    assert.equal(isChanged(draft, { ...draft, googleGa: 'G-1' }), true);
});

test('the links are a JSON object, read back as the form shows it', () => {
    const links = { Index: { href: { location_id: 2 }, title: 'Home' } };
    const draft = draftFrom({ default_links: links });

    assert.deepEqual(parseLinks(draft.links), { links, invalid: false });
    assert.deepEqual(toSettings(draft, {}).default_links, links);
    assert.deepEqual(parseLinks('  '), { links: null, invalid: false });
    assert.equal(parseLinks('{nope').invalid, true);
    assert.equal(parseLinks('[1]').invalid, true);
});
