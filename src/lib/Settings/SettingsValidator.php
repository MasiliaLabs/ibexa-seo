<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Settings;

use InvalidArgumentException;
use LogicException;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;

/**
 * What a site may store, checked and put in the shape the controllers read. What ends up in robots.txt, a verification file or a tag
 * of the page comes from here, so it is strict: a line break in a rule would add a rule, a free text as a tracker id would be printed.
 *
 * @internal
 */
final class SettingsValidator
{
    private const string FILE_KEY = '/^[A-Za-z0-9_-]{1,128}$/';
    private const string GA4 = '/^G-[A-Z0-9]{1,32}$/';
    private const string META_NAME = '/^[A-Za-z0-9:_.-]{1,100}$/';
    private const int MAX_ITEMS = 200;

    /**
     * @throws InvalidArgumentException
     *
     * @return mixed the value as it is stored; null means "not set" (the key is forgotten, the YAML applies)
     */
    public function normalize(string $key, mixed $value): mixed
    {
        SettingKey::assertKnown($key);

        return match ($key) {
            SettingKey::ROBOTS => $this->robots($value),
            SettingKey::GOOGLE_VERIFICATION, SettingKey::BING_VERIFICATION => $this->pattern($key, $value, self::FILE_KEY, 'letters, digits, "-" and "_"'),
            SettingKey::GOOGLE_GATRACKER => $this->pattern($key, $value, self::GA4, 'a Google Analytics 4 id like G-XXXXXXXXXX'),
            SettingKey::GOOGLE_ANONYMIZE_IP => $this->boolean($key, $value),
            SettingKey::DEFAULT_METAS => $this->metas($value),
            SettingKey::DEFAULT_LINKS => $this->links($value),
            // assertKnown() above refuses the others: this is a key that was added to SettingKey and not handled here.
            default => throw new LogicException(sprintf('The setting "%s" has no validation.', $key)),
        };
    }

    private function pattern(string $key, mixed $value, string $pattern, string $expected): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value) || 1 !== preg_match($pattern, $value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be %s.', $key, $expected));
        }

        return $value;
    }

    private function boolean(string $key, mixed $value): ?bool
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if (null === $bool) {
            throw new InvalidArgumentException(sprintf('"%s" must be true or false.', $key));
        }

        return $bool;
    }

    /**
     * @return array<string, string>|null
     */
    private function metas(mixed $value): ?array
    {
        if (null === $value || [] === $value) {
            return null;
        }
        if (!\is_array($value) || \count($value) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('"default_metas" must be a map of meta names to texts.');
        }
        $metas = [];
        foreach ($value as $name => $content) {
            if (!\is_string($name) || 1 !== preg_match(self::META_NAME, $name) || !\is_string($content)) {
                throw new InvalidArgumentException('"default_metas" must be a map of meta names (letters, digits, ":", "_", ".", "-") to texts.');
            }
            $metas[$name] = $content;
        }

        return $metas;
    }

    /**
     * @return array<string, array<mixed>>|null
     */
    private function links(mixed $value): ?array
    {
        if (null === $value || [] === $value) {
            return null;
        }
        if (!\is_array($value) || \count($value) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('"default_links" must be a map of link names to settings.');
        }
        $links = [];
        foreach ($value as $name => $link) {
            if (!\is_string($name) || 1 !== preg_match(self::META_NAME, $name) || !\is_array($link) || !isset($link['href']) || !\is_array($link['href'])) {
                throw new InvalidArgumentException('"default_links" must be a map of link names to {href: {…}}.');
            }
            $links[$name] = $link;
        }

        return $links;
    }

    /**
     * @return array{sitemap: list<array<string, string>>, allow: list<string>, disallow: list<string>, rules: list<array{user_agents: list<string>, allow: list<string>, disallow: list<string>}>}|null
     */
    private function robots(mixed $value): ?array
    {
        if (null === $value || [] === $value) {
            return null;
        }
        if (!\is_array($value) || [] !== array_diff(array_keys($value), ['sitemap', 'allow', 'disallow', 'rules'])) {
            throw new InvalidArgumentException('"robots" accepts only sitemap, allow, disallow and rules.');
        }

        $rules = [];
        $ruleList = $value['rules'] ?? [];
        if (!\is_array($ruleList) || \count($ruleList) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('"robots.rules" must be a list.');
        }
        foreach ($ruleList as $rule) {
            if (!\is_array($rule) || [] !== array_diff(array_keys($rule), ['user_agents', 'allow', 'disallow'])) {
                throw new InvalidArgumentException('A rule of "robots.rules" accepts only user_agents, allow and disallow.');
            }
            $agents = $this->lines($rule['user_agents'] ?? ['*'], 'robots.rules.user_agents');
            if ([] === $agents) {
                throw new InvalidArgumentException('A rule of "robots.rules" needs at least one user agent.');
            }
            $rules[] = [
                'user_agents' => $agents,
                'allow' => $this->lines($rule['allow'] ?? [], 'robots.rules.allow'),
                'disallow' => $this->lines($rule['disallow'] ?? [], 'robots.rules.disallow'),
            ];
        }

        $sitemaps = [];
        $sitemapList = $value['sitemap'] ?? [];
        if (!\is_array($sitemapList) || \count($sitemapList) > self::MAX_ITEMS) {
            throw new InvalidArgumentException('"robots.sitemap" must be a list.');
        }
        foreach ($sitemapList as $entry) {
            $sitemaps[] = $this->sitemapEntry($entry);
        }

        return [
            'sitemap' => $sitemaps,
            'allow' => $this->lines($value['allow'] ?? [], 'robots.allow'),
            'disallow' => $this->lines($value['disallow'] ?? [], 'robots.disallow'),
            'rules' => $rules,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function sitemapEntry(mixed $entry): array
    {
        if (!\is_array($entry) || 1 !== \count($entry)) {
            throw new InvalidArgumentException('Each "robots.sitemap" item is {route: name} or {url: https://…}.');
        }
        $kind = array_key_first($entry);
        $target = $entry[$kind];
        if ('route' === $kind && \is_string($target) && 1 === preg_match('/^[A-Za-z0-9_.-]{1,200}$/', $target)) {
            return ['route' => $target];
        }
        if ('url' === $kind && \is_string($target) && 1 === preg_match('#^https?://[^\s]+$#', $target) && false !== filter_var($target, FILTER_VALIDATE_URL)) {
            return ['url' => $target];
        }

        throw new InvalidArgumentException('Each "robots.sitemap" item is {route: name} or {url: https://…}.');
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $value, string $where): array
    {
        if (!\is_array($value) || \count($value) > self::MAX_ITEMS) {
            throw new InvalidArgumentException(sprintf('"%s" must be a list of texts.', $where));
        }
        $lines = [];
        foreach ($value as $line) {
            if (!\is_string($line) || '' === trim($line) || 1 === preg_match('/[\r\n\0]/', $line)) {
                throw new InvalidArgumentException(sprintf('"%s" must be a list of texts, each on one line.', $where));
            }
            $lines[] = trim($line);
        }

        return $lines;
    }
}
