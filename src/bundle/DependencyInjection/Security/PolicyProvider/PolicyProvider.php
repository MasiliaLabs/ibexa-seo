<?php

/**
 * NovaeZSEOBundle Configuration.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\DependencyInjection\Security\PolicyProvider;

use Ibexa\Bundle\Core\DependencyInjection\Security\PolicyProvider\YamlPolicyProvider;
use Masilia\Contracts\IbexaSites\SiteResource;

class PolicyProvider extends YamlPolicyProvider
{
    /**
     * Returns an array of files where the policy configuration lies.
     * Each file path MUST be absolute.
     */
    public function getFiles(): array
    {
        // The "Site" limitation exists only with masilia/ibexa-sites: a policy that names it without that package would fail in the role editor.
        $sites = class_exists(SiteResource::class) ? 'policies_sites.yaml' : 'policies_plain.yaml';

        return [
            __DIR__.'/../../../Resources/config/policies.yaml',
            __DIR__.'/../../../Resources/config/'.$sites,
        ];
    }
}
