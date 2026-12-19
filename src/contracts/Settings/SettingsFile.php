<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Settings;

use InvalidArgumentException;
use JsonException;

/**
 * The file that moves the SEO settings of a site from one environment to another (`masilia:seo:export` and `masilia:seo:import`).
 */
final class SettingsFile
{
    public const string FORMAT = 'masilia-seo-site-settings';
    public const int VERSION = 1;

    /**
     * @param array<string, mixed> $settings
     */
    public static function encode(string $site, array $settings): string
    {
        return json_encode(
            ['format' => self::FORMAT, 'version' => self::VERSION, 'site' => $site, 'settings' => (object) $settings],
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * @throws InvalidArgumentException when it is not a file of this format
     *
     * @return array{site: string, settings: array<string, mixed>}
     */
    public static function decode(string $json): array
    {
        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('The file is not valid JSON: '.$e->getMessage(), 0, $e);
        }
        if (!\is_array($data) || self::FORMAT !== ($data['format'] ?? null)) {
            throw new InvalidArgumentException(sprintf('The file is not an export of the SEO settings (format "%s").', self::FORMAT));
        }
        if (self::VERSION !== ($data['version'] ?? null)) {
            throw new InvalidArgumentException(sprintf('The file has version %s, this package reads version %d.', json_encode($data['version'] ?? null), self::VERSION));
        }
        if (!\is_string($data['site'] ?? null) || !\is_array($data['settings'] ?? null)) {
            throw new InvalidArgumentException('The file needs a "site" and a "settings" object.');
        }

        return ['site' => $data['site'], 'settings' => $data['settings']];
    }
}
