<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Api;

use Masilia\Contracts\IbexaSeo\Check\Checker;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The preview of the SEO page: what `masilia:seo:check` finds, without fixing anything.
 *
 * @internal
 */
final readonly class CheckApiController
{
    public function __construct(private Checker $checker)
    {
    }

    #[Route(path: '/seo/api/check', name: 'masilia_seo_api_check', methods: ['GET'])]
    public function check(): JsonResponse
    {
        return new JsonResponse(['findings' => array_map(
            static fn (Finding $finding): array => ['level' => $finding->level, 'message' => $finding->message],
            $this->checker->check(false)
        )]);
    }
}
