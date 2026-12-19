# masilia/ibexa-seo

SEO for an Ibexa 5 site: metas per content with fallbacks (title, description, Open Graph, Twitter, canonical, robots), `sitemap.xml`, `robots.txt`, redirections (URL wildcards, CSV import), Google and Bing verification; one admin page (**SEO**, `/seo`: per-site settings, redirections, import, check).

A fork of [Novactive/NovaeZSEOBundle](https://github.com/Novactive/NovaeZSEOBundle) (MIT, © AlmaviaCX / Novactive), rebuilt on the layout of the Masilia packages. The improvement plan is tracked in the issues of this repository.

```bash
composer require masilia/ibexa-seo
```

Install and usage of the upstream features: [docs/INSTALL.md](docs/INSTALL.md), [docs/USAGE.md](docs/USAGE.md), [docs/FEATURES.md](docs/FEATURES.md). Migrating from `novactive/ezseobundle`: [UPGRADE.md](UPGRADE.md).

```bash
composer test      # phpunit + phpstan
```
