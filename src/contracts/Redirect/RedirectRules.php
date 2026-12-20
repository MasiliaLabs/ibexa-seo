<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Redirect;

/**
 * What a redirection (URL wildcard) must be, shared by the admin page and the assistant so that both refuse the same things.
 */
final class RedirectRules
{
    public const string REDIRECT = 'redirect';
    public const string REWRITE = 'rewrite';

    private const string SOURCE = '#^/[^\s]*$#';
    private const string DESTINATION = '#^(/|https?://)[^\s]*$#';

    /**
     * @param callable(string): bool $isSource tells whether an address is already the source of a redirection
     *
     * @return array<string, string> problems by field ("source", "destination", "type"); empty when the redirection is valid
     */
    public static function problems(string $source, string $destination, string $type, callable $isSource): array
    {
        $problems = [];
        if (1 !== preg_match(self::SOURCE, $source)) {
            $problems['source'] = '"source" must be an address of the site that starts with "/", without spaces.';
        }
        if (1 !== preg_match(self::DESTINATION, $destination)) {
            $problems['destination'] = '"destination" must start with "/" or be a full http(s) address, without spaces.';
        } elseif ($source === $destination) {
            $problems['destination'] = 'The source and the destination are the same address.';
        }
        if (self::REDIRECT !== $type && self::REWRITE !== $type) {
            $problems['type'] = '"type" must be "redirect" or "rewrite".';
        }
        if (!isset($problems['destination']) && $isSource($destination)) {
            $problems['destination'] = sprintf('The destination "%s" is already the source of a redirection: that would chain two redirections.', $destination);
        }

        return $problems;
    }
}
