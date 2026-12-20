<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Image;

/** Finds the image a SEO image meta (`og:image`, `twitter:image`) shows or falls back to: what the form of the editor previews. */
interface ImageMetaResolver
{
    public const string DEFAULT_VARIATION = 'social_network_image';

    /**
     * The image of a content the editor chose (an image content, or any content with an image field), as a variation.
     *
     * @param int|null $editedContentId The content being edited: the address is written with the host of the front site it belongs to, when known
     *
     * @return ImageMetaView|null Null when the content cannot be read by the current user, does not exist, or has no image
     */
    public function forContent(int $contentId, string $variation = self::DEFAULT_VARIATION, ?int $editedContentId = null): ?ImageMetaView;

    /**
     * The image the page uses when the meta stays empty: what the pattern of the meta gives on the content being edited, then
     * the root content of the site (the same rule as the display of the metas).
     *
     * @param int|null $editedContentId Null for a content that does not exist yet: only the root content is looked at
     *
     * @return ImageMetaView|null Null when nothing gives an image
     */
    public function automaticFor(?int $editedContentId, string $metaName = 'og:image'): ?ImageMetaView;
}
