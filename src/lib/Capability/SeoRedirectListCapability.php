<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Capability;

use Ibexa\Contracts\Core\Repository\URLWildcardService;
use Masilia\Contracts\IbexaAi\Os\AbstractCapability;
use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Override;

/** @internal */
final class SeoRedirectListCapability extends AbstractCapability
{
    private const int MAX = 200;

    public function __construct(private readonly URLWildcardService $urlWildcardService)
    {
    }

    #[Override]
    public function name(): string
    {
        return 'seo.redirect.list';
    }

    #[Override]
    public function summary(): string
    {
        return 'List the redirections (URL wildcards) of the site, with the source, the destination and whether it is a redirect or a rewrite.';
    }

    #[Override]
    public function description(): string
    {
        return 'Lists the URL wildcards that the SEO admin page manages. Each item is {id, source, destination, type}: type "redirect" sends the '
            .'visitor to the destination (forward), "rewrite" serves it without changing the address. Optional "search" keeps the items '
            .'whose source or destination contains the text. At most 200 items come back (truncated=true says there are more).';
    }

    #[Override]
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => ['search' => ['type' => 'string', 'description' => 'Text to look for in the source or the destination']]];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::READ;
    }

    #[Override]
    public function requires(): array
    {
        return [['novaseobundle.redirects', 'view']];
    }

    #[Override]
    public function examples(): array
    {
        return [['description' => 'Redirections that mention the old blog', 'arguments' => ['search' => '/blog']]];
    }

    #[Override]
    public function execute(array $arguments): CapabilityResult
    {
        $search = isset($arguments['search']) && \is_string($arguments['search']) ? mb_strtolower(trim($arguments['search'])) : '';

        $items = [];
        $total = 0;
        foreach ($this->urlWildcardService->loadAll() as $wildcard) {
            if ('' !== $search && !str_contains(mb_strtolower($wildcard->sourceUrl.' '.$wildcard->destinationUrl), $search)) {
                continue;
            }
            ++$total;
            if (\count($items) < self::MAX) {
                $items[] = [
                    'id' => $wildcard->id,
                    'source' => $wildcard->sourceUrl,
                    'destination' => $wildcard->destinationUrl,
                    'type' => $wildcard->forward ? 'redirect' : 'rewrite',
                ];
            }
        }

        return CapabilityResult::ok(sprintf('%d redirection(s).', $total), ['items' => $items, 'total' => $total, 'truncated' => $total > self::MAX]);
    }
}
