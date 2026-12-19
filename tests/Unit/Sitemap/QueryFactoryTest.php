<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Sitemap;

use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Ibexa\Core\Repository\Values\Content\Location;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use Masilia\Lib\IbexaSeo\Sitemap\QueryFactory;
use PHPUnit\Framework\TestCase;

final class QueryFactoryTest extends TestCase
{
    private const array NO_RULES = ['locations' => [], 'subtrees' => [], 'contentTypeIdentifiers' => [], 'object_states' => []];

    public function testTheDefaultQueryIsTheVisibleContentInTheLanguagesOfTheSite(): void
    {
        $criteria = $this->factory([])->getCriteria();

        self::assertCount(2, $criteria);
        self::assertInstanceOf(Criterion\Visibility::class, $criteria[0]);
        self::assertSame([Criterion\Visibility::VISIBLE], $criteria[0]->value);
        self::assertInstanceOf(Criterion\LanguageCode::class, $criteria[1]);
        self::assertSame(['eng-GB', 'fre-FR'], $criteria[1]->value);
    }

    public function testTheTreeOfTheSiteIsTheLimitWhenAsked(): void
    {
        $criteria = $this->factory(['limit_to_rootlocation' => true])->getCriteria();

        self::assertInstanceOf(Criterion\Subtree::class, $criteria[1]);
        self::assertSame(['/1/2/'], $criteria[1]->value);
    }

    public function testExcludedTypesBecomeNotCriteriaAndAnUnknownTypeIsIgnored(): void
    {
        $criteria = $this->factory(['sitemap_excludes' => ['contentTypeIdentifiers' => ['image', 'ghost']] + self::NO_RULES])->getCriteria();

        $not = array_values(array_filter($criteria, static fn ($criterion): bool => $criterion instanceof Criterion\LogicalNot));
        self::assertCount(1, $not);
        self::assertInstanceOf(Criterion\ContentTypeIdentifier::class, $not[0]->criteria[0]);
        self::assertSame(['image'], $not[0]->criteria[0]->value);
    }

    public function testExcludedSubtreesAndLocationsThatDoNotExistAreIgnored(): void
    {
        $criteria = $this->factory(['sitemap_excludes' => ['subtrees' => [10, 99], 'locations' => [11, 99]] + self::NO_RULES])->getCriteria();

        $not = array_values(array_filter($criteria, static fn ($criterion): bool => $criterion instanceof Criterion\LogicalNot));
        self::assertCount(2, $not);
        self::assertInstanceOf(Criterion\Subtree::class, $not[0]->criteria[0]);
        self::assertSame(['/1/2/10/'], $not[0]->criteria[0]->value);
        self::assertInstanceOf(Criterion\LocationId::class, $not[1]->criteria[0]);
    }

    public function testIncludedTypesAndSubtreesAreCriteriaOfTheSameQuery(): void
    {
        $criteria = $this->factory(['sitemap_includes' => ['contentTypeIdentifiers' => ['article', 'ghost'], 'subtrees' => [10]] + self::NO_RULES])->getCriteria();

        $classes = array_map(static fn ($criterion): string => $criterion::class, $criteria);
        self::assertContains(Criterion\ContentTypeIdentifier::class, $classes);
        self::assertContains(Criterion\Subtree::class, $classes);
        $type = $criteria[array_search(Criterion\ContentTypeIdentifier::class, $classes, true)];
        self::assertSame(['article'], $type->value);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function factory(array $parameters): QueryFactory
    {
        $parameters += [
            'limit_to_rootlocation' => false,
            'sitemap_includes' => self::NO_RULES,
            'sitemap_excludes' => self::NO_RULES,
            'languages' => ['eng-GB', 'fre-FR'],
            'content.tree_root.location_id' => 2,
        ];

        $locations = [2 => '/1/2/', 10 => '/1/2/10/', 11 => '/1/2/11/'];
        $locationService = $this->createMock(LocationService::class);
        $locationService->method('loadLocation')->willReturnCallback(
            static fn (int $id): Location => isset($locations[$id])
                ? new Location(['id' => $id, 'pathString' => $locations[$id]])
                : throw new class() extends NotFoundException {
                    public function __construct()
                    {
                    }
                }
        );
        $contentTypeService = $this->createMock(ContentTypeService::class);
        $contentTypeService->method('loadContentTypeByIdentifier')->willReturnCallback(
            static fn (string $identifier) => \in_array($identifier, ['image', 'article'], true)
                ? new \Ibexa\Core\Repository\Values\ContentType\ContentType(['identifier' => $identifier])
                : throw new class() extends NotFoundException {
                    public function __construct()
                    {
                    }
                }
        );

        $repository = $this->createMock(Repository::class);
        $repository->method('getLocationService')->willReturn($locationService);
        $repository->method('getContentTypeService')->willReturn($contentTypeService);
        $repository->method('sudo')->willReturnCallback(static fn (callable $callback) => $callback($repository));

        return new QueryFactory(new ConfigResolverStub($parameters), $repository);
    }
}
