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
use Masilia\Lib\IbexaSeo\Settings\SettingsValidator;
use Override;

/** @internal */
final class SeoSettingsSetCapability extends SeoSiteCapability
{
    public function __construct(SiteScope $scope, private readonly SiteSettings $settings, private readonly SettingsValidator $validator)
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
        return 'seo.settings.set';
    }

    #[Override]
    public function summary(): string
    {
        return 'Set SEO settings of a site: robots, Google/Bing verification files, Google Analytics 4 id, default metas and links.';
    }

    #[Override]
    public function description(): string
    {
        return 'Sets the given keys of a site in the database; the other keys stay as they are, and what a site sets wins over the YAML '
            .'configuration. values is an object of key => value, keys among: '.implode(', ', SettingKey::all()).'. A null or empty value forgets '
            .'the key (the YAML applies again). Shapes: robots = {allow: [paths], disallow: [paths], rules: [{user_agents: [names], allow: [paths], '
            .'disallow: [paths]}], sitemap: [{route: name} or {url: https://…}]} and it REPLACES the robots of the YAML as a whole; '
            .'google_verification and bing_verification = the key (letters, digits, - and _), google_gatracker = a Google Analytics 4 id like '
            .'G-XXXXXXXXXX (Universal Analytics ids are refused), google_anonymizeIp = true/false, default_metas = {name: text}, default_links = '
            .'{name: {href: {…}}}. Nothing is written when one value is invalid.';
    }

    #[Override]
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['site', 'values'],
            'properties' => [
                'site' => self::siteProperty(),
                'values' => ['type' => 'object', 'description' => 'key => value, keys among '.implode(', ', SettingKey::all())],
            ],
        ];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::WRITE;
    }

    #[Override]
    public function examples(): array
    {
        return [
            ['description' => 'Set the Google Analytics 4 tracker of a site', 'arguments' => ['site' => 'imal', 'values' => ['google_gatracker' => 'G-ABC123XYZ']]],
            ['description' => 'Keep one crawler out of a site', 'arguments' => ['site' => 'imal', 'values' => ['robots' => ['rules' => [['user_agents' => ['GPTBot'], 'disallow' => ['/']]]]]]],
        ];
    }

    #[Override]
    protected function problem(Site $site, array $arguments): ?string
    {
        try {
            $this->normalized($arguments);
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }

        return null;
    }

    #[Override]
    protected function previewFor(Site $site, array $arguments): Preview
    {
        $rows = [self::siteRow($site)];
        foreach ($this->normalized($arguments) as $key => $value) {
            $rows[] = [$key, null === $value ? 'forgotten (the YAML applies)' : mb_strimwidth(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 200, '…')];
        }

        return new Preview($this->summary(), $rows, ['What a site sets here wins over the YAML configuration for this site.']);
    }

    #[Override]
    protected function run(Site $site, array $arguments): CapabilityResult
    {
        try {
            $values = $this->normalized($arguments);
            $this->settings->save($site->identifier, $values);
        } catch (InvalidArgumentException $e) {
            return CapabilityResult::error($e->getMessage());
        }

        return CapabilityResult::ok(
            sprintf('SEO settings of "%s" saved: %s.', $site->identifier, implode(', ', array_keys($values))),
            ['site' => $site->identifier, 'settings' => (object) $this->settings->forSite($site->identifier)]
        );
    }

    /**
     * Every value checked, nothing written: null stands for "forget this key".
     *
     * @param array<string, mixed> $arguments
     *
     * @throws InvalidArgumentException
     *
     * @return array<string, mixed>
     */
    private function normalized(array $arguments): array
    {
        $values = $arguments['values'] ?? null;
        if (!\is_array($values) || [] === $values) {
            throw new InvalidArgumentException('"values" must be an object with at least one key.');
        }

        $normalized = [];
        foreach ($values as $key => $value) {
            $normalized[(string) $key] = $this->validator->normalize((string) $key, $value);
        }

        return $normalized;
    }
}
