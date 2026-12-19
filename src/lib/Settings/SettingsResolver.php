<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Settings;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SettingsReader;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Override;

/**
 * The value of a SEO setting for the current request: what the site set in the database when it did, the YAML configuration
 * (`masilia_ibexa_seo`) otherwise. A value of the site replaces the YAML one as a whole (a robots of the site is not merged with the
 * robots of the YAML).
 */
final readonly class SettingsResolver implements SettingsReader
{
    public const string NAMESPACE = 'masilia_ibexa_seo';

    public function __construct(private SiteSettings $siteSettings, private ConfigResolverInterface $configResolver)
    {
    }

    #[Override]
    public function get(string $key): mixed
    {
        SettingKey::assertKnown($key);

        return $this->siteSettings->get($key, $this->yaml($key));
    }

    /**
     * What the YAML says, null when it says nothing (not set, or the "~" that the configuration tree gives to an option that no file sets).
     */
    public function yaml(string $key): mixed
    {
        if (!$this->configResolver->hasParameter($key, self::NAMESPACE)) {
            return null;
        }
        $value = $this->configResolver->getParameter($key, self::NAMESPACE);

        return '~' === $value ? null : $value;
    }
}
