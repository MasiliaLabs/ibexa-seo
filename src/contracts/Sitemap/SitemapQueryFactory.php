<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Sitemap;

use Ibexa\Contracts\Core\Repository\Values\Content\LocationQuery;

/**
 * The query that finds the locations of the sitemap of the current siteaccess.
 */
interface SitemapQueryFactory
{
    public function __invoke(): LocationQuery;
}
