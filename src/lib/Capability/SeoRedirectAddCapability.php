<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Capability;

use Ibexa\Contracts\Core\Repository\URLWildcardService;
use Masilia\Contracts\IbexaAi\Os\AbstractCapability;
use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Override;
use Throwable;

/** @internal */
final class SeoRedirectAddCapability extends AbstractCapability
{
    private const string SOURCE = '#^/[^\s]*$#';
    private const string DESTINATION = '#^(/|https?://)[^\s]*$#';

    public function __construct(private readonly URLWildcardService $urlWildcardService)
    {
    }

    #[Override]
    public function name(): string
    {
        return 'seo.redirect.add';
    }

    #[Override]
    public function summary(): string
    {
        return 'Add a redirection (URL wildcard): visitors of the source address are sent to the destination.';
    }

    #[Override]
    public function description(): string
    {
        return 'Creates a URL wildcard, the same as the SEO admin page. source is an address of the site that starts with "/" (it may contain '
            .'"*", and the destination may then use {1}, {2}… for what the stars matched); destination starts with "/" or is a full http(s) address. '
            .'type "redirect" (default) sends the visitor to the destination (a 301), "rewrite" serves the destination under the source address. '
            .'Refused when source equals destination or when the destination is itself the source of another redirection (a chain).';
    }

    #[Override]
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['source', 'destination'],
            'properties' => [
                'source' => ['type' => 'string', 'description' => 'Address to redirect, starting with "/" (may contain *)'],
                'destination' => ['type' => 'string', 'description' => 'Where it goes: "/path" (may use {1}) or https://…'],
                'type' => ['type' => 'string', 'enum' => ['redirect', 'rewrite'], 'description' => 'redirect (default) or rewrite'],
            ],
        ];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::WRITE;
    }

    #[Override]
    public function requires(): array
    {
        return [['novaseobundle.redirects', 'add']];
    }

    #[Override]
    public function examples(): array
    {
        return [['description' => 'Send an old section to its new place', 'arguments' => ['source' => '/blog/*', 'destination' => '/news/{1}', 'type' => 'redirect']]];
    }

    #[Override]
    public function validate(array $arguments): ?string
    {
        $source = self::text($arguments['source'] ?? null);
        $destination = self::text($arguments['destination'] ?? null);
        $type = $arguments['type'] ?? 'redirect';

        if (1 !== preg_match(self::SOURCE, $source)) {
            return '"source" must be an address of the site that starts with "/", without spaces.';
        }
        if (1 !== preg_match(self::DESTINATION, $destination)) {
            return '"destination" must start with "/" or be a full http(s) address, without spaces.';
        }
        if ($source === $destination) {
            return 'The source and the destination are the same address.';
        }
        if ('redirect' !== $type && 'rewrite' !== $type) {
            return '"type" must be "redirect" or "rewrite".';
        }
        if ($this->resolves($destination)) {
            return sprintf('The destination "%s" is already the source of a redirection: that would chain two redirections.', $destination);
        }

        return null;
    }

    #[Override]
    public function preview(array $arguments): Preview
    {
        return new Preview($this->summary(), [
            ['Source', self::text($arguments['source'] ?? null)],
            ['Destination', self::text($arguments['destination'] ?? null)],
            ['Type', 'rewrite' === ($arguments['type'] ?? null) ? 'rewrite (served under the source address)' : 'redirect (visitors are sent to the destination)'],
        ]);
    }

    #[Override]
    public function execute(array $arguments): CapabilityResult
    {
        $problem = $this->validate($arguments);
        if (null !== $problem) {
            return CapabilityResult::error($problem);
        }

        $source = self::text($arguments['source'] ?? null);
        $destination = self::text($arguments['destination'] ?? null);
        $forward = 'rewrite' !== ($arguments['type'] ?? 'redirect');
        try {
            $wildcard = $this->urlWildcardService->create($source, $destination, $forward);
        } catch (Throwable $e) {
            return CapabilityResult::error(sprintf('The redirection was not created: %s', $e->getMessage()));
        }

        return CapabilityResult::ok(
            sprintf('Redirection created: %s → %s.', $source, $destination),
            ['id' => $wildcard->id, 'source' => $wildcard->sourceUrl, 'destination' => $wildcard->destinationUrl, 'type' => $wildcard->forward ? 'redirect' : 'rewrite']
        );
    }

    private function resolves(string $address): bool
    {
        try {
            $this->urlWildcardService->translate($address);
        } catch (Throwable) {
            // Nothing translates this address: it is not the source of a redirection.
            return false;
        }

        return true;
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? trim($value) : '';
    }
}
