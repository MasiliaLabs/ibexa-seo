<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Capability\Site;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Lib\IbexaSeo\Access\SiteScope;
use Override;

/** @internal */
final class SeoSettingsGetCapability extends SeoSiteCapability
{
    public function __construct(SiteScope $scope, private readonly SiteSettings $settings)
    {
        parent::__construct($scope);
    }

    #[Override]
    protected function permission(): string
    {
        return SitePermissions::VIEW;
    }

    #[Override]
    public function name(): string
    {
        return 'seo.settings.get';
    }

    #[Override]
    public function summary(): string
    {
        return 'Read the SEO settings that a site has set itself (robots, verification files, tracker, default metas).';
    }

    #[Override]
    public function description(): string
    {
        return 'Gives what the site stored in the database: settings is an object with only the keys that were set; a key that is absent '
            .'falls back to the YAML configuration (which this does not show). known lists every key a site can set: '
            .implode(', ', SettingKey::all()).'.';
    }

    #[Override]
    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::READ;
    }

    #[Override]
    public function examples(): array
    {
        return [['description' => 'What does the site set itself?', 'arguments' => ['site' => 'imal']]];
    }

    #[Override]
    protected function run(Site $site, array $arguments): CapabilityResult
    {
        $stored = $this->settings->forSite($site->identifier);

        return CapabilityResult::ok(
            [] === $stored
                ? sprintf('The site "%s" sets nothing itself: the YAML configuration applies.', $site->identifier)
                : sprintf('The site "%s" sets %d value(s): %s.', $site->identifier, \count($stored), implode(', ', array_keys($stored))),
            ['site' => $site->identifier, 'settings' => (object) $stored, 'known' => SettingKey::all()]
        );
    }
}
