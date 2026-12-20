# Upgrade guide

What to change in your project when you move to a version that breaks something. The full list of changes is in the [CHANGELOG](CHANGELOG.md).

## From `novactive/ezseobundle` 8.x to 0.1

```bash
composer remove novactive/ezseobundle
composer require masilia/ibexa-seo
```

Then in `config/bundles.php` replace `Novactive\Bundle\eZSEOBundle\NovaeZSEOBundle::class` by `Masilia\Bundle\IbexaSeo\MasiliaIbexaSeoBundle::class`, and in the route import replace `@NovaeZSEOBundle/` by `@MasiliaIbexaSeoBundle/`. The configuration (`nova_ezseo:`), the content types and the database are not touched. Code of your own that extends a class of the bundle or uses `@NovaeZSEO/…` templates needs the new names (see the CHANGELOG).

The old pages of the redirections are replaced by the page **SEO** (`/seo`): the routes stay and redirect to it, but a project that overrides or includes `@MasiliaIbexaSeo/platform_admin/*` or `commun/paginator.html.twig`, uses the form types `RedirectType`, `DeleteUrlType` or `ImportUrlsType`, or loads the Platform UI scripts or Font Awesome files of the bundle, must stop: they are removed. The Google Analytics tag is Google Analytics 4 only: replace a `UA-…` id by a `G-…` id (an invalid id is never printed). The admin needs `masilia/ibexa-admin-kit` (installed with the package).

## Before 1.0: move the field type `novaseometas` to `masilia_seo_metas`

`novaseometas` still works and is removed in 1.0. When you are ready, back up the database and run:

```bash
php bin/console masilia:seo:migrate-field-type            # counts what it would change, writes nothing
php bin/console masilia:seo:migrate-field-type --force    # moves the field definitions and the values
php bin/console cache:clear && php bin/console cache:pool:clear cache.redis cache.app
```

`--reverse` goes back. In a Kaliop migration: `type: seo`, `mode: migrate_field_type` (clear the caches after it). The stored metas do not move: both identifiers use the table `novaseo_meta`.

