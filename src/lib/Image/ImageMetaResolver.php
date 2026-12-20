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
use Masilia\Contracts\IbexaSeo\Image\ImageMetaResolver as ImageMetaResolverContract;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaView;
use Masilia\Contracts\IbexaSeo\Meta;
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
    ) {
    }

    public function forContent(int $contentId, string $variation = self::DEFAULT_VARIATION): ?ImageMetaView
    {
        $content = $this->load($contentId);

        return null === $content ? null : $this->viewOf($content, $variation, ImageMetaView::SOURCE_OWN);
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

        $root = $this->rootContent();
        if (null === $root || $root->getId() === $edited?->getId()) {
            return null;
        }

        return $this->resolvedBy($root, $metaName, ImageMetaView::SOURCE_ROOT);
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

    private function viewOf(Content $content, string $variation, string $source): ?ImageMetaView
    {
        foreach ($content->getFields() as $field) {
            $value = $field->value;
            if ($value instanceof ImageAssetValue && null !== $value->destinationContentId) {
                $target = $this->load((int) $value->destinationContentId);
                $found = null === $target ? null : $this->viewOf($target, $variation, $source);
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

    private function rootContent(): ?Content
    {
        $rootLocationId = $this->configResolver->getParameter('content.tree_root.location_id');
        try {
            return $this->locationService->loadLocation($rootLocationId)->getContent();
        } catch (NotFoundException|UnauthorizedException) {
            return null;
        }
    }
}
