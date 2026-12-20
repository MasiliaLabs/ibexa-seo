<?php

/**
 * NovaeZSEOBundle CustomFallbackPass.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\DependencyInjection\Compiler;

use Masilia\Bundle\IbexaSeo\Twig\IbexaSeoExtension;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

class CustomFallbackPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $configs = $container->getExtensionConfig('masilia_ibexa_seo');

        // @todo: How to do that by SiteAccess. The last configuration that names a service wins.
        $fallbackService = null;
        foreach ($configs as $config) {
            $service = $config['system']['default']['custom_fallback_service'] ?? null;
            if (is_string($service) && '' !== $service && '~' !== $service) {
                $fallbackService = $service;
            }
        }

        if (null !== $fallbackService) {
            $container->getDefinition(IbexaSeoExtension::class)->addMethodCall(
                'setCustomFallbackService',
                [new Reference($fallbackService)]
            );
        }
    }
}
