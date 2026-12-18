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

### Known
- `phpstan-baseline.neon` holds the errors of the upstream code (level 5); it is reduced as the code is fixed.
