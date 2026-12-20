<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Capability\Site;

use InvalidArgumentException;
use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Lib\IbexaSeo\Access\SiteScope;
use Override;

/** @internal */
final class SeoSettingsResetCapability extends SeoSiteCapability
{
    public function __construct(SiteScope $scope, private readonly SiteSettings $settings)
    {
        parent::__construct($scope);
    }

    #[Override]
    protected function permission(): string
    {
        return SitePermissions::MANAGE;
    }

    #[Override]
    public function name(): string
    {
        return 'seo.settings.reset';
    }

    #[Override]
    public function summary(): string
    {
        return 'Forget one SEO setting of a site, or all of them: the YAML configuration applies again.';
    }

    #[Override]
    public function description(): string
    {
        return 'Deletes what the site stored in the database: one key (key) or every key (no key). The values are lost; the YAML '
            .'configuration applies to the site again. Keys: '.implode(', ', SettingKey::all()).'.';
    }

    #[Override]
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['site'],
            'properties' => [
                'site' => self::siteProperty(),
                'key' => ['type' => 'string', 'enum' => SettingKey::all(), 'description' => 'The setting to forget; leave it out to forget all of them'],
            ],
        ];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::DESTRUCTIVE;
    }

    #[Override]
    protected function problem(Site $site, array $arguments): ?string
    {
        $key = $arguments['key'] ?? null;
        if (null !== $key && (!\is_string($key) || !SettingKey::isKnown($key))) {
            return sprintf('"key" must be one of: %s.', implode(', ', SettingKey::all()));
        }

        return null;
    }

    #[Override]
    protected function previewFor(Site $site, array $arguments): Preview
    {
        $key = \is_string($arguments['key'] ?? null) ? $arguments['key'] : null;

        return new Preview(
            null === $key ? 'Forget every SEO setting of the site' : sprintf('Forget the SEO setting "%s" of the site', $key),
            [self::siteRow($site), ['Stored now', [] === $this->settings->forSite($site->identifier) ? 'nothing' : implode(', ', array_keys($this->settings->forSite($site->identifier)))]],
            ['The stored values are deleted; the YAML configuration applies to the site again.']
        );
    }

    #[Override]
    protected function run(Site $site, array $arguments): CapabilityResult
    {
        $key = \is_string($arguments['key'] ?? null) ? $arguments['key'] : null;
        try {
            $this->settings->reset($site->identifier, $key);
        } catch (InvalidArgumentException $e) {
            return CapabilityResult::error($e->getMessage());
        }

        return CapabilityResult::ok(
            null === $key ? sprintf('Every SEO setting of "%s" was forgotten.', $site->identifier) : sprintf('The setting "%s" of "%s" was forgotten.', $key, $site->identifier),
            ['site' => $site->identifier, 'settings' => (object) $this->settings->forSite($site->identifier)]
        );
    }
}
