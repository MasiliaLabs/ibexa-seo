<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Security;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteResource;
use Override;

/**
 * Asks Ibexa: the policy `masilia_seo`, with the limitation "Site" (the one of masilia/ibexa-sites) checked on a SiteResource.
 *
 * @internal
 */
final readonly class IbexaSitePermissions implements SitePermissions
{
    public function __construct(private PermissionResolver $permissions)
    {
    }

    #[Override]
    public function can(string $function, Site $site): bool
    {
        if (self::VIEW !== $function && self::MANAGE !== $function) {
            throw new InvalidArgumentException(sprintf('"%s" is not a function of the policy masilia_seo (view, manage).', $function));
        }

        $resource = new SiteResource($site->identifier);
        if ($this->permissions->canUser('masilia_seo', $function, $resource)) {
            return true;
        }

        // Who may change the settings of a site may see them: a role with `manage` and no `view` would find an empty list.
        return self::VIEW === $function && $this->permissions->canUser('masilia_seo', self::MANAGE, $resource);
    }
}
