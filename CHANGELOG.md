# Changelog

All notable changes to `masilia/ibexa-seo` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/) (before 1.0, a minor version may contain breaking changes).

## [Unreleased]

### Changed
- Fork of [Novactive/NovaeZSEOBundle](https://github.com/Novactive/NovaeZSEOBundle) (v8.0.2, MIT) rebuilt on the layout of the Masilia packages: `src/bundle`, `src/lib`, `src/contracts`.
- **Namespaces** (breaking for code that extends the classes): `Novactive\Bundle\eZSEOBundle\Core\…` is now `Masilia\Lib\IbexaSeo\…`, the two interfaces (`CustomFallbackInterface`, `SeoMetadataFieldTypeInterface`) are in `Masilia\Contracts\IbexaSeo\…`, and the rest is in `Masilia\Bundle\IbexaSeo\…`. The bundle class is `MasiliaIbexaSeoBundle`, the Twig namespace `@MasiliaIbexaSeo`.
- Unchanged on purpose, so that a site keeps working: the configuration key `nova_ezseo`, the field type `novaseometas`, the table `novaseo_meta`, the routes and the Twig filters.
- `composer.json`: `masilia/ibexa-seo` (it `replace`s `novactive/ezseobundle`), explicit requirements.
- The upstream workflows that closed every issue and pull request (subtree split) are removed; CI and release follow `masilia/ibexa-dev-tools`.

### Added
- The configuration key is now **`masilia_ibexa_seo:`** (siteaccess-aware, same options). The `nova_ezseo:` key of novactive/ezseobundle still works, is merged below the new key and is deprecated (removed in 1.0). The parameters are `masilia_ibexa_seo.<scope>.*`.
- The field type is also registered as **`masilia_seo_metas`** (same value, same table `novaseo_meta`, same form and templates). `novaseometas` keeps working for the existing content types; it goes away in 1.0, with a command that moves the field definitions.
- Twig: the global `masilia_seo` (the global `nova_ezseo` stays as an alias).

### Changed
- The routes of `robots.txt`, `google{key}.html` and `BingSiteAuth.xml` have explicit names (`masilia_seo_robots`, `masilia_seo_google_verification`, `masilia_seo_bing_verification`): the generated names followed the namespace of the controller.

### Fixed
- **Sitemap images**: `display_images_in_sitemap` never produced an image (it looked for the field type `ezimage`). It now reads `ibexa_image` and the image of the asset of `ibexa_image_asset`, gives absolute addresses, and writes `<image:image>` after `<loc>` and `<lastmod>`.
- Addresses in the sitemap are escaped (an `&` in a URL made the entry invalid).
- The sitemap index no longer says that every page changed today: its entries have no `<lastmod>`.
- **Root fallback**: a meta that stays empty takes the value of the root content of the site (title, description, images); it was never run, because the code waited for a custom fallback service that is always there. The canonical address and `robots` are never inherited.
- The verification keys of Google and Bing are off by default: `/google1234567890.html` was served on every site, and an unset Bing key was served as `~`.
- The storage of the metas uses the DBAL 3.10 / 4 API (`executeQuery()`, `fetchAllAssociative()`): `FetchMode` is removed in DBAL 4.
- Redirections: the third argument of `URLWildcardService::create()` is the explicit boolean `forward` (it was a string that PHP coerced); `MetasStorage::deleteFieldData()` returns the `bool` of the Ibexa contract.
- `Meta::attribute()` could raise a `TypeError` for `required`.

### Added (tools)
- Migration `Version20261218000000`: creates `novaseo_meta` and `novaseo_redirect_import_history` when they do not exist (a project that ran novactive/ezseobundle has them, they are left as they are).
- `masilia:seo:check [--fix]`: missing tables, rows of metas whose field is gone (`--fix` deletes them), patterns that name no field of the content type, content types still on the old field type.
- Tests (PHPUnit, 37): `robots.txt` and the verification files, the sitemap (escaping, order of the elements, images), the query of the sitemap, the root fallback, patterns, storage on SQLite, the check, the configuration alias.

### Added
- Assistant capabilities (loaded only with `masilia/ibexa-ai`): `seo.check` and `seo.redirect.list` (read), `seo.redirect.add` (write) and `seo.redirect.remove` (destructive), with the policy `novaseobundle.redirects` (`add`, `remove`) and the checks of the admin page (source and destination are addresses, not the same, and the destination is not already a source); and, with `masilia/ibexa-sites` too, `seo.settings.get`, `seo.settings.set` (write, with an approval preview) and `seo.settings.reset` (destructive) on the per-site settings. They need `masilia_seo/view` or `/manage` on the site: a site the roles do not allow is answered like one that does not exist.
- Skill `skills/masilia-ibexa-seo/SKILL.md`.

### Added (per-site settings, in progress)
- Table `masilia_seo_site_settings` (migration `Version20261219000000`, entity `SiteSettingsRecord`) for the SEO settings of each site of `masilia/ibexa-sites`; `masilia:seo:check` reports it when missing. Contract `Settings\SiteSettings` and the list of keys `Settings\SettingKey`. `DoctrineSiteSettings` stores and `SettingsResolver` reads them (the site's value, then the YAML; a robots of the site replaces the YAML one as a whole). Values are validated (a verification key is `[A-Za-z0-9_-]`, a tracker is a `G-…` id, a robots rule is one line, a sitemap is an http(s) URL or a route). `robots.txt`, the Google and Bing verification files and the Twig globals (`masilia_seo.google_gatracker`, `google_anonymizeIp`, `default_metas`, `default_links`) read them through `Settings\SettingsReader`; without a current site, or before the migration has run, the YAML applies as before. Note: the `robots_disallow` of the YAML (deprecated) is still added to a site's own robots.

### Added (moving the settings of a site)
- `masilia:seo:export <site> [file]` writes the per-site settings as JSON (format `masilia-seo-site-settings`, version 1); `masilia:seo:import <file> [--site=<id>] [--merge] [--dry-run]` reads it. Everything is validated before anything is written; by default what the file does not mention is forgotten, so the site ends up as the file says (`--merge` keeps it). `SiteSettings::validate()` checks values without writing. Needs `masilia/ibexa-sites`.

### Added (Kaliop)
- The step `type: seo` of the Kaliop migrations (`mode: update` with `site` and `settings`, `mode: reset` with `site` and an optional `key`), when `mrk-te/ibexa-migration-bundle2` and `masilia/ibexa-sites` are installed. A value that is not valid fails the migration and writes nothing; references `site` and `root_location_id` can be set.

### Changed (the SEO admin page)
- The admin has one item **SEO** (`/seo`, route `masilia_seo_page`) instead of three; it shows for `novaseobundle.redirects/view` or `masilia_seo/view`. The routes of the old pages (`novaseo_redirect_list`, `novactive_platform_admin_ui.import-redirect-url`, `…history-import-redirect-url`) stay and redirect to it; `…download-log-redirect-url` still serves the log of an import.
- **Breaking:** the Twig templates `@MasiliaIbexaSeo/platform_admin/*` and `commun/paginator.html.twig`, the form types `RedirectType`, `DeleteUrlType` and `ImportUrlsType`, and the Platform UI scripts, templates and the Font Awesome files (`public/js`, `public/templates`, `public/font`, `public/css/style.css`) are removed. A project that overrides or includes them must stop. `RedirectController` no longer has the `list`, `import` and `history` pages, only redirections to the new one.

### Added (layout of masilia/ibexa-blocks)
- With `masilia/ibexa-blocks` (a release that has `Masilia\Contracts\IbexaBlocks\SeoHead`), the layout gets the SEO head of this package through `masilia_seo_head()`: the metas of the page that is shown (the one of the request, not the content of the layout of the site).

### Security
- The admin page, its JSON API and the old redirect pages answer only on the siteaccesses of the admin group (`siteaccess_group_whitelist`); `robots.txt`, the sitemaps and the verification files stay on every siteaccess. The writes of `/seo/api/*` need the CSRF token of the admin (`X-CSRF-Token`).

### Added (JSON API of the SEO admin page)
- `GET|POST /seo/api/redirects`, `DELETE /seo/api/redirects/{id}` (rights `novaseobundle.redirects` view, add, remove), `GET /seo/api/check`, and with `masilia/ibexa-sites` `GET /seo/api/sites`, `GET|PUT /seo/api/settings/{site}`, `DELETE /seo/api/settings/{site}[/{key}]` (`masilia_seo` view or manage; a site that the roles do not allow answers 404 like an unknown one). Invalid values answer 422 with the problem of each field. `POST /seo/api/redirects/import` (multipart, field `file`) and `GET /seo/api/redirects/imports` (right `novaseobundle.redirects/import`). The page `/seo` (React, `masilia/ibexa-admin-kit`) has the tabs Site settings, Redirections, Import and Check. `RedirectRules` gives the checks of a redirection to the page and to the assistant.

### Fixed (found by the CI)
- Declares `ibexa/content-forms` `^5.0.1` (the form mapper calls `FieldData::getFieldDefinition()`, which 5.0.0 does not have); the loop that lists the content types in the command no longer reuses the variable of the loop that edits them.

### Added (permissions)
- Policy `masilia_seo` with the functions `view` and `manage` (`manage` includes `view`), limited to some sites with the limitation **Site** of `masilia/ibexa-sites` 1.1 (a role without it reaches every site). Without `masilia/ibexa-sites` the policy exists without the limitation. `Masilia\Contracts\IbexaSeo\Access\SitePermissions::can()` answers it for a site. Requires `masilia/ibexa-sites` `^1.1` when installed (`conflict` with older versions). Nothing uses the policy yet: the admin page (2.1) and the write capabilities will.

### Changed (tracking)
- The Google Analytics tag is Google Analytics 4 only (`G-XXXXXXXXXX`); the Universal Analytics script is gone. With `masilia/ibexa-consent` installed, the tag goes through `masilia_consent_script('ga4')` and waits for the visitor's acceptance. An id that is not a GA4 id is never printed (an HTML comment says why). `masilia_seo.analytics` (`id`, `valid`, `consent`) is available to the templates.

### Changed (code layout)
- **Contracts** for what the bundle takes from the library: `MetaResolver`, `FieldType\MetadataFormMapper`, `Sitemap\SitemapQueryFactory`, `Install\FieldInstaller` and `ContentTypeFinder`, `Redirect\RedirectImporter`, `Check\Checker`. `Meta` and the field value moved to `Masilia\Contracts\IbexaSeo\Meta` and `Masilia\Contracts\IbexaSeo\FieldType\Value` (breaking for code that imports them from `Masilia\Lib\IbexaSeo`).
- The form mapper of the field type is in the bundle (`Masilia\Bundle\IbexaSeo\FieldType\FormMapper`), the entity of the import history in `Masilia\Lib\IbexaSeo\Entity` (mapped by directory; the table does not change).
- The extension of the bundle extends `Symfony\Component\DependencyInjection\Extension\Extension` (the one of HttpKernel is internal); the import of redirections uses `IOServiceInterface`.
- `CustomFallbackPass` reads every configuration file, not only the first one: a `custom_fallback_service` set in a later file (or next to a `nova_ezseo:` file) was ignored.

### Known
- PHPStan (level 5) reports nothing, without a baseline. Two exceptions are written down in `phpstan.neon.dist`, with the reason: `MetaNameSchema` builds on internal classes of the Ibexa name schema, and the field type converter builds `FieldSettings`.
