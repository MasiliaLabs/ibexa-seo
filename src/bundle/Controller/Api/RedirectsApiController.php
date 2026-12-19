<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Api;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\URLWildcardService;
use Ibexa\Contracts\Core\Repository\Values\Content\URLWildcard;
use Masilia\Contracts\IbexaSeo\Redirect\RedirectRules;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * The redirections (URL wildcards) for the SEO admin page. Same rights as the old pages: `novaseobundle.redirects` view, add, remove.
 *
 * @internal
 */
#[Route(path: '/seo/api/redirects')]
final readonly class RedirectsApiController
{
    private const int MAX_PER_PAGE = 100;

    public function __construct(private URLWildcardService $urlWildcardService, private PermissionResolver $permissionResolver)
    {
    }

    #[Route(path: '', name: 'masilia_seo_api_redirects_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'view')) {
            return self::denied();
        }

        $search = mb_strtolower(trim($request->query->getString('search')));
        $limit = max(1, min(self::MAX_PER_PAGE, $request->query->getInt('limit', 25)));
        $page = max(1, $request->query->getInt('page', 1));

        $matching = [];
        foreach ($this->urlWildcardService->loadAll() as $wildcard) {
            if ('' === $search || str_contains(mb_strtolower($wildcard->sourceUrl.' '.$wildcard->destinationUrl), $search)) {
                $matching[] = $wildcard;
            }
        }

        return new JsonResponse([
            'items' => array_map(self::row(...), \array_slice($matching, ($page - 1) * $limit, $limit)),
            'total' => \count($matching),
            'page' => $page,
            'limit' => $limit,
        ]);
    }

    #[Route(path: '', name: 'masilia_seo_api_redirects_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'add')) {
            return self::denied();
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return new JsonResponse(['message' => 'The body must be a JSON object.'], 400);
        }
        $source = \is_string($data['source'] ?? null) ? trim($data['source']) : '';
        $destination = \is_string($data['destination'] ?? null) ? trim($data['destination']) : '';
        $type = \is_string($data['type'] ?? null) ? $data['type'] : RedirectRules::REDIRECT;

        $errors = RedirectRules::problems($source, $destination, $type, $this->isSource(...));
        if ([] !== $errors) {
            return new JsonResponse(['message' => 'The redirection is not valid.', 'problems' => self::problems($errors)], 422);
        }

        try {
            $wildcard = $this->urlWildcardService->create($source, $destination, RedirectRules::REWRITE !== $type);
        } catch (Throwable $e) {
            return new JsonResponse(['message' => $e->getMessage()], 422);
        }

        return new JsonResponse(self::row($wildcard), 201);
    }

    #[Route(path: '/{id}', name: 'masilia_seo_api_redirects_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'remove')) {
            return self::denied();
        }

        try {
            $wildcard = $this->urlWildcardService->load($id);
        } catch (Throwable) {
            return new JsonResponse(['message' => sprintf('There is no redirection with the id %d.', $id)], 404);
        }
        $this->urlWildcardService->remove($wildcard);

        return new JsonResponse(['id' => $id]);
    }

    private function isSource(string $address): bool
    {
        try {
            $this->urlWildcardService->translate($address);
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    /** @return array{id: int, source: string, destination: string, type: string} */
    private static function row(URLWildcard $wildcard): array
    {
        return [
            'id' => $wildcard->id,
            'source' => $wildcard->sourceUrl,
            'destination' => $wildcard->destinationUrl,
            'type' => $wildcard->forward ? RedirectRules::REDIRECT : RedirectRules::REWRITE,
        ];
    }

    /**
     * @param array<string, string> $errors message by field
     *
     * @return list<array{path: string, message: string}>
     */
    private static function problems(array $errors): array
    {
        $problems = [];
        foreach ($errors as $path => $message) {
            $problems[] = ['path' => $path, 'message' => $message];
        }

        return $problems;
    }

    private static function denied(): JsonResponse
    {
        return new JsonResponse(['message' => 'Limited access.'], 403);
    }
}
