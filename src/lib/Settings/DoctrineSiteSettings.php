<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Settings;

use DateTimeImmutable;
use Doctrine\DBAL\Exception\ConnectionException;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use JsonException;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\CurrentSite;
use Masilia\Lib\IbexaSeo\Entity\SiteSettingsRecord;
use Override;

/**
 * The settings of the sites, in the table masilia_seo_site_settings. The current site comes from masilia/ibexa-sites when it is
 * installed; without it, or outside a site (console, admin), there is no current site and the fallback is always returned.
 */
final class DoctrineSiteSettings implements SiteSettings
{
    /** @var array<string, array<string, mixed>> */
    private array $loaded = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SettingsValidator $validator,
        private readonly ?CurrentSite $currentSite = null,
    ) {
    }

    #[Override]
    public function forSite(string $site): array
    {
        if (isset($this->loaded[$site])) {
            return $this->loaded[$site];
        }

        // Before the migration has run the table does not exist: the site keeps its YAML configuration instead of failing on every page.
        try {
            $record = $this->entityManager->find(SiteSettingsRecord::class, $site);
        } catch (TableNotFoundException) {
            return $this->loaded[$site] = [];
        } catch (ConnectionException) {
            // No database to reach (an image build, a console command run before the database is up): the YAML configuration applies,
            // and nothing is remembered, so that the settings are read as soon as the database answers.
            return [];
        }
        $values = [];
        if ($record instanceof SiteSettingsRecord) {
            try {
                $decoded = json_decode($record->settings(), true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $decoded = [];
            }
            // What is not a known key is ignored: a value written by another version must not reach the controllers.
            foreach (\is_array($decoded) ? $decoded : [] as $key => $value) {
                if (\is_string($key) && SettingKey::isKnown($key) && null !== $value) {
                    $values[$key] = $value;
                }
            }
        }

        return $this->loaded[$site] = $values;
    }

    #[Override]
    public function get(string $key, mixed $fallback = null): mixed
    {
        SettingKey::assertKnown($key);

        try {
            $identifier = $this->currentSite?->site()?->identifier;
        } catch (ConnectionException) {
            // The registry of the sites lives in the same database: without it there is no current site, the fallback applies.
            return $fallback;
        }
        if (null === $identifier) {
            return $fallback;
        }
        $values = $this->forSite($identifier);

        return \array_key_exists($key, $values) ? $values[$key] : $fallback;
    }

    #[Override]
    public function validate(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->validator->normalize($key, $value);
        }
    }

    #[Override]
    public function save(string $site, array $values): void
    {
        $this->assertSite($site);

        $stored = $this->forSite($site);
        foreach ($values as $key => $value) {
            $normalized = $this->validator->normalize($key, $value);
            if (null === $normalized) {
                unset($stored[$key]);
            } else {
                $stored[$key] = $normalized;
            }
        }
        $this->write($site, $stored);
    }

    #[Override]
    public function reset(string $site, ?string $key = null): void
    {
        $this->assertSite($site);
        if (null !== $key) {
            SettingKey::assertKnown($key);
        }

        $stored = $this->forSite($site);
        if (null === $key) {
            $stored = [];
        } else {
            unset($stored[$key]);
        }
        $this->write($site, $stored);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function write(string $site, array $values): void
    {
        $record = $this->entityManager->find(SiteSettingsRecord::class, $site);
        if ([] === $values) {
            if ($record instanceof SiteSettingsRecord) {
                $this->entityManager->remove($record);
            }
        } else {
            $json = json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($record instanceof SiteSettingsRecord) {
                $record->change($json, new DateTimeImmutable());
            } else {
                $this->entityManager->persist(new SiteSettingsRecord($site, $json));
            }
        }
        $this->entityManager->flush();
        $this->loaded[$site] = $values;
    }

    private function assertSite(string $site): void
    {
        if (1 !== preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $site)) {
            throw new InvalidArgumentException('The identifier of a site is 1 to 64 letters, digits, "_", "." or "-".');
        }
    }
}
