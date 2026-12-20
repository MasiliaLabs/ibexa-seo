<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Twig;

use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Core\MVC\Symfony\Locale\LocaleConverterInterface;
use Ibexa\Core\Repository\Values\Content\Location;
use Masilia\Bundle\IbexaSeo\Twig\IbexaSeoExtension;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use Masilia\Contracts\IbexaSeo\Meta;
use Masilia\Lib\IbexaSeo\MetaNameSchema;
use PHPUnit\Framework\TestCase;

final class RootFallbackTest extends TestCase
{
    public function testAnEmptyMetaTakesTheValueOfTheRootContent(): void
    {
        $metas = $this->metas(['title' => '', 'description' => 'Own description', 'og:image' => '']);

        $this->extension(rootId: 1)->fill($this->content(2), $metas);

        self::assertSame('Site title', $metas['title']->getContent());
        self::assertSame('Own description', $metas['description']->getContent());
        self::assertSame('/root.jpg', $metas['og:image']->getContent());
    }

    public function testTheCanonicalAddressAndTheRobotsDirectiveAreNeverInherited(): void
    {
        $metas = $this->metas(['canonical' => '', 'robots' => '']);

        $this->extension(rootId: 1)->fill($this->content(2), $metas);

        self::assertSame('', $metas['canonical']->getContent());
        self::assertSame('', $metas['robots']->getContent());
    }

    public function testTheRootContentDoesNotInheritFromItself(): void
    {
        $metas = $this->metas(['title' => '']);

        $this->extension(rootId: 1)->fill($this->content(1), $metas);

        self::assertSame('', $metas['title']->getContent());
    }

    /**
     * @param array<string, string> $contents
     *
     * @return array<string, Meta>
     */
    private function metas(array $contents): array
    {
        $metas = [];
        foreach ($contents as $name => $content) {
            $metas[$name] = new Meta($name, $content);
        }

        return $metas;
    }

    private function content(int $id): Content
    {
        $content = $this->createMock(Content::class);
        $content->method('__get')->willReturnCallback(static fn (string $property) => 'id' === $property ? $id : null);

        return $content;
    }

    private function extension(int $rootId): object
    {
        $root = $this->createMock(Content::class);
        $root->method('__get')->willReturnCallback(static fn (string $property) => 'id' === $property ? $rootId : null);
        $location = $this->createMock(Location::class);
        $location->method('getContent')->willReturn($root);
        $locationService = $this->createMock(LocationService::class);
        $locationService->method('loadLocation')->willReturn($location);
        $repository = $this->createMock(Repository::class);
        $repository->method('getLocationService')->willReturn($locationService);

        $config = new ConfigResolverStub(['content.tree_root.location_id' => 2, 'fieldtype_metas_identifier' => 'metas']);

        return new class($repository, $this->createStub(MetaNameSchema::class), $config, $this->createStub(LocaleConverterInterface::class), ArraySiteSettings::resolver([])) extends IbexaSeoExtension {
            /**
             * @param array<string, Meta> $metas
             */
            public function fill(Content $content, array $metas): void
            {
                $this->fillFromRootContent($content, $metas);
            }

            protected function innerComputeMetas(Content $content, $field, &$needFallback = false): array
            {
                return [
                    'title' => new Meta('title', 'Site title'),
                    'description' => new Meta('description', 'Site description'),
                    'og:image' => new Meta('og:image', '/root.jpg'),
                    'canonical' => new Meta('canonical', 'https://example.org/'),
                    'robots' => new Meta('robots', 'noindex'),
                ];
            }
        };
    }
}
