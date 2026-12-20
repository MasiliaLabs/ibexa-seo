<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\DependencyInjection;

use Masilia\Bundle\IbexaSeo\DependencyInjection\LegacyNovaEzseoExtension;
use Masilia\Bundle\IbexaSeo\DependencyInjection\MasiliaIbexaSeoExtension;
use Masilia\Bundle\IbexaSeo\MasiliaIbexaSeoBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

final class LegacyConfigurationTest extends TestCase
{
    public function testTheBundleAcceptsTheKeyOfTheNovactiveBundle(): void
    {
        $container = $this->container();

        self::assertTrue($container->hasExtension('nova_ezseo'));
        self::assertTrue($container->hasExtension('masilia_ibexa_seo'));
        self::assertInstanceOf(LegacyNovaEzseoExtension::class, $container->getExtension('nova_ezseo'));
    }

    public function testTheLegacyConfigurationIsPutBelowTheNewOne(): void
    {
        $container = $this->container();
        $container->loadFromExtension('nova_ezseo', ['system' => ['default' => ['google_gatracker' => 'OLD', 'bing_verification' => 'legacy']]]);
        $container->loadFromExtension('masilia_ibexa_seo', ['system' => ['default' => ['google_gatracker' => 'NEW']]]);

        (new MasiliaIbexaSeoExtension())->prepend($container);

        $configs = $container->getExtensionConfig('masilia_ibexa_seo');
        self::assertCount(2, $configs);
        // Symfony merges in order: the last one wins.
        $merged = array_replace_recursive(...$configs);
        self::assertSame('NEW', $merged['system']['default']['google_gatracker']);
        self::assertSame('legacy', $merged['system']['default']['bing_verification']);
    }

    public function testSeveralLegacyFilesKeepTheirOrder(): void
    {
        $container = $this->container();
        $container->loadFromExtension('nova_ezseo', ['a' => 1]);
        $container->loadFromExtension('nova_ezseo', ['a' => 2]);

        (new MasiliaIbexaSeoExtension())->prepend($container);

        self::assertSame([['a' => 1], ['a' => 2]], $container->getExtensionConfig('masilia_ibexa_seo'));
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        // The bundle adds its policies to the extension of Ibexa: a stand-in that takes them is enough here.
        $container->registerExtension(new class extends Extension {
            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'ibexa';
            }

            public function addPolicyProvider(object $provider): void
            {
            }
        });
        $container->registerExtension(new MasiliaIbexaSeoExtension());
        (new MasiliaIbexaSeoBundle())->build($container);

        return $container;
    }
}
