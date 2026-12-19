<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Blocks;

use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Core\MVC\Symfony\View\ContentView;
use Ibexa\Core\Repository\Values\Content\Location;
use Masilia\Bundle\IbexaSeo\Blocks\SeoHeadRenderer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class SeoHeadRendererTest extends TestCase
{
    private function renderer(?Request $request): SeoHeadRenderer
    {
        $stack = new RequestStack();
        if ($request instanceof Request) {
            $stack->push($request);
        }

        // The template just says what it was given: the real one needs the whole Ibexa Twig.
        return new SeoHeadRenderer(
            new Environment(new ArrayLoader([SeoHeadRenderer::TEMPLATE => '{{ content is defined ? content.marker : "none" }}|{{ location is defined ? location.id : "none" }}'])),
            $stack
        );
    }

    private function content(string $marker): Content
    {
        $content = $this->createStub(Content::class);
        $content->method('__get')->willReturnCallback(static fn (string $property): ?string => 'marker' === $property ? $marker : null);
        $content->method('__isset')->willReturn(true);

        return $content;
    }

    private function requestOf(Content $content, int $locationId): Request
    {
        $view = new ContentView();
        $view->setContent($content);
        $view->setLocation(new Location(['id' => $locationId]));
        $request = new Request();
        $request->attributes->set('view', $view);

        return $request;
    }

    public function testThePageOfTheRequestWinsOverWhatTheLayoutHolds(): void
    {
        $renderer = $this->renderer($this->requestOf($this->content('page'), 7));

        self::assertSame('page|7', $renderer->render($this->content('layout')));
        self::assertSame('page|7', $renderer->render(new \stdClass()));
        self::assertSame('page|7', $renderer->render());
    }

    public function testWithoutAViewTheContentOfTheLayoutIsUsedOnlyWhenItIsAContent(): void
    {
        self::assertSame('layout|none', $this->renderer(new Request())->render($this->content('layout')));
        self::assertSame('none|none', $this->renderer(new Request())->render(new \stdClass()));
        self::assertSame('none|none', $this->renderer(null)->render());
    }

    public function testWhatDoesNotExistIsNotDefinedForTheTemplate(): void
    {
        // The real template tests `location is defined` and then reads `location.isDraft`: a null would pass the first and break the second.
        $view = new ContentView();
        $view->setContent($this->content('page'));
        $request = new Request();
        $request->attributes->set('view', $view);

        self::assertSame('page|none', $this->renderer($request)->render());
    }
}
