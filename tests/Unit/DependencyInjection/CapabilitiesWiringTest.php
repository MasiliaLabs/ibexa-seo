<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\DependencyInjection;

use Masilia\Lib\IbexaSeo\Access\SiteScope;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSettingsGetCapability;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSettingsResetCapability;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSettingsSetCapability;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSiteCapability;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/** The capabilities of a site are declared apart: they need the sites and their limitation, which the others do not. */
final class CapabilitiesWiringTest extends TestCase
{
    public function testTheSiteCapabilitiesAreDeclaredByTheirOwnFile(): void
    {
        $container = new ContainerBuilder();
        (new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 3).'/src/bundle/Resources/config')))->load('capabilities_sites.yaml');

        foreach ([SeoSettingsGetCapability::class, SeoSettingsSetCapability::class, SeoSettingsResetCapability::class, SiteScope::class] as $class) {
            self::assertTrue($container->hasDefinition($class), $class);
        }
        // An abstract class is never a service: either it is not declared, or Symfony marks it as excluded and removes it when it compiles.
        self::assertTrue(!$container->hasDefinition(SeoSiteCapability::class) || $container->getDefinition(SeoSiteCapability::class)->hasTag('container.excluded'), 'the base class is not a service');
    }

    public function testTheOtherCapabilitiesDoNotLoadTheSiteOnes(): void
    {
        $container = new ContainerBuilder();
        (new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 3).'/src/bundle/Resources/config')))->load('capabilities.yaml');

        self::assertFalse($container->hasDefinition(SeoSettingsSetCapability::class));
        self::assertTrue($container->hasDefinition(\Masilia\Lib\IbexaSeo\Capability\SeoCheckCapability::class));
    }
}
