<?php

namespace Masilia\Lib\IbexaSeo\Converter;

use Ibexa\Contracts\Core\Repository\ContentTypeService;

class ContentTypesHelper
{
    public function __construct(private readonly ContentTypeService $contentTypeService)
    {
    }

    public function getContentTypesByIdentifier($identifier): array
    {
        $contentTypeArray = str_contains((string) $identifier, ',') ? explode(',', (string) $identifier) : [$identifier];

        $contentTypesCollection = [];
        foreach ($contentTypeArray as $contentTypeIdentifier) {
            if (null !== $contentTypeIdentifier && '' !== $contentTypeIdentifier && false !== $contentTypeIdentifier) {
                $contentTypesCollection[] = $this->contentTypeService->loadContentTypeByIdentifier(
                    $contentTypeIdentifier
                );
            }
        }

        return $contentTypesCollection;
    }

    public function getContentTypesByGroup(string $identifier): array
    {
        $contentTypeGroup = $this->contentTypeService->loadContentTypeGroupByIdentifier($identifier);

        return $this->contentTypeService->loadContentTypes($contentTypeGroup);
    }
}
