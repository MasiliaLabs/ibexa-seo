<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Image;

/** What tells an image meta (`og:image`, `twitter:image`) from the other metas: its type in the configuration, its block in the form. */
final class ImageMeta
{
    /** The `type` of a meta in `fieldtype_metas` that holds the address of an image. */
    public const string TYPE = 'image';

    /** The block prefix of its input: the theme of the content edit form draws the picker for it. */
    public const string BLOCK_PREFIX = 'masilia_seo_image_meta';

    /** Whether a meta of this name holds an image address, when the configuration does not say its type (`og:image`, `twitter:image`, `image`). */
    public static function isImageName(string $metaName): bool
    {
        return 1 === preg_match('/(^|:)image$/', $metaName);
    }
}
