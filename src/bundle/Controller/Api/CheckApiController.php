<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Api;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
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
    public function __construct(private Checker $checker, private PermissionResolver $permissionResolver)
    {
    }

    #[Route(path: '/seo/api/check', name: 'masilia_seo_api_check', methods: ['GET'])]
    public function check(): JsonResponse
    {
        // The same rights as the menu item: who may see the redirections or the SEO settings of a site.
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'view') && !$this->permissionResolver->hasAccess('masilia_seo', 'view')) {
            return new JsonResponse(['message' => 'Limited access.'], 403);
        }

        return new JsonResponse(['findings' => array_map(
            static fn (Finding $finding): array => ['level' => $finding->level, 'message' => $finding->message],
            $this->checker->check(false)
        )]);
    }
}
