<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\DependencyInjection\Compiler;

use Masilia\Bundle\IbexaSeo\Blocks\SeoHeadRenderer;
use Masilia\Contracts\IbexaBlocks\SeoHead;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Gives the layout of masilia/ibexa-blocks the SEO head of this package. ibexa-blocks answers with an empty head (its null provider) and
 * makes that choice before this bundle is known: the alias is set here, once every bundle has loaded.
 *
 * @internal
 */
final class BlocksSeoHeadPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (interface_exists(SeoHead::class) && $container->hasDefinition(SeoHeadRenderer::class)) {
            $container->setAlias(SeoHead::class, SeoHeadRenderer::class);
        }
    }
}
