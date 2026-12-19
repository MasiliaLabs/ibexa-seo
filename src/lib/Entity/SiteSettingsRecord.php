<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * The SEO settings of one site of the registry of masilia/ibexa-sites: the keys that were set, as JSON. A site without a row has no
 * settings of its own, the YAML configuration applies.
 *
 * @internal
 */
#[ORM\Table(name: self::TABLE)]
#[ORM\Entity]
class SiteSettingsRecord
{
    public const string TABLE = 'masilia_seo_site_settings';

    /**
     * @param string $settings JSON object, keys of {@see \Masilia\Contracts\IbexaSeo\Settings\SettingKey}
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'site', type: 'string', length: 64)]
        private readonly string $site,
        #[ORM\Column(name: 'settings', type: 'text')]
        private string $settings = '{}',
        #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
        private DateTimeImmutable $updatedAt = new DateTimeImmutable(),
    ) {
    }

    public function site(): string
    {
        return $this->site;
    }

    public function settings(): string
    {
        return $this->settings;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function change(string $settings, DateTimeImmutable $at): void
    {
        $this->settings = $settings;
        $this->updatedAt = $at;
    }
}
