<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Capability\Site;

use Masilia\Contracts\IbexaAi\Os\AbstractCapability;
use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaSeo\Access\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Lib\IbexaSeo\Access\SiteScope;
use Override;

/**
 * A capability that works on the SEO settings of one site. The roles can limit `masilia_seo` to some sites, so the site is looked up
 * through {@see SiteScope}: a site that the roles do not allow, or that does not exist, is answered as one thing, before and again when
 * the capability runs.
 *
 * @internal
 */
abstract class SeoSiteCapability extends AbstractCapability
{
    public function __construct(protected readonly SiteScope $scope)
    {
    }

    /** "view" or "manage": the function of the policy `masilia_seo` the user needs. */
    abstract protected function permission(): string;

    /**
     * @param array<string, mixed> $arguments
     */
    abstract protected function run(Site $site, array $arguments): CapabilityResult;

    #[Override]
    public function requires(): array
    {
        return [['masilia_seo', $this->permission()]];
    }

    /**
     * What every capability of a site takes.
     *
     * @return array<string, mixed>
     */
    protected static function siteProperty(): array
    {
        return ['type' => 'string', 'description' => 'Identifier of the site, as the registry of sites gives it'];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @throws SiteNotAllowed
     */
    protected function site(array $arguments): Site
    {
        return $this->scope->assert(\is_string($arguments['site'] ?? null) ? $arguments['site'] : '', $this->permission());
    }

    /**
     * A problem the schema cannot see, found without writing anything. Null when the call can go ahead.
     *
     * @param array<string, mixed> $arguments
     */
    protected function problem(Site $site, array $arguments): ?string
    {
        return null;
    }

    /**
     * What the call will do to the site, for the person who approves it. Nothing is written.
     *
     * @param array<string, mixed> $arguments
     */
    protected function previewFor(Site $site, array $arguments): Preview
    {
        return new Preview($this->summary(), [self::siteRow($site)]);
    }

    final public function validate(array $arguments): ?string
    {
        try {
            return $this->problem($this->site($arguments), $arguments);
        } catch (SiteNotAllowed $e) {
            return $e->getMessage();
        }
    }

    final public function preview(array $arguments): Preview
    {
        return $this->previewFor($this->site($arguments), $arguments);
    }

    final public function execute(array $arguments): CapabilityResult
    {
        try {
            $site = $this->site($arguments);
        } catch (SiteNotAllowed $e) {
            return CapabilityResult::error($e->getMessage());
        }

        return $this->run($site, $arguments);
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected static function siteRow(Site $site): array
    {
        return ['Site', sprintf('%s (%s)', $site->name, $site->identifier)];
    }
}
