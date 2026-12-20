<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Controller\Api;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Bundle\IbexaSeo\Controller\Api\ImageMetaApiController;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaResolver;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaView;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/** The form of an editor asks which image a meta shows: only who may edit content gets an answer, and only about what they can read. */
final class ImageMetaApiControllerTest extends TestCase
{
    /** @var list<array{string, mixed}> what the resolver was asked */
    private array $asked = [];

    private function controller(bool $allowed = true, ?ImageMetaView $answer = null): ImageMetaApiController
    {
        $permissions = $this->createStub(PermissionResolver::class);
        $permissions->method('hasAccess')->willReturnCallback(static fn (string $module, string $function): bool => $allowed && 'content' === $module && 'edit' === $function);

        $resolver = new class($this->asked, $answer) implements ImageMetaResolver {
            /** @param list<array{string, mixed}> $asked */
            public function __construct(private array &$asked, private readonly ?ImageMetaView $answer)
            {
            }

            public function forContent(int $contentId, string $variation = self::DEFAULT_VARIATION, ?int $editedContentId = null): ?ImageMetaView
            {
                $this->asked[] = ['chosen', $contentId];

                return $this->answer;
            }

            public function automaticFor(?int $editedContentId, string $metaName = 'og:image'): ?ImageMetaView
            {
                $this->asked[] = ['automatic', [$editedContentId, $metaName]];

                return $this->answer;
            }
        };

        $config = $this->createStub(ConfigResolverInterface::class);
        $config->method('getParameter')->willReturn([
            'og:image' => ['type' => 'image'],
            'twitter:image' => ['type' => 'image'],
            'og:title' => ['type' => 'text'],
            'cover' => [],
        ]);

        return new ImageMetaApiController($resolver, $permissions, $config);
    }

    public function testWithoutTheRightToEditContentBothEndpointsAreRefusedAndNothingIsRead(): void
    {
        $controller = $this->controller(false, new ImageMetaView('/a.jpg', 'A'));

        self::assertSame(403, $controller->chosen(new Request(['contentId' => '5']))->getStatusCode());
        self::assertSame(403, $controller->automatic(new Request(['editedContentId' => '5']))->getStatusCode());
        self::assertSame([], $this->asked);
    }

    public function testTheChosenImageIsAnswered(): void
    {
        $view = new ImageMetaView('/var/social_network_image/a.jpg', 'Logo', 1200, 630);

        $response = $this->controller(true, $view)->chosen(new Request(['contentId' => '5']));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($view->toArray(), json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR));
        self::assertSame([['chosen', 5]], $this->asked);
    }

    public function testAContentWithoutAnImageOrThatIsNotReadableIs404AndAMissingOrBadIdIsNeverLookedUp(): void
    {
        $controller = $this->controller();

        self::assertSame(404, $controller->chosen(new Request(['contentId' => '5']))->getStatusCode());
        foreach ([[], ['contentId' => 'abc'], ['contentId' => '-3'], ['contentId' => '0'], ['contentId' => ['x']]] as $query) {
            self::assertSame(404, $controller->chosen(new Request($query))->getStatusCode());
        }
        self::assertSame([['chosen', 5]], $this->asked);
    }

    public function testTheAutomaticImageIsAskedForTheEditedContentOrForTheRootWhenTheContentIsNew(): void
    {
        $view = new ImageMetaView('/home.jpg', 'Home', null, null, ImageMetaView::SOURCE_ROOT);
        $controller = $this->controller(true, $view);

        self::assertSame(200, $controller->automatic(new Request(['editedContentId' => '30', 'meta' => 'twitter:image']))->getStatusCode());
        self::assertSame(200, $controller->automatic(new Request())->getStatusCode());
        self::assertSame([['automatic', [30, 'twitter:image']], ['automatic', [null, 'og:image']]], $this->asked);
    }

    public function testNoAutomaticImageIs404(): void
    {
        self::assertSame(404, $this->controller()->automatic(new Request(['editedContentId' => '30']))->getStatusCode());
    }

    public function testOnlyAnImageMetaCanBeAskedFor(): void
    {
        $view = new ImageMetaView('/home.jpg', 'Home', null, null, ImageMetaView::SOURCE_ROOT);

        $response = $this->controller(true, $view)->automatic(new Request(['meta' => 'og:title']));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame([], $this->asked);
    }

    public function testAMetaWithoutTheImageTypeIsRefusedWhateverItsName(): void
    {
        $view = new ImageMetaView('/home.jpg', 'Home', null, null, ImageMetaView::SOURCE_ROOT);

        self::assertSame(404, $this->controller(true, $view)->automatic(new Request(['meta' => 'cover']))->getStatusCode());
        self::assertSame(404, $this->controller(true, $view)->automatic(new Request(['meta' => 'unknown']))->getStatusCode());
        self::assertSame([], $this->asked);
    }
}
