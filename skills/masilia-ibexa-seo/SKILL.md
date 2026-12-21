---
name: masilia-ibexa-seo
description: Install, configure and troubleshoot the SEO of Ibexa 5 sites with masilia/ibexa-seo (fork of novactive/ezseobundle - metas field type, title/description/canonical/robots, sitemap.xml, robots.txt, Google/Bing verification files, URL redirections, Google Analytics 4 through the consent). Use whenever the user talks about SEO, meta tags, the novaseometas / masilia_seo_metas field, sitemap or robots.txt, redirections or URL wildcards, a Search Console verification file, Google Analytics on the front, `masilia:seo:check`, the assistant's `seo.*` capabilities, the `nova_ezseo:` config, or masilia/ibexa-seo / novactive/ezseobundle, even without the package name.
---

# masilia/ibexa-seo

SEO of the front sites: a **metas field** on the content types (title, description, canonical, robots… with patterns such as `<title|name>`), `/sitemap.xml`, `/robots.txt`, verification files for Google and Bing, an admin page for **redirections** (URL wildcards), and the Google Analytics 4 tag. It replaces `novactive/ezseobundle` (`replace` in composer: nothing else to remove).

## Install
`composer require masilia/ibexa-seo`; enable `MasiliaIbexaSeoBundle`; import its routes; `doctrine:migrations:migrate` (tables `novaseo_meta`, `novaseo_redirect_import_history`: **unchanged names**, an existing site keeps its data). Then `masilia:seo:check`. Inside DDEV prefix with `ddev exec`.

## Config
Key `masilia_ibexa_seo:` (per siteaccess). The old `nova_ezseo:` key still works and is merged **under** the new one (deprecated). Parameters: `masilia_ibexa_seo.<siteaccess>.*`. Each scope (`default`, a group, a siteaccess) holds only what it changes: a scalar replaces, `fieldtype_metas`/`sitemap_*`/`robots` are merged one level down (properties of a meta, items of a list added), `default_metas`/`default_links` key by key, `robots_disallow` items added. A site group of the registry (`ibexa-sites`) must be declared in `ibexa.siteaccess.groups` (even empty) to be read from YAML. Main settings: `fieldtype_metas_identifier`, `fieldtype_metas` (the metas and their default patterns), `default_metas`, `default_links`, `robots` (sitemap/allow/disallow/rules), `google_gatracker`, `google_verification`, `bing_verification`, `limit_to_rootlocation`, `display_images_in_sitemap`, `sitemap_excludes`, `sitemap_includes`, `custom_fallback_service`.
Image metas have a picker in the content edit form (media library + preview + the automatic image when empty) when their `fieldtype_metas` entry says `type: image` (the defaults do it for `og:image` and `twitter:image`; a project that redefines them must write it, like `type: select` for the robots). `icon:` is the id of an Ibexa icon (`facebook`, `twitter`, `image`, `link`, `tags`, `robot`, `book`) drawn before the label. Scripts are in the content edit entries (`assets:install` + `ibexa:encore:compile` after an update).

- Field type identifiers: `novaseometas` (kept) and `masilia_seo_metas` (same behaviour). Add the field to a content type in the admin, or with `nova_ezseo:addnovaseometasfieldtype` (kept name). To move existing content types from the old identifier to the new one: `masilia:seo:migrate-field-type` (counts only; `--force` writes, `--reverse` goes back; back up first, clear `cache:clear` and the persistence pool + `cache.app` after, and update first `masilia/ibexa-blocks` ≥ 0.16.1, `masilia/ibexa-ai` ≥ 3.3.0 and `masilia/ibexa-ai-editor` ≥ 1.1.0, which know both identifiers; keep `novaseometas` with older ones), or the Kaliop step `type: seo` with `mode: migrate_field_type`.
- Twig: the globals are `masilia_seo` (and `nova_ezseo`, same content). The head is built by `@MasiliaIbexaSeo/seometas_head.html.twig`. A page without its own metas takes them from the **root content** of the site, except `canonical` and `robots`, which are never inherited.
- Verification files: set `google_verification` (the file name, e.g. `google1234abcd.html`) or `bing_verification`; routes `masilia_seo_google_verification` and `masilia_seo_bing_verification`.

## Google Analytics
Only **GA4** ids (`G-XXXXXXXXXX`). Universal Analytics (`UA-…`) is gone: such an id prints nothing, only an HTML comment. Printed in `prod` only. With `masilia/ibexa-consent` installed, the tag is printed through `masilia_consent_script('ga4')` and waits for the visitor (declare the service **ga4** in the Cookie manager of the site); otherwise the plain tag is printed. Templates read `masilia_seo.analytics` (`id`, `valid`, `consent`).

## In the layout of masilia/ibexa-blocks
From the release of `masilia/ibexa-blocks` that has the `SeoHead` contract (0.16), its layout prints the SEO head of this package (`{{ masilia_seo_head(content) }}` in the `seo_metas` block): nothing to include in a theme. Before that release the layout included a template of the old bundle that no longer exists, so the metas were silently missing: update blocks to get them.

## Redirections
Admin > SEO (`/seo`, a React page of `masilia/ibexa-admin-kit`; tabs: Site settings with `masilia/ibexa-sites`, Redirections, Import, Check; its JSON API is under `/seo/api`): add, remove and import a text file of `source;destination` lines (policy `novaseobundle.redirects`: `view`, `add`, `remove`, `import`). Type "redirect" (forward) sends the visitor; "rewrite" serves the destination under the source address.

## Per-site settings and permissions
Per site of the `masilia/ibexa-sites` registry, stored in `masilia_seo_site_settings` (run `doctrine:migrations:migrate`): `robots`, `google_verification`, `bing_verification`, `google_gatracker`, `google_anonymizeIp`, `default_metas`, `default_links`. **The site's value wins over the YAML** (a robots of the site replaces the YAML one as a whole); a key the site did not set, no current site, or a missing table means the YAML applies. Values are validated (a verification key is `[A-Za-z0-9_-]`, a tracker a `G-…` id, a robots rule one line). `sitemap_excludes`/`sitemap_includes` stay in the YAML. The settings are edited on the SEO page (`/seo`, tab Site settings), by the assistant, by `masilia:seo:export|import` or by the Kaliop step `seo`.
Policy `masilia_seo` (`view`, `manage` which includes `view`), limited to sites with the limitation **Site** of `masilia/ibexa-sites` 1.1 (shared with the cookie consent); no limitation = every site.

## Move the settings of a site between environments
`masilia:seo:export <site> [file]` then `masilia:seo:import <file> [--site=<id>] [--merge] [--dry-run]`. The file is JSON (`format: masilia-seo-site-settings`, `version: 1`, `site`, `settings`). The import checks every value first and writes nothing if one is invalid; without `--merge` the keys the file does not mention are forgotten. An id of Google Analytics or a verification key may differ between environments: check them after an import (`--dry-run` shows what would change).

## Kaliop step
With `mrk-te/ibexa-migration-bundle2` and `masilia/ibexa-sites`:
```yaml
-
    type: seo
    mode: update            # or reset (optional `key`; without it every setting of the site is forgotten)
    site: imal              # identifier in the registry of sites
    settings:
        google_gatracker: G-ABC123XYZ
        google_verification: abc123
        robots: { disallow: ['/private'], rules: [{ user_agents: [GPTBot], disallow: ['/'] }] }
        bing_verification: ~   # a null value forgets the key
```
The settings are validated like everywhere else; an invalid value fails the migration and nothing is written.

## Check
`masilia:seo:check [--fix]`: missing tables, orphan rows (`--fix` deletes them), content types with a metas field and the patterns of their metas. Exit code is not 0 on an error. The assistant has the same check read only: `seo.check`.

## Assistant (needs masilia/ibexa-ai)
`seo.check` (read) and `seo.redirect.list` (read, optional `search`, max 200 items; needs `novaseobundle.redirects/view`). With `masilia/ibexa-sites` also installed: `seo.settings.get` (read, `masilia_seo/view`), `seo.settings.set` (write: `site` + `values`, an object of setting => value; null or empty forgets the key; nothing is written if one value is invalid) and `seo.settings.reset` (destructive: one `key` or all). A site that the roles do not allow answers like an unknown one. `seo.redirect.add` (`source` starting with `/`, `destination` `/…` or `https://…`, `type` redirect|rewrite; needs `novaseobundle.redirects/add`) and `seo.redirect.remove` (`id`, destructive; needs `/remove`). Editing the metas of a content is **not** a capability yet.

## Troubleshooting
- 500 or "Missing tables": run the migration, then `masilia:seo:check`.
- Metas of a page empty: the field is not on its content type (`masilia:seo:check` lists the types that have it) or its patterns refer to a field that does not exist.
- A sitemap without a content you expect: `sitemap_excludes` and `sitemap_includes` are **both** applied (the include does not override an exclude, despite the comment in the settings).
- GA tag missing: not `prod`, not a `G-` id, or the service **ga4** is not accepted by the visitor (consent).
- Search Console file 404: `google_verification` is empty for this siteaccess.
