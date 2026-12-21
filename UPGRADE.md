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
php bin/console cache:clear && php bin/console cache:pool:clear <your persistence pool, CACHE_POOL> cache.app
```

`--reverse` goes back, but it is not the exact inverse: it moves every field of the type `masilia_seo_metas`, including those created with it from the start. In a Kaliop migration: `type: seo`, `mode: migrate_field_type`, `reverse: true` for the way back (a real boolean; clear the caches after it). The stored metas do not move: both identifiers use the table `novaseo_meta`.

**Update what reads the field type first**, because with an older version it keeps looking for the old identifier:

- `masilia/ibexa-blocks` ≥ 0.16.1: the field renderers ignore both identifiers. With an older version a field of the new type is an error on every page in debug and a log line in production, unless `fields.ignored_types` lists `masilia_seo_metas`.
- `masilia/ibexa-ai` ≥ 3.3.0 and `masilia/ibexa-ai-editor` ≥ 1.1.0: the assistant and the AI help in the content form write the metas of both identifiers (`masilia/ibexa-ai` 3.3 also needs `masilia/ibexa-seo`, not `novactive/ezseobundle`).

With an older version of one of them, keep `novaseometas` until you update it. The models `page` and `home_page` of ibexa-blocks stay on `novaseometas` on purpose: `model:install` only adds the fields that are missing, so a project already moved is left alone.

## From 0.3 to 0.4

Nothing to change. The image metas (`og:image`, `twitter:image`) of the content edit form now have a picker; what is stored is the same address as before, and an address typed by hand is still valid. After the update run `php bin/console assets:install`, rebuild the admin (`php bin/console ibexa:encore:compile`) and clear the caches. To keep a text input for an image meta, write `type: text` in its `fieldtype_metas` entry.

## From 0.4 to 0.5

The image picker of the content edit form is declared by the type of the meta, like the robots select, no longer found by the name of the meta:

```yaml
masilia_ibexa_seo:
    system:
        default:
            fieldtype_metas:
                'og:image':
                    label: 'Facebook - Image'
                    type: image          # new: required for the picker
                    icon: facebook       # an id of the Ibexa icon set (facebook-official / twitter-square are still understood)
```

`fieldtype_metas` replaces the defaults of the package (copy the whole list from your configuration, add `type: image` to the two entries, do not keep only the example above), so every project that redefines `og:image` or `twitter:image` must add `type: image`; without it the meta is a text input, and the image API (`/seo/api/image-meta*`) answers 404 for it. `ImageMeta::isImageName()` (contract) is removed. Rebuild the admin after the update (`assets:install`, `ibexa:encore:compile`) and clear the caches.

## From 0.5 to 0.6

The `default` scope of your project is merged into the package defaults one level down (it used to replace them for `fieldtype_metas`, `sitemap_excludes`, `sitemap_includes` and `robots`):

- A meta you redefine in `fieldtype_metas` keeps the properties you do not write (`type`, `icon`, `default_pattern`). Keep writing them if you want to be explicit: nothing breaks.
- The lists are added to those of the package. The package excludes `image` from the sitemap (`sitemap_excludes.contentTypeIdentifiers`): if you wrote `contentTypeIdentifiers: [page]`, `image` is now excluded too. There is no way to remove an item of the package from `default`: tell us if you need one.
- In a group or a siteaccess you can now write only what changes (`google_verification` alone, `og:image: {icon: image}` alone); `fieldtype_metas` and `default_metas` are no longer required in every block.
- `custom_fallback_service` can be set in a group or a siteaccess.
- To unset a scalar of `default` (a tracker) in a siteaccess, write an empty string: `~` is ignored.
