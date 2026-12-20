<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Api;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Contracts\IbexaSeo\Image\ImageMeta;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaResolver;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * What the edit form of a content shows for an image meta (`og:image`, `twitter:image`): the image the editor chose, and the
 * image the page uses when the meta stays empty.
 *
 * It is asked by whoever edits a content, not only by the SEO administrators: the right is the one to edit content, and the
 * resolver reads the image with the rights of the current user (a content they cannot read is not found).
 *
 * @internal
 */
final readonly class ImageMetaApiController
{
    public function __construct(private ImageMetaResolver $resolver, private PermissionResolver $permissionResolver, private ConfigResolverInterface $configResolver)
    {
    }

    #[Route(path: '/seo/api/image-meta', name: 'masilia_seo_api_image_meta', methods: ['GET'])]
    public function chosen(Request $request): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('content', 'edit')) {
            return new JsonResponse(['message' => 'Limited access.'], 403);
        }

        $contentId = $this->id($request->query->all()['contentId'] ?? null);
        $view = null === $contentId ? null : $this->resolver->forContent($contentId, ImageMetaResolver::DEFAULT_VARIATION, $this->id($request->query->all()['editedContentId'] ?? null));

        return $this->answer($view);
    }

    #[Route(path: '/seo/api/image-meta/automatic', name: 'masilia_seo_api_image_meta_automatic', methods: ['GET'])]
    public function automatic(Request $request): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('content', 'edit')) {
            return new JsonResponse(['message' => 'Limited access.'], 403);
        }

        // A content that does not exist yet has no id: only the root content of the site can answer.
        $query = $request->query->all();
        $metaName = \is_string($query['meta'] ?? null) && '' !== $query['meta'] ? $query['meta'] : 'og:image';
        // Only the metas that the configuration declares `type: image` can be asked for.
        $metas = $this->configResolver->getParameter('fieldtype_metas', 'masilia_ibexa_seo');
        if (ImageMeta::TYPE !== ($metas[$metaName]['type'] ?? null)) {
            return new JsonResponse(['message' => 'Not an image meta.'], 404);
        }
        $view = $this->resolver->automaticFor($this->id($query['editedContentId'] ?? null), $metaName);

        return $this->answer($view);
    }

    private function answer(?ImageMetaView $view): JsonResponse
    {
        return null === $view
            ? new JsonResponse(['message' => 'No image.'], 404)
            : new JsonResponse($view->toArray());
    }

    private function id(mixed $value): ?int
    {
        return \is_string($value) && ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }
}
