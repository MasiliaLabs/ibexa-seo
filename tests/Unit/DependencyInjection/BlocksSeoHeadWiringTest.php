<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\DependencyInjection;

use Masilia\Bundle\IbexaSeo\Blocks\SeoHeadRenderer;
use Masilia\Bundle\IbexaSeo\DependencyInjection\Compiler\BlocksSeoHeadPass;
use Masilia\Contracts\IbexaBlocks\SeoHead;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class BlocksSeoHeadWiringTest extends TestCase
{
    public function testTheLayoutOfIbexaBlocksGetsTheSeoHeadOfThisPackage(): void
    {
        $container = new ContainerBuilder();
        // What ibexa-blocks declares: an alias to its null provider, chosen before this bundle is known.
        $container->setDefinition('blocks.null_seo_head', new Definition(\stdClass::class));
        $container->setAlias(SeoHead::class, 'blocks.null_seo_head');
        (new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 3).'/src/bundle/Resources/config')))->load('blocks.yaml');

        (new BlocksSeoHeadPass())->process($container);

        self::assertSame(SeoHeadRenderer::class, (string) $container->getAlias(SeoHead::class));
    }

    public function testNothingChangesWithoutTheRendererDefinition(): void
    {
        $container = new ContainerBuilder();
        $container->setAlias(SeoHead::class, 'blocks.null_seo_head');

        (new BlocksSeoHeadPass())->process($container);

        self::assertSame('blocks.null_seo_head', (string) $container->getAlias(SeoHead::class));
    }
}
