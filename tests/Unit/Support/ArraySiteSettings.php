<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Support;

use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Lib\IbexaSeo\Settings\SettingsResolver;

/**
 * The settings of "the current site" held in an array, to test what reads them without a database.
 */
final class ArraySiteSettings implements SiteSettings
{
    /**
     * @param array<string, mixed> $current what the current site has set
     */
    public function __construct(private array $current = [])
    {
    }

    /**
     * @param array<string, mixed> $yaml
     * @param array<string, mixed> $site
     */
    public static function resolver(array $yaml, array $site = []): SettingsResolver
    {
        return new SettingsResolver(new self($site), new ConfigResolverStub($yaml));
    }

    public function forSite(string $site): array
    {
        return $this->current;
    }

    public function get(string $key, mixed $fallback = null): mixed
    {
        return \array_key_exists($key, $this->current) ? $this->current[$key] : $fallback;
    }

    public function validate(array $values): void
    {
        foreach ($values as $key => $value) {
            (new \Masilia\Lib\IbexaSeo\Settings\SettingsValidator())->normalize($key, $value);
        }
    }

    public function save(string $site, array $values): void
    {
        // As the real storage does: everything is checked before anything is written, and a null value forgets the key.
        $this->validate($values);
        foreach ($values as $key => $value) {
            if (null === $value) {
                unset($this->current[$key]);
            } else {
                $this->current[$key] = $value;
            }
        }
    }

    public function reset(string $site, ?string $key = null): void
    {
        if (null !== $key) {
            \Masilia\Contracts\IbexaSeo\Settings\SettingKey::assertKnown($key);
        }

        if (null === $key) {
            $this->current = [];
        } else {
            unset($this->current[$key]);
        }
    }
}
