<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Api;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Masilia\Contracts\IbexaSeo\Redirect\RedirectImporter;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * The import of redirections (a text file, one "source;destination" per line) and its history, for the SEO admin page.
 * Same right as the old pages: `novaseobundle.redirects` import.
 *
 * @internal
 */
final readonly class ImportApiController
{
    public function __construct(private RedirectImporter $importer, private PermissionResolver $permissionResolver)
    {
    }

    #[Route(path: '/seo/api/redirects/import', name: 'masilia_seo_api_redirects_import', methods: ['POST'])]
    public function import(Request $request): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'import')) {
            return new JsonResponse(['message' => 'Limited access.'], 403);
        }

        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            return new JsonResponse(['message' => 'Send the file as the "file" field of a multipart form.', 'problems' => [['path' => 'file', 'message' => 'A file is required.']]], 400);
        }
        if ('text/plain' !== $file->getMimeType()) {
            return new JsonResponse(['message' => 'The file must be a text file.', 'problems' => [['path' => 'file', 'message' => 'The file must be a text file (one "source;destination" per line).']]], 422);
        }

        try {
            $result = $this->importer->importUrlRedirection((string) $file->getRealPath());
        } catch (Throwable $e) {
            return new JsonResponse(['message' => $e->getMessage()], 500);
        }
        if (isset($result['errorType'])) {
            return new JsonResponse(['message' => (string) $result['errorType'], 'problems' => [['path' => 'file', 'message' => (string) $result['errorType']]]], 422);
        }

        $this->importer->saveFileHistory($file->getClientOriginalName(), (string) ($result['fileLog'] ?? ''));

        return new JsonResponse([
            'totalImported' => (int) ($result['totalImported'] ?? 0),
            'totalUrls' => (int) ($result['totalUrls'] ?? 0),
            'items' => array_map(
                static fn (array $row): array => [
                    'source' => (string) ($row['source'] ?? ''),
                    'destination' => (string) ($row['destination'] ?? ''),
                    'message' => (string) ($row['msg'] ?? ''),
                    'imported' => 'OK' === ($row['imported'] ?? null),
                ],
                array_values(array_filter((array) ($result['return'] ?? []), is_array(...)))
            ),
        ], 201);
    }

    #[Route(path: '/seo/api/redirects/imports', name: 'masilia_seo_api_redirects_imports', methods: ['GET'])]
    public function history(): JsonResponse
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'import')) {
            return new JsonResponse(['message' => 'Limited access.'], 403);
        }

        $items = [];
        foreach ($this->importer->getLogsHistory() as $log) {
            $items[] = ['id' => $log->getId(), 'name' => $log->getNameFile(), 'date' => $log->getDate()->format(DATE_ATOM)];
        }
        usort($items, static fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

        return new JsonResponse(['items' => $items]);
    }
}
