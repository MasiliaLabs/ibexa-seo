<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Access;

use Masilia\Contracts\IbexaSeo\Access\SiteNotAllowed;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * The sites of the registry that the roles of the current user allow for a function of the policy `masilia_seo`.
 *
 * @internal
 */
final readonly class SiteScope
{
    public function __construct(private SiteRegistry $sites, private SitePermissions $permissions)
    {
    }

    /**
     * @param string $function {@see SitePermissions::VIEW} or {@see SitePermissions::MANAGE}
     *
     * @return list<Site>
     */
    public function allowed(string $function = SitePermissions::VIEW): array
    {
        return array_values(array_filter($this->sites->list(), fn (Site $site): bool => $this->permissions->can($function, $site)));
    }

    /**
     * @throws SiteNotAllowed when the site does not exist or the roles do not allow the function on it
     */
    public function assert(string $site, string $function = SitePermissions::VIEW): Site
    {
        foreach ($this->allowed($function) as $candidate) {
            if ($candidate->identifier === $site) {
                return $candidate;
            }
        }

        throw SiteNotAllowed::for($site, $function);
    }
}
