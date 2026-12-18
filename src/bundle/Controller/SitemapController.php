<?php

/**
 * NovaeZSEOBundle SitemapController.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Controller;

use DOMDocument;
use DOMElement;
use Exception;
use Ibexa\Bundle\Core\Controller;
use Ibexa\Contracts\Core\Repository\Values\Content\Location;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\SearchResult;
use Ibexa\Contracts\Core\Variation\VariationHandler;
use Ibexa\Core\Helper\FieldHelper;
use Ibexa\Core\MVC\Symfony\Routing\UrlAliasRouter;
use Masilia\Contracts\IbexaSeo\Sitemap\SitemapQueryFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SitemapController extends Controller
{
    /**
     * How many in a Sitemap.
     */
    public const int PACKET_MAX = 1000;

    public function __construct(
        protected readonly FieldHelper $fieldHelper,
        protected readonly VariationHandler $imageVariationService,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    #[Route(
        path: '/sitemap.xml',
        name: '_novaseo_sitemap_index',
        methods: ['GET']
    )]
    public function indexAction(SitemapQueryFactory $queryFactory): Response
    {
        $searchService = $this->getRepository()->getSearchService();
        $query = $queryFactory();
        $query->limit = 0;
        $resultCount = $searchService->findLocations($query)->totalCount;

        // Dom Doc
        $sitemap = new DOMDocument('1.0', 'UTF-8');
        $sitemap->formatOutput = true;

        // create an index if we are greater than th PACKET_MAX
        if ($resultCount > static::PACKET_MAX) {
            $root = $sitemap->createElement('sitemapindex');
            $root->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
            $sitemap->appendChild($root);

            $this->fillSitemapIndex($sitemap, $resultCount, $root);
        } else {
            // if we are less or equal than the PACKET_SIZE, redo the search with no limit and list directly the urlmap
            $query->limit = $resultCount;
            $results = $searchService->findLocations($query);
            $root = $sitemap->createElement('urlset');
            $root->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
            $root->setAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
            $this->fillSitemap($sitemap, $root, $results);
            $sitemap->appendChild($root);
        }

        $response = new Response($sitemap->saveXML(), 200, ['Content-type' => 'text/xml']);
        $response->setSharedMaxAge(86400);

        return $response;
    }

    #[Route(
        path: '/sitemap-{page}.xml',
        name: '_novaseo_sitemap_page',
        requirements: ['page' => '\d+'],
        defaults: ['page' => 1],
        methods: ['GET']
    )]
    public function pageAction(SitemapQueryFactory $queryFactory, int $page = 1): Response
    {
        $sitemap = new DOMDocument('1.0', 'UTF-8');
        $root = $sitemap->createElement('urlset');
        $sitemap->formatOutput = true;
        $root->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $root->setAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        $sitemap->appendChild($root);
        $query = $queryFactory();
        $query->limit = static::PACKET_MAX;
        $query->offset = static::PACKET_MAX * ($page - 1);
        $searchService = $this->getRepository()->getSearchService();

        $results = $searchService->findLocations($query);
        $this->fillSitemap($sitemap, $root, $results);

        $response = new Response($sitemap->saveXML(), 200, ['Content-type' => 'text/xml']);
        $response->setSharedMaxAge(86400);

        return $response;
    }

    /**
     * Fill a sitemap.
     */
    protected function fillSitemap(DOMDocument $sitemap, DOMElement $root, SearchResult $results): void
    {
        foreach ($results->searchHits as $searchHit) {
            /** @var Location $location */
            $location = $searchHit->valueObject;

            try {
                $url = $this->generateUrl(
                    UrlAliasRouter::URL_ALIAS_ROUTE_NAME,
                    ['locationId' => $location->id],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );
            } catch (Exception $exception) {
                $this->logger?->error('IbexaSeo: '.$exception->getMessage(), ['exception' => $exception]);
                continue;
            }

            // Ibexa falls back to its internal content route when a location has no URL alias.
            $path = parse_url($url, PHP_URL_PATH) ?? '';
            if (preg_match('~/view/content/[0-9]+/full/1/[0-9]+$~D', $path)) {
                continue;
            }

            $urlElt = $sitemap->createElement('url');
            $urlElt->appendChild($this->textElement($sitemap, 'loc', $url));
            $urlElt->appendChild($this->textElement($sitemap, 'lastmod', $location->contentInfo->modificationDate->format('c')));

            // Inject the image tags if config is enabled (after <loc> and <lastmod>: the order of the sitemap schema).
            $displayImage = $this->getConfigResolver()->getParameter('display_images_in_sitemap', 'masilia_ibexa_seo');
            if (true === $displayImage) {
                foreach ($this->imageUris($location, $url) as $imageUri) {
                    $imageContainer = $sitemap->createElement('image:image');
                    $imageContainer->appendChild($this->textElement($sitemap, 'image:loc', $imageUri));
                    $urlElt->appendChild($imageContainer);
                }
            }

            $root->appendChild($urlElt);
        }
    }

    /**
     * An element with a text: createElement() leaves the "&" of an address unescaped.
     */
    protected function textElement(DOMDocument $sitemap, string $name, string $text): DOMElement
    {
        $element = $sitemap->createElement($name);
        $element->appendChild($sitemap->createTextNode($text));

        return $element;
    }

    /**
     * The absolute addresses of the images of a content: the fields `ibexa_image`, and the image of the asset of the fields `ibexa_image_asset`.
     *
     * @return list<string>
     */
    protected function imageUris(Location $location, string $pageUrl): array
    {
        $contentService = $this->getRepository()->getContentService();
        $content = $contentService->loadContentByContentInfo($location->contentInfo);
        $host = ($pageUrl !== '' ? (parse_url($pageUrl, PHP_URL_SCHEME) ?? 'https').'://'.(parse_url($pageUrl, PHP_URL_HOST) ?? '') : '');
        $port = parse_url($pageUrl, PHP_URL_PORT);
        if (null !== $port) {
            $host .= ':'.$port;
        }

        $uris = [];
        foreach ($content->getFields() as $field) {
            $fieldTypeIdentifier = $content->getContentType()->getFieldDefinition($field->fieldDefIdentifier)?->fieldTypeIdentifier;
            if ('ibexa_image_asset' === $fieldTypeIdentifier) {
                $destinationId = $field->value->destinationContentId ?? null;
                if (null === $destinationId) {
                    continue;
                }
                try {
                    $asset = $contentService->loadContent((int) $destinationId);
                } catch (Exception) {
                    continue;
                }
                foreach ($asset->getFields() as $assetField) {
                    if (!$assetField->value instanceof \Ibexa\Core\FieldType\Image\Value || null === $assetField->value->id) {
                        continue;
                    }
                    $uris[] = $this->imageVariationService->getVariation($assetField, $asset->getVersionInfo(), 'original')->uri;
                }
                continue;
            }
            if ('ibexa_image' !== $fieldTypeIdentifier || $this->fieldHelper->isFieldEmpty($content, $field->fieldDefIdentifier)) {
                continue;
            }
            $uris[] = $this->imageVariationService->getVariation($field, $content->getVersionInfo(), 'original')->uri;
        }

        return array_map(
            static fn (string $uri): string => str_starts_with($uri, '/') ? $host.$uri : $uri,
            array_values(array_unique($uris))
        );
    }

    /**
     * Fill the sitemap index.
     */
    protected function fillSitemapIndex(DOMDocument $sitemap, int $numberOfResults, DOMElement $root): void
    {
        $numberOfPage = (int) ceil($numberOfResults / static::PACKET_MAX);
        for ($sitemapNumber = 1; $sitemapNumber <= $numberOfPage; ++$sitemapNumber) {
            $sitemapElt = $sitemap->createElement('sitemap');

            try {
                $locUrl = $this->generateUrl(
                    '_novaseo_sitemap_page',
                    ['page' => $sitemapNumber],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );
            } catch (Exception $exception) {
                $this->logger?->error('IbexaSeo: '.$exception->getMessage(), ['exception' => $exception]);
                continue;
            }

            // No <lastmod>: the date of today would say that every page changed today.
            $sitemapElt->appendChild($this->textElement($sitemap, 'loc', $locUrl));
            $root->appendChild($sitemapElt);
        }
    }
}
