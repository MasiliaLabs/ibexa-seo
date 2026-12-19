<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Admin;

use Ibexa\Contracts\AdminUi\Controller\Controller;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The SEO admin page: a React application that loads its data from the JSON API (`Controller/Api`).
 *
 * @internal
 */
final class SeoPageController extends Controller
{
    public function __construct(private readonly PermissionResolver $permissionResolver)
    {
    }

    #[Route(path: '/seo', name: 'masilia_seo_page', methods: ['GET'])]
    public function page(): Response
    {
        // The tab of the settings of a site needs masilia/ibexa-sites: without it the page has the redirections and the check only.
        return $this->render('@ibexadesign/seo/page.html.twig', ['with_settings' => interface_exists(SiteRegistry::class), 'with_import' => $this->permissionResolver->hasAccess('novaseobundle.redirects', 'import')]);
    }
}
