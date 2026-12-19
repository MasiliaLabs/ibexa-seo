# Upgrade guide

What to change in your project when you move to a version that breaks something. The full list of changes is in the [CHANGELOG](CHANGELOG.md).

## From `novactive/ezseobundle` 8.x

```bash
composer remove novactive/ezseobundle
composer require masilia/ibexa-seo
```

Then in `config/bundles.php` replace `Novactive\Bundle\eZSEOBundle\NovaeZSEOBundle::class` by `Masilia\Bundle\IbexaSeo\MasiliaIbexaSeoBundle::class`, and in the route import replace `@NovaeZSEOBundle/` by `@MasiliaIbexaSeoBundle/`. The configuration (`nova_ezseo:`), the content types and the database are not touched. Code of your own that extends a class of the bundle or uses `@NovaeZSEO/…` templates needs the new names (see the CHANGELOG).
