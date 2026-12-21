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
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;

class CustomFallbackPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        // Every scope (default, a group, a siteaccess) can name its own service: the one of the current siteaccess is chosen
        // when a page is rendered.
        $services = [];
        foreach ($container->getExtensionConfig('masilia_ibexa_seo') as $config) {
            foreach ($config['system'] ?? [] as $scope) {
                $service = $scope['custom_fallback_service'] ?? null;
                if (is_string($service) && '' !== $service && '~' !== $service) {
                    $services[$service] = new Reference($service);
                }
            }
        }

        if ([] !== $services) {
            $container->getDefinition(IbexaSeoExtension::class)->addMethodCall(
                'setCustomFallbackServices',
                [new ServiceLocatorArgument($services)]
            );
        }
    }
}
