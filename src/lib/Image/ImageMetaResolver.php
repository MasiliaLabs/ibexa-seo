<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Image;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Exceptions\UnauthorizedException;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Contracts\Core\Variation\Values\ImageVariation;
use Ibexa\Contracts\Core\Variation\VariationHandler;
use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\FieldType\ImageAsset\Value as ImageAssetValue;
use Ibexa\Core\MVC\Symfony\SiteAccess\SiteAccessServiceInterface;
use Masilia\Contracts\IbexaSeo\FieldType\Value as MetasFieldValue;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaResolver as ImageMetaResolverContract;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaView;
use Masilia\Contracts\IbexaSeo\Meta;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSeo\MetaResolver;
use Throwable;

/**
 * @internal
 */
final readonly class ImageMetaResolver implements ImageMetaResolverContract
{
    public function __construct(
        private ContentService $contentService,
        private LocationService $locationService,
        private VariationHandler $variations,
        private MetaResolver $metaResolver,
        private ConfigResolverInterface $configResolver,
        private ?SiteAccessServiceInterface $siteAccesses = null,
        private ?SiteRegistry $sites = null,
    ) {
    }

    public function forContent(int $contentId, string $variation = self::DEFAULT_VARIATION, ?int $editedContentId = null): ?ImageMetaView
    {
        $content = $this->load($contentId);
        $view = null === $content ? null : $this->viewOf($content, $variation, ImageMetaView::SOURCE_OWN);
        if (null === $view) {
            return null;
        }

        // The admin builds the address with its own host: the page is served by the front site, so the address is written with that one.
        $origin = $this->frontOrigin(null === $editedContentId ? null : $this->load($editedContentId));
        if (null === $origin) {
            return $view;
        }
        $path = (string) parse_url($view->url, \PHP_URL_PATH);
        $query = parse_url($view->url, \PHP_URL_QUERY);
        $path = '/'.ltrim($path, '/');

        return new ImageMetaView($origin.$path.(\is_string($query) && '' !== $query ? '?'.$query : ''), $view->name, $view->width, $view->height, $view->source);
    }

    /** "https://host" of the front site the content belongs to, when the registry of sites knows it. */
    private function frontOrigin(?Content $edited): ?string
    {
        $name = $this->siteRootOf($edited)[1] ?? null;
        if (null === $name || null === $this->sites) {
            return null;
        }
        foreach ($this->sites->list() as $site) {
            $definition = $site->siteaccess($name);
            if (null !== $definition) {
                return 'https://'.$definition->host;
            }
        }

        return null;
    }

    public function automaticFor(?int $editedContentId, string $metaName = 'og:image'): ?ImageMetaView
    {
        $edited = null === $editedContentId ? null : $this->load($editedContentId);
        if (null !== $edited) {
            $found = $this->resolvedBy($edited, $metaName, ImageMetaView::SOURCE_CONTENT);
            if (null !== $found) {
                return $found;
            }
        }

        $root = $this->rootContent($edited);
        if (null === $root || $root->getId() === $edited?->getId()) {
            return null;
        }

        // As the page does: what is saved on the root for this meta, then the pattern.
        return $this->storedBy($root, $metaName) ?? $this->resolvedBy($root, $metaName, ImageMetaView::SOURCE_ROOT);
    }

    /** What the pattern of the meta gives on this content, as the display of the metas resolves it. */
    private function resolvedBy(Content $content, string $metaName, string $source): ?ImageMetaView
    {
        $config = $this->configResolver->getParameter('fieldtype_metas', 'masilia_ibexa_seo');
        $pattern = $config[$metaName]['default_pattern'] ?? null;
        if (!\is_string($pattern) || '' === $pattern) {
            return null;
        }

        $meta = new Meta($metaName, $pattern);
        try {
            $this->metaResolver->resolveMeta($meta, $content);
        } catch (Throwable) {
            return null;
        }

        $url = $meta->getContent();
        // An unresolved pattern stays as it was written: only an address of an image is an answer.
        if ($url === $pattern || !(str_starts_with($url, '/') || str_starts_with($url, 'http'))) {
            return null;
        }

        return new ImageMetaView($url, $content->getName() ?? '', null, null, $source);
    }

    /** The address saved on the root content for this meta (the field the editors filled in), when there is one. */
    private function storedBy(Content $root, string $metaName): ?ImageMetaView
    {
        foreach ($root->getFields() as $field) {
            $value = $field->value;
            if (!$value instanceof MetasFieldValue || !$value->nameExists($metaName)) {
                continue;
            }
            $url = trim($value->metas[$metaName]->getContent());
            if ('' !== $url && (str_starts_with($url, '/') || str_starts_with($url, 'http'))) {
                return new ImageMetaView($url, $root->getName() ?? '', null, null, ImageMetaView::SOURCE_ROOT);
            }
        }

        return null;
    }

    private function viewOf(Content $content, string $variation, string $source, bool $followAssets = true): ?ImageMetaView
    {
        foreach ($content->getFields() as $field) {
            $value = $field->value;
            if ($value instanceof ImageAssetValue && null !== $value->destinationContentId) {
                // One level only: an asset that points to an asset (or to itself) is not followed.
                $target = $followAssets ? $this->load((int) $value->destinationContentId) : null;
                $found = null === $target ? null : $this->viewOf($target, $variation, $source, false);
                if (null !== $found) {
                    return $found;
                }
                continue;
            }
            if (!$value instanceof ImageValue || null === $value->uri || '' === $value->uri) {
                continue;
            }

            $found = $this->variation($content, $field, $variation, $source);
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    private function variation(Content $content, Field $field, string $variation, string $source): ?ImageMetaView
    {
        try {
            $result = $this->variations->getVariation($field, $content->getVersionInfo(), $variation);
        } catch (Throwable) {
            // The file is not on the disk, or the variation does not exist: no image rather than a broken form.
            return null;
        }

        $width = $result instanceof ImageVariation ? $result->width : null;
        $height = $result instanceof ImageVariation ? $result->height : null;

        return new ImageMetaView($result->uri, $content->getName() ?? '', $width, $height, $source);
    }

    private function load(int $contentId): ?Content
    {
        try {
            return $this->contentService->loadContent($contentId);
        } catch (NotFoundException|UnauthorizedException) {
            return null;
        }
    }

    /**
     * The root content of the front site the edited content belongs to: in the admin `content.tree_root.location_id` is the root of the
     * admin siteaccess, so the roots of the siteaccesses are looked for among the ancestors of the content.
     */
    private function rootContent(?Content $edited): ?Content
    {
        $rootLocationId = ($this->siteRootOf($edited)[0] ?? null) ?? $this->configResolver->getParameter('content.tree_root.location_id');
        try {
            return $this->locationService->loadLocation($rootLocationId)->getContent();
        } catch (NotFoundException|UnauthorizedException) {
            return null;
        }
    }

    /** @return array{int, string}|null the location id of the root of the front site, and the name of its siteaccess */
    private function siteRootOf(?Content $edited): ?array
    {
        $mainLocationId = $edited?->getVersionInfo()->getContentInfo()->getMainLocationId();
        if (null === $this->siteAccesses || null === $mainLocationId) {
            return null;
        }

        $roots = [];
        foreach ($this->siteAccesses->getAll() as $siteAccess) {
            try {
                $id = $this->configResolver->getParameter('content.tree_root.location_id', null, $siteAccess->name);
            } catch (Throwable) {
                continue;
            }
            if (is_numeric($id) && (int) $id > 1) {
                $roots[(int) $id] = $siteAccess->name;
            }
        }

        try {
            $path = $this->locationService->loadLocation($mainLocationId)->getPathString();
        } catch (NotFoundException|UnauthorizedException) {
            return null;
        }

        // The deepest ancestor (or the content itself) that is the root of a siteaccess.
        foreach (array_reverse(array_map(intval(...), explode('/', $path))) as $locationId) {
            if (isset($roots[$locationId])) {
                return [$locationId, $roots[$locationId]];
            }
        }

        return null;
    }
}
