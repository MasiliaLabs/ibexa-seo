<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Install;

use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;

/**
 * Adds the field of the metas to a content type.
 */
interface FieldInstaller
{
    public function addToContentType(string $fieldName, ContentType $contentType): bool;

    public function fieldExists(string $fieldName, ContentType $contentType): bool;

    public function getErrorMessage(): string;
}
