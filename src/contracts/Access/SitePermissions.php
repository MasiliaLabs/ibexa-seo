<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Access;

use Masilia\Contracts\IbexaSites\Site;

/**
 * What the roles of the current user say about the SEO settings of a site (the policy `masilia_seo` and its limitation "Site").
 */
interface SitePermissions
{
    public const string VIEW = 'view';
    public const string MANAGE = 'manage';

    /**
     * Whether the user may do `$function` ({@see self::VIEW} or {@see self::MANAGE}) on the SEO settings of the site. `manage` includes
     * `view`: who may change the settings of a site may see them.
     */
    public function can(string $function, Site $site): bool;
}
