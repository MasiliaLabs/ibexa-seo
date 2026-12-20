<?php

/**
 * NovaeZSEOBundle RedirectController.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Controller\Admin;

use Ibexa\Contracts\AdminUi\Controller\Controller;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Masilia\Contracts\IbexaSeo\Redirect\RedirectImporter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * The old pages of the redirections now live in the SEO page (`masilia_seo_page`): their routes stay, and send the visitor there.
 * Only the download of the log of an import is still served from here.
 */
#[Route(path: '/novaseo/redirect')]
class RedirectController extends Controller
{
    public function __construct(
        protected PermissionResolver $permissionResolver,
        protected RedirectImporter $importUrlsHelper,
    ) {
    }

    #[Route(path: '/list', name: 'novaseo_redirect_list')]
    public function listAction(): RedirectResponse
    {
        return $this->redirectToRoute('masilia_seo_page');
    }

    #[Route(path: '/url-redirect-import', name: 'novactive_platform_admin_ui.import-redirect-url')]
    public function importAction(): RedirectResponse
    {
        return $this->redirectToRoute('masilia_seo_page');
    }

    #[Route(path: '/history-import-redirect-url', name: 'novactive_platform_admin_ui.history-import-redirect-url')]
    public function historyUrlsImported(): RedirectResponse
    {
        return $this->redirectToRoute('masilia_seo_page');
    }

    #[Route(path: '/download-log-redirect-url/{id}', name: 'novactive_platform_admin_ui.download-log-redirect-url')]
    public function downloadAction(int $id): Response
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'import')) {
            throw new AccessDeniedException('Limited access !!!');
        }
        $file = $this->importUrlsHelper->downloadFile($id);
        if (null !== $file && '' !== $file['content']) {
            $response = new Response($file['content']);
            $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $file['name']));
            $response->headers->set('Cache-Control', 'private');
            $response->headers->set('Content-type', 'application/octet-stream');

            return $response;
        }

        return $this->redirectToRoute('masilia_seo_page');
    }
}
