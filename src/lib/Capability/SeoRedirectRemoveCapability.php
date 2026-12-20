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
final class SeoRedirectRemoveCapability extends AbstractCapability
{
    public function __construct(private readonly URLWildcardService $urlWildcardService)
    {
    }

    #[Override]
    public function name(): string
    {
        return 'seo.redirect.remove';
    }

    #[Override]
    public function summary(): string
    {
        return 'Remove a redirection (URL wildcard) by its id.';
    }

    #[Override]
    public function description(): string
    {
        return 'Deletes the URL wildcard with this id (seo.redirect.list gives the ids). Visitors of its source address stop being sent '
            .'anywhere: they get a 404 unless something else matches. It cannot be undone, but seo.redirect.add can create it again.';
    }

    #[Override]
    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['id'], 'properties' => ['id' => ['type' => 'integer', 'description' => 'Id of the redirection, as seo.redirect.list gives it']]];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::DESTRUCTIVE;
    }

    #[Override]
    public function requires(): array
    {
        return [['novaseobundle.redirects', 'remove']];
    }

    #[Override]
    public function validate(array $arguments): ?string
    {
        $id = $arguments['id'] ?? null;
        if (!\is_int($id) && !(\is_string($id) && ctype_digit($id))) {
            return '"id" must be the number of a redirection.';
        }
        if (null === $this->find((int) $id)) {
            return sprintf('There is no redirection with the id %d.', (int) $id);
        }

        return null;
    }

    #[Override]
    public function preview(array $arguments): Preview
    {
        $wildcard = $this->find((int) ($arguments['id'] ?? 0));

        return new Preview(
            $this->summary(),
            null === $wildcard ? [['Id', (string) ($arguments['id'] ?? '')]] : [
                ['Id', (string) $wildcard->id],
                ['Source', $wildcard->sourceUrl],
                ['Destination', $wildcard->destinationUrl],
                ['Type', $wildcard->forward ? 'redirect' : 'rewrite'],
            ],
            ['Visitors of the source address are no longer sent anywhere.']
        );
    }

    #[Override]
    public function execute(array $arguments): CapabilityResult
    {
        $problem = $this->validate($arguments);
        if (null !== $problem) {
            return CapabilityResult::error($problem);
        }
        $wildcard = $this->find((int) $arguments['id']);
        if (null === $wildcard) {
            return CapabilityResult::error('The redirection does not exist any more.');
        }

        try {
            $this->urlWildcardService->remove($wildcard);
        } catch (Throwable $e) {
            return CapabilityResult::error(sprintf('The redirection was not removed: %s', $e->getMessage()));
        }

        return CapabilityResult::ok(sprintf('Redirection removed: %s.', $wildcard->sourceUrl), ['id' => $wildcard->id, 'source' => $wildcard->sourceUrl]);
    }

    private function find(int $id): ?\Ibexa\Contracts\Core\Repository\Values\Content\URLWildcard
    {
        try {
            return $this->urlWildcardService->load($id);
        } catch (Throwable) {
            return null;
        }
    }
}
