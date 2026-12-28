# Changelog

All notable changes to `masilia/ibexa-seo` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/) (before 1.0, a minor version may contain breaking changes).

## [Unreleased]

## [0.6.4] - 2026-12-28

### Fixed
- A page, a template or a command that renders Twig without a database (the build of a Docker image, `bazinga:js-translation:dump`) no longer fails with `Connection refused`: the settings of the current site are read when Twig starts, and a connection that cannot be made now means "no site, the YAML configuration applies", the same answer as a table that does not exist yet. An empty answer given for lack of a connection is not remembered, so the settings are read again as soon as the database answers.

## [0.6.3] - 2026-12-21

### Fixed
- `checkValueType()` of the field type has the signature of the method of Ibexa it overrides (no return type): 0.6.2 added `: void`, which the compatibility check of the release reported.

## [0.6.2] - 2026-12-21

0.6.1 was tagged by mistake before this fix was merged: it is identical to 0.6.0. Use 0.6.2.

### Fixed
- Saving or validating a content with a `novaseometas` / `masilia_seo_metas` field failed with "Argument '$value' is invalid: value must be of type 'Masilia\Lib\IbexaSeo\FieldType\Metas\Value'". Ibexa looks for the value class in the namespace of the field type, and it has been a contract since 0.1.0; the type now checks the contract. Affects every version from 0.1.0 to 0.6.0.

## [0.6.0] - 2026-12-21

### Changed
- **Breaking:** the `default` scope of a project is now merged into the defaults of the package one level down, as a group or a siteaccess is merged into `default`, for `fieldtype_metas`, `sitemap_excludes`, `sitemap_includes` and `robots`. A project that writes `og:image: {label: X}` keeps the `type` and the `icon` of the package; the lists (`contentTypeIdentifiers`, `allow`, `disallow`...) are added to those of the package instead of replacing them (the package excludes the type `image` from the sitemap: a project that wrote `contentTypeIdentifiers: [page]` now excludes both). See UPGRADE.md.
- A scope (default, a group or a siteaccess) holds only what it changes: `fieldtype_metas` and `default_metas` are no longer required in every `system.<scope>` block, nor `label` in every meta.

### Fixed
- A scope that sets one option no longer resets the others to `~` for its siteaccesses (a group that set only `google_verification` removed the tracker of `default`).

### Added
- `custom_fallback_service` can be set per scope (group or siteaccess); the service of the current siteaccess is used, else the one of `default`.

## [0.5.0] - 2026-12-20

### Changed
- **Breaking:** the image picker is declared by `type: image`, no longer found by the name of the meta (as `type: select` makes the robots a select). The defaults of the package declare it on `og:image` and `twitter:image`; a project that redefines these entries (`fieldtype_metas` replaces the defaults) must write `type: image` on them. `Masilia\Contracts\IbexaSeo\Image\ImageMeta::isImageName()` is removed. The image API answers only for the metas declared `type: image`. See UPGRADE.md.
- The image picker no longer writes "No image: nothing will be shared" when the field is empty and no automatic image exists.

### Added
- **Icons of the Ibexa set in front of the label of each meta** in the content edit form: `icon:` of a meta in `fieldtype_metas` is now the id of an icon of the Ibexa set (`facebook`, `twitter`, `image`, `link`, `tags`, `robot`, `book`...). The Font Awesome names of the Novactive bundle (`facebook-official`, `twitter-square`) are still accepted and translated. `type: image` is an accepted meta type.

### Fixed
- The picker of the image metas never appeared in 0.4.0: the configuration tree gave every meta `type: text` by default (and refused `image`). A meta has no type unless the project writes one.
- The SEO page showed the untranslated key `ids.toggle.label.off` beside the *Anonymize IP addresses* switch: it now says On / Off (Activé / Désactivé in French).

## [0.4.0] - 2026-12-20

### Added
- `ImageMetaResolver::forContent()` takes the edited content id as a third optional argument.
- **The image metas of the content edit form have a picker**: `og:image`, `twitter:image` (and any meta named `image` or ending with `:image`, unless its `type` is written in the configuration) show the image instead of a text input to paste an address into. *Choose an image* opens the media library of the admin (its Universal Discovery Widget, images only), shows the thumbnail, the name and the size, warns when the proportions are not those of a social card (1200 × 630 recommended), and *Remove* empties the field. When the field is empty, the preview shows the image the page will use, marked *Automatic* (nothing is written when there is none): the one of the content being edited (the pattern of the meta), then the one of the root of the front site the content belongs to (what is saved on the root for this meta, then its pattern, as the page does). The stored value does not change (the address of the `social_network_image` variation), and an address typed before stays valid: it is shown with *Change* and *Remove*.

  Known limits: the *Automatic* preview reads the saved version of the content (not the unsaved form), in the main language of the admin siteaccess, and has no size; the per-content-type configuration of a meta is not considered. The address saved when an image is chosen is written with the host of the front site the content belongs to (needs `masilia/ibexa-sites`; without it, or for a content that does not exist yet, it is the address the admin builds, with the admin host).
- `GET /seo/api/image-meta` and `GET /seo/api/image-meta/automatic` (the right to edit content; 404 for a content the user cannot read or that has no image), the contracts `Masilia\Contracts\IbexaSeo\Image\ImageMetaResolver`, `ImageMetaView` and `ImageMeta`, and the meta type `image` (`fieldtype_metas.<name>.type: image`, or `type: text` to keep a text input).
- Messages in the domain `masilia_ibexa_seo` (`image_meta.*`), in English and French.

## [0.3.0] - 2026-12-20

### Added
- `masilia:seo:migrate-field-type [--force] [--reverse]`: moves the SEO metas from the field type `novaseometas` to `masilia_seo_metas`, in the field definitions of the content types (drafts included) and in the values of the contents, in one transaction. It only counts what it would change unless `--force` is given; `--reverse` goes back. Run it after a backup, then clear the caches (`cache:clear` and `cache:pool:clear` on the persistence pool, `CACHE_POOL`, and on `cache.app`). The two identifiers keep the same table, so the stored metas do not move; the old identifier is removed in 1.0.
- **Before `--force` on a project, update what reads the field type**: `masilia/ibexa-blocks` ≥ 0.16.1 (the field renderers ignore both identifiers: with an older one a field of the new type is an error on every page in debug and a log line in prod, unless `fields.ignored_types` lists it), `masilia/ibexa-ai` ≥ 3.3.0 and `masilia/ibexa-ai-editor` ≥ 1.1.0 (the assistant and the AI help write the metas of both identifiers). With an older version of one of them, keep `novaseometas` for now. The models `page` and `home_page` of ibexa-blocks stay on `novaseometas` on purpose: `model:install` only adds missing fields, so a project already moved is left alone.
- `--reverse` is not the exact inverse: it moves every field of the type `masilia_seo_metas`, including those created with it from the start.
- The same as a Kaliop step: `type: seo`, `mode: migrate_field_type` (and `reverse: true`, a real boolean: a quoted or numeric value is refused). Unlike `update` and `reset`, it does not need `masilia/ibexa-sites`: the step is now loaded whenever the migration bundle is installed (its site modes say they need `masilia/ibexa-sites` when it is missing).
- Contract `Masilia\Contracts\IbexaSeo\Install\FieldTypeMover` (`pending()`, `move()`) and `MovedRows`.

### Fixed
- The edit form of the field under the new identifier `masilia_seo_metas` hid its legend only for `novaseometas` (the style listed one class): both classes are now covered. The stylesheet itself was not loaded either: its link pointed to `/bundles/novaezseo/` (the folder of the old bundle) and now points to `/bundles/masiliaibexaseo/`, where `assets:install` puts it (run `assets:install` after the update).

### Changed
- `masilia:seo:check` and the Check tab of the SEO page name this command in the note about a content type that is still on `novaseometas`.

## [0.2.1] - 2026-12-20

### Fixed
- The SEO metas of the content edit form showed each label twice (the entry of the collection and the field inside it). Each meta now has one label, the configured one (`fieldtype_metas.<name>.label`, e.g. "Facebook - Title"), with the technical name as the fallback; the inline `font-weight` style of the label is gone. The names of the form fields and the stored values do not change.

## [0.2.0] - 2026-12-20

### Changed
- The Import tab of the SEO page uses the `FileField` of `masilia/ibexa-admin-kit` (the admin's drop area: drag and drop or "Upload file", the chosen file with its size, a button to remove it) instead of the browser's bare file input; a file that is not `.txt` or `.csv` is refused with a message. Requires `masilia/ibexa-admin-kit` `^1.2` (it was `^1.0`).

## [0.1.1] - 2026-12-20

### Security
- `GET /seo/api/sites` answered 200 with an empty list to a visitor who was not signed in: it had no check of its own, only the per-site one. It now answers 403 without the policy `masilia_seo/view` (like `/seo/api/check`). Nothing about the sites was exposed (the list was empty, only the fixed list of setting keys was returned).

## [0.1.0] - 2026-12-20

First release of the Masilia fork of [Novactive/NovaeZSEOBundle](https://github.com/Novactive/NovaeZSEOBundle) (v8.0.2, MIT), rebuilt on the layout of the Masilia packages (`src/bundle`, `src/lib`, `src/contracts`) for Ibexa 5. It `replace`s `novactive/ezseobundle`; the moving path is in [UPGRADE.md](UPGRADE.md).

### Added
- **Per-site settings** (with `masilia/ibexa-sites`): robots, Google and Bing verification keys, Google Analytics 4 id, anonymised IP, default metas and default links of each site, stored in the table `masilia_seo_site_settings` (migration `Version20261219000000`, entity `SiteSettingsRecord`). The site's value wins over the YAML (a robots of the site replaces the YAML one as a whole, and the `robots_disallow` of the YAML, deprecated, is still added to it); a key the site did not set, no current site, or a table that is not migrated yet means the YAML applies as before. Values are validated (a verification key is `[A-Za-z0-9_-]`, a tracker a `G-…` id, a robots rule one line, a sitemap an http(s) URL or a route). Contracts `Settings\SiteSettings`, `SettingKey` and `SettingsReader`; `SiteSettings::validate()` checks values without writing.
- **Admin page SEO** (`/seo`, route `masilia_seo_page`, React on `masilia/ibexa-admin-kit`): tabs Site settings (with `masilia/ibexa-sites`), Redirections, Import and Check. One menu item **SEO**, shown for `novaseobundle.redirects/view` or `masilia_seo/view`. Its JSON API: `GET|POST /seo/api/redirects`, `DELETE /seo/api/redirects/{id}`, `POST /seo/api/redirects/import` (multipart, field `file`), `GET /seo/api/redirects/imports`, `GET /seo/api/check` (needs `novaseobundle.redirects/view` or `masilia_seo/view`), and with `masilia/ibexa-sites` `GET /seo/api/sites`, `GET|PUT /seo/api/settings/{site}`, `DELETE /seo/api/settings/{site}[/{key}]`. Invalid values answer 422 with the problem of each field; a site that the roles do not allow answers 404 like an unknown one. `RedirectRules` gives the checks of a redirection to the page and to the assistant.
- **Permissions**: policy `masilia_seo` (`view`, `manage` which includes `view`), limited to some sites with the limitation **Site** of `masilia/ibexa-sites` ^1.1 (a role without it reaches every site; without ibexa-sites the policy exists without the limitation). `Access\SitePermissions::can()` answers it for a site.
- **Assistant capabilities** (with `masilia/ibexa-ai`): `seo.check` and `seo.redirect.list` (read), `seo.redirect.add` (write) and `seo.redirect.remove` (destructive), with the policy `novaseobundle.redirects` and the checks of the admin page; and, with `masilia/ibexa-sites` too, `seo.settings.get`, `seo.settings.set` (write, with an approval preview) and `seo.settings.reset` (destructive), which need `masilia_seo/view` or `/manage` on the site.
- **Moving the settings of a site**: `masilia:seo:export <site> [file]` (JSON, format `masilia-seo-site-settings` version 1) and `masilia:seo:import <file> [--site=<id>] [--merge] [--dry-run]`: everything is validated before anything is written; by default what the file does not mention is forgotten (`--merge` keeps it). The Kaliop step `type: seo` (`mode: update` or `reset`), with `mrk-te/ibexa-migration-bundle2`.
- **SEO head of the layout of `masilia/ibexa-blocks`** (a release that has `Masilia\Contracts\IbexaBlocks\SeoHead`, 0.16): the layout gets the metas of the page that is shown (the one of the request, not the content of the layout of the site) through `masilia_seo_head()`.
- `masilia:seo:check [--fix]`: missing tables, rows of metas whose field is gone (`--fix` deletes them), patterns that name no field of the content type, content types still on the old field type. Migration `Version20261218000000` creates `novaseo_meta` and `novaseo_redirect_import_history` when they do not exist.
- The configuration key **`masilia_ibexa_seo:`** (siteaccess-aware, same options; parameters `masilia_ibexa_seo.<scope>.*`), the field type alias **`masilia_seo_metas`** (same value, same table) and the Twig global `masilia_seo`. The old key `nova_ezseo:`, the field type `novaseometas` and the global `nova_ezseo` keep working and are deprecated (removed in 1.0; a command will move the field definitions).
- Skill `skills/masilia-ibexa-seo/SKILL.md`. Tests: PHPUnit (142), and Node tests of the logic of the admin page; PHPStan level 5 without a baseline.

### Changed
- **Namespaces** (breaking for code that extends the classes): `Novactive\Bundle\eZSEOBundle\Core\…` is now `Masilia\Lib\IbexaSeo\…`, the interfaces and values the bundle takes from the library are contracts in `Masilia\Contracts\IbexaSeo\…` (`CustomFallbackInterface`, `SeoMetadataFieldTypeInterface`, `Meta`, `FieldType\Value`, `MetaResolver`, `FieldType\MetadataFormMapper`, `Sitemap\SitemapQueryFactory`, `Install\FieldInstaller`, `Install\ContentTypeFinder`, `Redirect\RedirectImporter`, `Check\Checker`), and the rest is in `Masilia\Bundle\IbexaSeo\…`. The bundle class is `MasiliaIbexaSeoBundle`, the Twig namespace `@MasiliaIbexaSeo`.
- Unchanged on purpose, so that a site keeps working: the field type `novaseometas`, the table `novaseo_meta`, the routes and the Twig filters.
- The old redirect pages are gone: the routes `novaseo_redirect_list`, `novactive_platform_admin_ui.import-redirect-url` and `…history-import-redirect-url` stay and redirect to `/seo`, and `…download-log-redirect-url` still serves the log of an import. The Twig templates `@MasiliaIbexaSeo/platform_admin/*` and `commun/paginator.html.twig`, the form types `RedirectType`, `DeleteUrlType` and `ImportUrlsType`, and the Platform UI scripts, templates and Font Awesome files are removed.
- The Google Analytics tag is Google Analytics 4 only (`G-XXXXXXXXXX`); the Universal Analytics script is gone. With `masilia/ibexa-consent` installed it goes through `masilia_consent_script('ga4')` and waits for the visitor's acceptance. An id that is not a GA4 id is never printed (an HTML comment says why). `masilia_seo.analytics` (`id`, `valid`, `consent`) is available to templates.
- The routes of `robots.txt`, `google{key}.html` and `BingSiteAuth.xml` have explicit names (`masilia_seo_robots`, `masilia_seo_google_verification`, `masilia_seo_bing_verification`).
- The form mapper of the field type is in the bundle, the entity of the import history in `Masilia\Lib\IbexaSeo\Entity` (mapped by directory; the table does not change). The extension of the bundle extends `Symfony\Component\DependencyInjection\Extension\Extension`, and the import of redirections uses `IOServiceInterface`.
- `composer.json`: explicit requirements (`ibexa/content-forms` ^5.0.1, `masilia/ibexa-admin-kit` ^1.0), `conflict` with `masilia/ibexa-sites` <1.1. The upstream workflows that closed every issue and pull request are removed; CI and release follow `masilia/ibexa-dev-tools`.

### Fixed
- **Sitemap images**: `display_images_in_sitemap` never produced an image (it looked for the field type `ezimage`). It now reads `ibexa_image` and the image of the asset of `ibexa_image_asset`, gives absolute addresses, and writes `<image:image>` after `<loc>` and `<lastmod>`. Addresses in the sitemap are escaped (an `&` made the entry invalid), and the sitemap index no longer says that every page changed today.
- **Root fallback**: a meta that stays empty takes the value of the root content of the site (title, description, images); it was never run, because the code waited for a custom fallback service that is always there. The canonical address and `robots` are never inherited. `CustomFallbackPass` reads every configuration file, not only the first one.
- The verification keys of Google and Bing are off by default: `/google1234567890.html` was served on every site, and an unset Bing key was served as `~`.
- The storage of the metas uses the DBAL 3.10 / 4 API (`FetchMode` is removed in DBAL 4); `URLWildcardService::create()` gets the explicit boolean `forward`; `MetasStorage::deleteFieldData()` returns the `bool` of the Ibexa contract; `Meta::attribute()` could raise a `TypeError` for `required`.

### Security
- The admin page, its JSON API and the old redirect pages answer only on the siteaccesses of the admin group (`siteaccess_group_whitelist`); `robots.txt`, the sitemaps and the verification files stay on every siteaccess. The writes of `/seo/api/*` need the CSRF token of the admin (`X-CSRF-Token`).

### Known
- PHPStan reports nothing, without a baseline. Exceptions written down in `phpstan.neon.dist`, with the reason: `MetaNameSchema` builds on internal classes of the Ibexa name schema, the field type converter builds `FieldSettings`, and the Kaliop step is not analysed (its parent has untyped methods).
- Not exercised against a real Ibexa host yet: the build of the admin page, the migration of `masilia_seo_site_settings` on MariaDB, the rendering of the real `seometas_head` template, and the integrations that need `masilia/ibexa-sites` 1.1.

[Unreleased]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.6.4...HEAD
[0.6.4]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.6.3...0.6.4
[0.6.3]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.6.2...0.6.3
[0.6.2]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.6.1...0.6.2
[0.6.1]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.6.0...0.6.1
[0.6.0]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.5.0...0.6.0
[0.5.0]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.4.0...0.5.0
[0.4.0]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.2.1...0.3.0
[0.2.1]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.1.1...0.2.0
[0.1.1]: https://github.com/MasiliaLabs/ibexa-seo/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/MasiliaLabs/ibexa-seo/releases/tag/0.1.0
