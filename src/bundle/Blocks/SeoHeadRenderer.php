<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Blocks;

use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Core\MVC\Symfony\View\ContentView;
use Masilia\Contracts\IbexaBlocks\SeoHead;
use Override;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

/**
 * The SEO part of the `<head>` for the layout of masilia/ibexa-blocks: the same template as the one of the Ibexa views, given the page that
 * is shown. The page is the one of the request; what the layout hands over as `content` is used only when the request has none.
 *
 * @internal
 */
final readonly class SeoHeadRenderer implements SeoHead
{
    public const string TEMPLATE = '@MasiliaIbexaSeo/seometas_head.html.twig';

    public function __construct(private Environment $twig, private RequestStack $requests)
    {
    }

    #[Override]
    public function render(?object $content = null): string
    {
        // The page that is shown is the one of the request. What the layout holds as `content` can be another content (the layout of the
        // site is a content of its own): it is used only when the request has no view of a content.
        $view = $this->requests->getCurrentRequest()?->attributes->get('view');
        $page = $view instanceof ContentView ? $view->getContent() : $content;
        $location = $view instanceof ContentView ? $view->getLocation() : null;

        // A variable that is null still passes `is defined` in Twig, and the template then reads `location.isDraft`: only what exists is given.
        $variables = [];
        if ($page instanceof Content) {
            $variables['content'] = $page;
        }
        if (null !== $location) {
            $variables['location'] = $location;
        }

        return $this->twig->render(self::TEMPLATE, $variables);
    }
}
