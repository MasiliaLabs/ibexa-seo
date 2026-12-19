<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Settings;

use InvalidArgumentException;

/**
 * The SEO settings of the sites of the registry of masilia/ibexa-sites. What is set here takes precedence on the YAML
 * configuration, which stays the fallback; only the keys of {@see SettingKey} exist.
 */
interface SiteSettings
{
    /**
     * What is stored for a site, only the keys that were set (an empty array for a site without settings).
     *
     * @return array<string, mixed>
     */
    public function forSite(string $site): array;

    /**
     * The value of a key for the current site, or $fallback when there is no current site or the key is not set for it.
     *
     * @throws InvalidArgumentException when the key is unknown
     */
    public function get(string $key, mixed $fallback = null): mixed;

    /**
     * Checks the values as {@see self::save()} would, writes nothing.
     *
     * @param array<string, mixed> $values
     *
     * @throws InvalidArgumentException when a key is unknown or a value is not valid
     */
    public function validate(array $values): void;

    /**
     * Sets the given keys of a site, the others stay as they are.
     *
     * @param array<string, mixed> $values
     *
     * @throws InvalidArgumentException when a key is unknown or a value is not valid
     */
    public function save(string $site, array $values): void;

    /**
     * Forgets one key of a site, or all of them when $key is null: the YAML applies again.
     *
     * @throws InvalidArgumentException when the key is unknown
     */
    public function reset(string $site, ?string $key = null): void;
}
