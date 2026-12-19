<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Install;

use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;

interface ContentTypeFinder
{
    /**
     * @param string|list<string> $identifier one identifier, or several separated by commas
     *
     * @return list<ContentType>
     */
    public function getContentTypesByIdentifier(string|array $identifier): array;

    /**
     * @return list<ContentType>
     */
    public function getContentTypesByGroup(string $identifier): array;
}
