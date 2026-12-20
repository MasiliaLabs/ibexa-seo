<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Image;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Contracts\Core\Variation\Values\ImageVariation;
use Ibexa\Contracts\Core\Variation\VariationHandler;
use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\FieldType\ImageAsset\Value as ImageAssetValue;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\Base\Exceptions\UnauthorizedException;
use Ibexa\Core\FieldType\TextLine\Value as TextLineValue;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Ibexa\Core\MVC\Symfony\SiteAccess\SiteAccessServiceInterface;
use Masilia\Contracts\IbexaSeo\FieldType\Value as MetasFieldValue;
use Masilia\Contracts\IbexaSeo\Image\ImageMetaView;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\Contracts\IbexaSeo\Meta;
use Masilia\Contracts\IbexaSeo\MetaResolver;
use Masilia\Lib\IbexaSeo\Image\ImageMetaResolver;
use PHPUnit\Framework\TestCase;

/** What the form of the editor previews for an image meta: the chosen image, and what the page uses when the meta is empty. */
final class ImageMetaResolverTest extends TestCase
{
    private const int ROOT_LOCATION = 2;

    /** @var array<int, Content|null|string> content by id (a string = the exception it throws: 'denied' or 'missing') */
    private array $contents = [];

    /** @var array<int, string|null> what the pattern resolves to, by content id */
    private array $resolved = [];

    private ?string $variationFails = null;

    /** @var array<string, int> root location of each siteaccess ('admin' is the admin's root) */
    private array $siteAccessRoots = [];

    /** @var array<int, int> main location of each content, by content id */
    private array $mainLocations = [];

    /** @var array<int, string> path of each location, by location id */
    private array $paths = [];

    /** @var array<int, int> the content id behind a location id (the root content is 1 by default) */
    private array $rootContentIds = [];

    private function content(int $id, string $name, array $fieldValues = []): Content
    {
        $fields = [];
        foreach ($fieldValues as $identifier => $value) {
            $fields[] = new Field(['fieldDefIdentifier' => $identifier, 'languageCode' => 'eng-GB', 'value' => $value]);
        }

        $content = $this->createStub(Content::class);
        $content->method('getId')->willReturn($id);
        $content->method('getName')->willReturn($name);
        $content->method('getFields')->willReturn($fields);
        $info = $this->createStub(ContentInfo::class);
        $info->method('getMainLocationId')->willReturn($this->mainLocations[$id] ?? null);
        $version = $this->createStub(VersionInfo::class);
        $version->method('getContentInfo')->willReturn($info);
        $content->method('getVersionInfo')->willReturn($version);

        return $this->contents[$id] = $content;
    }

    private function image(string $uri = 'var/storage/images/a.jpg'): ImageValue
    {
        return new ImageValue(['id' => $uri, 'fileName' => 'a.jpg', 'uri' => $uri, 'fileSize' => 1]);
    }

    private function registry(): SiteRegistry
    {
        $site = new Site('africa_group', 'Africa', SiteStatus::Active, 50, 'africa', [new SiteAccessDefinition('africa', ['eng-GB'], 'africa.example.org')]);
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([$site]);

        return $registry;
    }

    private function resolver(): ImageMetaResolver
    {
        $contents = $this->createStub(ContentService::class);
        $contents->method('loadContent')->willReturnCallback(function (int $id): Content {
            $found = $this->contents[$id] ?? 'missing';
            if ('denied' === $found) {
                throw new UnauthorizedException('content', 'read');
            }
            if (!$found instanceof Content) {
                throw new NotFoundException('content', (string) $id);
            }

            return $found;
        });

        $locations = $this->createStub(LocationService::class);
        $locations->method('loadLocation')->willReturnCallback(function (int $id): Location {
            $location = $this->createStub(Location::class);
            $location->method('getPathString')->willReturn($this->paths[$id] ?? '/1/'.$id.'/');
            $location->method('getContent')->willReturn($this->contents[$this->rootContentIds[$id] ?? 1] ?? throw new NotFoundException('location', (string) $id));

            return $location;
        });

        $variations = $this->createStub(VariationHandler::class);
        $variations->method('getVariation')->willReturnCallback(function (Field $field, $version, string $name): ImageVariation {
            if (null !== $this->variationFails) {
                throw new \RuntimeException($this->variationFails);
            }

            return new ImageVariation(['uri' => '/var/'.$name.'/'.basename((string) $field->value->uri), 'width' => 1200, 'height' => 630, 'name' => $name]);
        });

        $metaResolver = $this->createStub(MetaResolver::class);
        $metaResolver->method('resolveMeta')->willReturnCallback(function (Meta $meta, Content $content): bool {
            $answer = $this->resolved[$content->getId()] ?? null;
            if (null !== $answer) {
                $meta->setContent($answer);
            }

            return null !== $answer;
        });

        $config = $this->createStub(ConfigResolverInterface::class);
        $config->method('getParameter')->willReturnCallback(fn (string $name, ?string $namespace = null, ?string $scope = null) => match ($name) {
            'fieldtype_metas' => ['og:image' => ['default_pattern' => '<image|picture>']],
            'content.tree_root.location_id' => null === $scope ? self::ROOT_LOCATION : ($this->siteAccessRoots[$scope] ?? null),
            default => null,
        });

        $siteAccesses = $this->createStub(SiteAccessServiceInterface::class);
        $siteAccesses->method('getAll')->willReturn(array_map(static fn (string $name): SiteAccess => new SiteAccess($name), array_keys($this->siteAccessRoots)));

        return new ImageMetaResolver($contents, $locations, $variations, $metaResolver, $config, $siteAccesses, $this->registry());
    }

    public function testTheImageOfAChosenContentIsGivenAsTheVariationForSocialNetworks(): void
    {
        $this->content(10, 'Logo', ['image' => $this->image('var/storage/images/logo.png')]);

        $view = $this->resolver()->forContent(10);

        self::assertEquals(new ImageMetaView('/var/social_network_image/logo.png', 'Logo', 1200, 630, ImageMetaView::SOURCE_OWN), $view);
    }

    public function testAnImageAssetTakesTheImageOfTheContentItPointsTo(): void
    {
        $this->content(20, 'Photo', ['image' => $this->image('var/storage/images/photo.jpg')]);
        $this->content(21, 'Page', ['asset' => new ImageAssetValue(20)]);

        $view = $this->resolver()->forContent(21);

        self::assertSame('/var/social_network_image/photo.jpg', $view?->url);
        // The name is the one of the content that holds the picture.
        self::assertSame('Photo', $view->name);
    }

    public function testAContentWithoutAnImageOrThatTheUserCannotReadOrThatDoesNotExistGivesNull(): void
    {
        $this->content(11, 'Text only', ['title' => new TextLineValue('x')]);
        $this->contents[12] = 'denied';

        $resolver = $this->resolver();

        self::assertNull($resolver->forContent(11));
        self::assertNull($resolver->forContent(12));
        self::assertNull($resolver->forContent(13));
    }

    public function testAnImageThatIsNotOnTheDiskGivesNullAndNoException(): void
    {
        $this->content(10, 'Logo', ['image' => $this->image()]);
        $this->variationFails = 'source image not found';

        self::assertNull($this->resolver()->forContent(10));
    }

    public function testTheAutomaticImageIsTheOneOfTheContentBeingEdited(): void
    {
        $this->content(1, 'Home');
        $this->content(30, 'Article');
        $this->resolved = [30 => '/var/site/storage/images/article.jpg', 1 => '/var/site/storage/images/home.jpg'];

        $view = $this->resolver()->automaticFor(30);

        self::assertEquals(new ImageMetaView('/var/site/storage/images/article.jpg', 'Article', null, null, ImageMetaView::SOURCE_CONTENT), $view);
    }

    public function testWhenTheContentHasNoImageTheRootOfTheSiteGivesIt(): void
    {
        $this->content(1, 'Home');
        $this->content(30, 'Article');
        $this->resolved = [1 => 'https://example.org/var/site/storage/images/home.jpg'];

        $view = $this->resolver()->automaticFor(30);

        self::assertSame('https://example.org/var/site/storage/images/home.jpg', $view?->url);
        self::assertSame(ImageMetaView::SOURCE_ROOT, $view->source);
        self::assertSame('Home', $view->name);
    }

    public function testAContentThatDoesNotExistYetFallsBackToTheRoot(): void
    {
        $this->content(1, 'Home');
        $this->resolved = [1 => '/var/site/storage/images/home.jpg'];

        self::assertSame(ImageMetaView::SOURCE_ROOT, $this->resolver()->automaticFor(null)?->source);
    }

    public function testTheRootContentDoesNotFallBackOnItself(): void
    {
        $this->content(1, 'Home');

        self::assertNull($this->resolver()->automaticFor(1));
    }

    public function testAPatternThatStaysUnresolvedIsNotAnImage(): void
    {
        $this->content(1, 'Home');
        $this->content(30, 'Article');
        // The resolver leaves the pattern as it was written when no field matches.
        $this->resolved = [30 => '<image|picture>', 1 => 'not an address'];

        self::assertNull($this->resolver()->automaticFor(30));
    }

    public function testNothingIsAnImageWhenTheMetaHasNoPattern(): void
    {
        $this->content(1, 'Home');
        $this->resolved = [1 => '/var/site/storage/images/home.jpg'];

        self::assertNull($this->resolver()->automaticFor(null, 'og:title'));
    }

    public function testTheRootIsTheOneOfTheFrontSiteTheContentBelongsToNotTheAdminOne(): void
    {
        // The admin's root is location 2; the content lives under the root of the site "africa" (location 50, content 5).
        $this->siteAccessRoots = ['admin' => 2, 'site' => 2, 'africa' => 50];
        $this->content(1, 'Imal home');
        $this->content(5, 'Africa home');
        $this->mainLocations = [30 => 77];
        $this->content(30, 'Article', []);
        $this->paths = [77 => '/1/2/50/77/'];
        $this->rootContentIds = [50 => 5];
        $this->resolved = [1 => '/var/imal.jpg', 5 => '/var/africa.jpg'];

        $view = $this->resolver()->automaticFor(30);

        self::assertSame('Africa home', $view?->name);
        self::assertSame('/var/africa.jpg', $view->url);
    }

    public function testWhatIsSavedOnTheRootForTheMetaWinsOverItsPattern(): void
    {
        $this->content(1, 'Home', ['seo' => new MetasFieldValue([(new Meta('og:image'))->setContent('https://example.org/var/chosen.jpg')])]);
        $this->content(30, 'Article');
        $this->resolved = [1 => '/var/pattern.jpg'];

        self::assertSame('https://example.org/var/chosen.jpg', $this->resolver()->automaticFor(30)?->url);
    }

    public function testAnAssetThatPointsToAnAssetIsNotFollowedForever(): void
    {
        $this->content(10, 'Loop', ['a' => new ImageAssetValue(10)]);

        self::assertNull($this->resolver()->forContent(10));
    }

    public function testTheChosenImageIsWrittenWithTheHostOfTheFrontSiteNotTheAdminOne(): void
    {
        $this->siteAccessRoots = ['admin' => 2, 'africa' => 50];
        $this->mainLocations = [30 => 77];
        $this->paths = [77 => '/1/2/50/77/'];
        $this->content(1, 'Home');
        $this->content(30, 'Article');
        $this->content(10, 'Logo', ['image' => $this->image('var/storage/images/logo.png')]);

        self::assertSame('https://africa.example.org/var/social_network_image/logo.png', $this->resolver()->forContent(10, 'social_network_image', 30)?->url);
        // Without the edited content (or outside a known site) the address stays as the admin built it.
        self::assertSame('/var/social_network_image/logo.png', $this->resolver()->forContent(10)?->url);
    }
}
