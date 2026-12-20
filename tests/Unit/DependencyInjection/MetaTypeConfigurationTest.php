<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\DependencyInjection;

use Masilia\Bundle\IbexaSeo\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

/** The type of a meta is what the project wrote: the tree must not invent `text`, or the image metas are never found by their name. */
final class MetaTypeConfigurationTest extends TestCase
{
    /** @return array<string, array<string, mixed>> */
    private function metas(array $metas): array
    {
        $tree = (new Processor())->processConfiguration(new Configuration('masilia_ibexa_seo'), [['system' => ['default' => ['fieldtype_metas' => $metas, 'default_metas' => [], 'default_links' => [], 'robots' => ['sitemap' => [], 'allow' => [], 'disallow' => [], 'rules' => []]]]]]);

        return $tree['system']['default']['fieldtype_metas'];
    }

    public function testAMetaWithoutATypeHasNoTypeInTheResolvedConfiguration(): void
    {
        $metas = $this->metas(['og:image' => ['label' => 'Facebook - Image']]);

        self::assertArrayNotHasKey('type', $metas['og:image']);
    }

    public function testTheTypesTheProjectCanWrite(): void
    {
        $metas = $this->metas(['a' => ['label' => 'A', 'type' => 'image'], 'b' => ['label' => 'B', 'type' => 'text']]);

        self::assertSame('image', $metas['a']['type']);
        self::assertSame('text', $metas['b']['type']);
    }
}
