<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Settings;

use InvalidArgumentException;

/**
 * The settings that can be set per site (the others stay in the YAML): the one list that the storage, the resolver and the
 * permissions agree on.
 */
final class SettingKey
{
    public const string ROBOTS = 'robots';
    public const string GOOGLE_VERIFICATION = 'google_verification';
    public const string BING_VERIFICATION = 'bing_verification';
    public const string GOOGLE_GATRACKER = 'google_gatracker';
    public const string GOOGLE_ANONYMIZE_IP = 'google_anonymizeIp';
    public const string DEFAULT_METAS = 'default_metas';
    public const string DEFAULT_LINKS = 'default_links';

    private const array ALL = [
        self::ROBOTS,
        self::GOOGLE_VERIFICATION,
        self::BING_VERIFICATION,
        self::GOOGLE_GATRACKER,
        self::GOOGLE_ANONYMIZE_IP,
        self::DEFAULT_METAS,
        self::DEFAULT_LINKS,
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return self::ALL;
    }

    public static function isKnown(string $key): bool
    {
        return \in_array($key, self::ALL, true);
    }

    /**
     * @throws InvalidArgumentException when the key is not one of the settings that a site can have
     */
    public static function assertKnown(string $key): void
    {
        if (!self::isKnown($key)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a setting of a site (known: %s).', $key, implode(', ', self::ALL)));
        }
    }
}
