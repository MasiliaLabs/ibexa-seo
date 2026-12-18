<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo;

use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;

/**
 * Gives a meta its text: the pattern of the meta (`<title|name>`) resolved with the fields of a content.
 */
interface MetaResolver
{
    /**
     * Sets the content of $meta from $content.
     *
     * @param ContentType|null $contentType deprecated, the content type of $content is used
     *
     * @return bool false when nothing could be resolved (the meta is empty then)
     */
    public function resolveMeta(Meta $meta, Content $content, ?ContentType $contentType = null): bool;
}
