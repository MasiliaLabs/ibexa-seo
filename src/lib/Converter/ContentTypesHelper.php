<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Converter;

use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Masilia\Contracts\IbexaSeo\Install\ContentTypeFinder;
use Override;

final readonly class ContentTypesHelper implements ContentTypeFinder
{
    public function __construct(private ContentTypeService $contentTypeService)
    {
    }

    #[Override]
    public function getContentTypesByIdentifier(string|array $identifier): array
    {
        $identifiers = \is_array($identifier) ? $identifier : explode(',', $identifier);

        $contentTypes = [];
        foreach ($identifiers as $contentTypeIdentifier) {
            $contentTypeIdentifier = trim($contentTypeIdentifier);
            if ('' !== $contentTypeIdentifier) {
                $contentTypes[] = $this->contentTypeService->loadContentTypeByIdentifier($contentTypeIdentifier);
            }
        }

        return $contentTypes;
    }

    #[Override]
    public function getContentTypesByGroup(string $identifier): array
    {
        $contentTypeGroup = $this->contentTypeService->loadContentTypeGroupByIdentifier($identifier);

        return array_values([...$this->contentTypeService->loadContentTypes($contentTypeGroup)]);
    }
}
