<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Capability;

use Masilia\Contracts\IbexaAi\Os\AbstractCapability;
use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSeo\Check\Checker;
use Override;

/** @internal */
final class SeoCheckCapability extends AbstractCapability
{
    public function __construct(private readonly Checker $checker)
    {
    }

    #[Override]
    public function name(): string
    {
        return 'seo.check';
    }

    #[Override]
    public function summary(): string
    {
        return 'Check the SEO set-up: tables of the metas, orphan rows, content types with a metas field and the patterns of its metas.';
    }

    #[Override]
    public function description(): string
    {
        return 'Runs the same check as the command masilia:seo:check, without fixing anything: findings is a list of {level, message} '
            .'(level: error, warning or note). ok=false when there is at least one error. Use it before telling the user that the SEO '
            .'of the site is set up, and report each finding. Deleting orphan rows is not available here: it is the command with --fix.';
    }

    #[Override]
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass()];
    }

    #[Override]
    public function risk(): Risk
    {
        return Risk::READ;
    }

    #[Override]
    public function execute(array $arguments): CapabilityResult
    {
        $findings = [];
        $errors = 0;
        foreach ($this->checker->check(false) as $finding) {
            $findings[] = ['level' => $finding->level, 'message' => $finding->message];
            if ('error' === $finding->level) {
                ++$errors;
            }
        }

        return CapabilityResult::ok(
            0 === $errors ? sprintf('SEO check: no error (%d finding(s)).', \count($findings)) : sprintf('SEO check: %d error(s).', $errors),
            ['ok' => 0 === $errors, 'findings' => $findings]
        );
    }
}
