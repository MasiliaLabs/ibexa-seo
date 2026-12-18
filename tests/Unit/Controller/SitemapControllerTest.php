<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Controller;

use DateTimeImmutable;
use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\LocationQuery;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\SearchHit;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\SearchResult;
use Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Contracts\Core\Variation\VariationHandler;
use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\Helper\FieldHelper;
use Ibexa\Contracts\Core\Variation\Values\ImageVariation;
use Masilia\Bundle\IbexaSeo\Controller\SitemapController;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use Masilia\Contracts\IbexaSeo\Sitemap\SitemapQueryFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SitemapControllerTest extends TestCase
{
    public function testAnEntryHasLocAndLastmodAndEscapesTheAddress(): void
    {
        $xml = $this->page([1 => 'https://example.org/a?x=1&y=2'], ['display_images_in_sitemap' => false]);

        self::assertStringContainsString('<loc>https://example.org/a?x=1&amp;y=2</loc>', $xml);
        self::assertStringContainsString('<lastmod>2026-12-01T10:00:00+00:00</lastmod>', $xml);
        self::assertStringNotContainsString('image:image', $xml);
        self::assertTrue($this->isValidXml($xml));
    }

    public function testALocationWithoutUrlAliasIsLeftOut(): void
    {
        $xml = $this->page(
            [1 => 'https://example.org/view/content/57/full/1/60', 2 => 'https://example.org/b'],
            ['display_images_in_sitemap' => false]
        );

        self::assertStringNotContainsString('/view/content/', $xml);
        self::assertStringContainsString('https://example.org/b', $xml);
    }

    public function testTheImagesComeAfterLocAndLastmodWithAnAbsoluteAddress(): void
    {
        $xml = $this->page([1 => 'https://example.org:8443/a'], ['display_images_in_sitemap' => true], true);

        self::assertStringContainsString('<image:loc>https://example.org:8443/var/site/storage/images/a.jpg</image:loc>', $xml);
        self::assertLessThan(strpos($xml, '<image:image>'), strpos($xml, '<lastmod>'));
        self::assertLessThan(strpos($xml, '<lastmod>'), strpos($xml, '<loc>'));
    }

    /**
     * @param array<int, string> $urls the address that the router gives to each location id
     * @param array<string, mixed> $parameters
     */
    private function page(array $urls, array $parameters, bool $withImage = false): string
    {
        $hits = array_map(fn (int $id): SearchHit => new SearchHit(['valueObject' => $this->location($id)]), array_keys($urls));
        $search = $this->createMock(SearchService::class);
        $search->method('findLocations')->willReturn(new SearchResult(['searchHits' => $hits, 'totalCount' => \count($hits)]));

        $repository = $this->createMock(Repository::class);
        $repository->method('getSearchService')->willReturn($search);
        if ($withImage) {
            $repository->method('getContentService')->willReturn($this->contentServiceWithImage());
        }

        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters): string => $urls[$parameters['locationId']]
        );

        $queryFactory = $this->createMock(SitemapQueryFactory::class);
        $queryFactory->method('__invoke')->willReturn(new LocationQuery());

        $variation = new ImageVariation(['uri' => '/var/site/storage/images/a.jpg']);
        $variations = $this->createMock(VariationHandler::class);
        $variations->method('getVariation')->willReturn($variation);
        $fieldHelper = $this->createMock(FieldHelper::class);
        $fieldHelper->method('isFieldEmpty')->willReturn(false);

        $container = new Container();
        $container->set('ibexa.api.repository', $repository);
        $container->set('ibexa.config.resolver', new ConfigResolverStub($parameters));
        $container->set('router', $router);

        $controller = new SitemapController($fieldHelper, $variations);
        $controller->setContainer($container);

        return (string) $controller->pageAction($queryFactory)->getContent();
    }

    private function location(int $id): Location
    {
        $info = new ContentInfo(['id' => $id, 'modificationDate' => new DateTimeImmutable('2026-12-01T10:00:00+00:00')]);

        return new \Ibexa\Core\Repository\Values\Content\Location(['id' => $id, 'contentInfo' => $info]);
    }

    private function contentServiceWithImage(): ContentService
    {
        $definition = new FieldDefinition(['fieldTypeIdentifier' => 'ibexa_image']);
        $contentType = $this->createMock(ContentType::class);
        $contentType->method('getFieldDefinition')->willReturn($definition);
        $field = new Field(['fieldDefIdentifier' => 'image', 'value' => new ImageValue(['id' => 'a.jpg'])]);
        $content = $this->createMock(Content::class);
        $content->method('getFields')->willReturn([$field]);
        $content->method('getContentType')->willReturn($contentType);
        $content->method('getVersionInfo')->willReturn($this->createMock(VersionInfo::class));
        $service = $this->createMock(ContentService::class);
        $service->method('loadContentByContentInfo')->willReturn($content);

        return $service;
    }

    private function isValidXml(string $xml): bool
    {
        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument();
        $valid = $document->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $valid;
    }
}
