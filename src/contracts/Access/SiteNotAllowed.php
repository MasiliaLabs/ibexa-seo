<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Access;

use RuntimeException;

/**
 * The site is not one the roles of the user allow, or it does not exist: said as one thing, so that a user cannot find out which sites exist.
 */
final class SiteNotAllowed extends RuntimeException
{
    /** @param string $function "view" or "manage" */
    public static function for(string $site, string $function = SitePermissions::VIEW): self
    {
        return new self(sprintf('Your roles do not allow you to %s the SEO settings of the site "%s" (or it does not exist).', $function, $site));
    }
}
