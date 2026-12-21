<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\DependencyInjection;

use Ibexa\Bundle\Core\DependencyInjection\Configuration\SiteAccessAware\ConfigurationProcessor;
use Masilia\Bundle\IbexaSeo\DependencyInjection\Configuration;
use Masilia\Bundle\IbexaSeo\DependencyInjection\MasiliaIbexaSeoExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** A scope holds only what it changes, and the scopes are merged the way Ibexa merges them: default, group, siteaccess. */
final class ScopeMergeTest extends TestCase
{
    protected function tearDown(): void
    {
        ConfigurationProcessor::setAvailableSiteAccesses([]);
        ConfigurationProcessor::setGroupsBySiteAccess([]);
        ConfigurationProcessor::setAvailableSiteAccessGroups([]);
    }

    public function testAScopeMayHoldOneOptionOnly(): void
    {
        $tree = (new Processor())->processConfiguration(new Configuration('masilia_ibexa_seo'), [['system' => ['grp' => ['google_verification' => 'V']]]]);

        self::assertSame(['google_verification' => 'V'], array_filter($tree['system']['grp'], static fn ($v) => [] !== $v));
    }

    public function testAScopeThatSetsOneOptionDoesNotResetTheOthers(): void
    {
        $container = $this->load([
            'default' => ['google_gatracker' => 'G-DEFAULT'],
            'grp' => ['google_verification' => 'V'],
        ]);

        self::assertSame('V', $container->getParameter('masilia_ibexa_seo.grp.google_verification'));
        self::assertFalse($container->hasParameter('masilia_ibexa_seo.grp.google_gatracker'), 'the tracker of default must not be replaced by an empty value');
        self::assertFalse($container->hasParameter('masilia_ibexa_seo.site_a.google_gatracker'));
        self::assertSame('G-DEFAULT', $container->getParameter('masilia_ibexa_seo.default.google_gatracker'));
    }

    public function testTheDefaultOfTheProjectIsMergedIntoThePackageOneLevelDown(): void
    {
        $container = $this->load(['default' => [
            'fieldtype_metas' => ['og:image' => ['label' => 'Mine'], 'canonical' => ['label' => 'Canonical mine']],
            'sitemap_excludes' => ['contentTypeIdentifiers' => ['page']],
        ]]);

        $metas = $container->getParameter('masilia_ibexa_seo.default.fieldtype_metas');
        self::assertSame('Mine', $metas['og:image']['label']);
        self::assertSame('image', $metas['og:image']['type'], 'the type of the package stays');
        self::assertSame('facebook', $metas['og:image']['icon'], 'the icon of the package stays');
        self::assertArrayHasKey('og:title', $metas, 'the metas the project does not write stay');
        self::assertSame('Canonical mine', $metas['canonical']['label']);
        self::assertSame(['image', 'page'], $container->getParameter('masilia_ibexa_seo.default.sitemap_excludes')['contentTypeIdentifiers']);
    }

    public function testAGroupAndASiteaccessChangeOnlyTheirProperties(): void
    {
        $container = $this->load([
            'default' => ['fieldtype_metas' => ['og:image' => ['label' => 'Mine']]],
            'grp' => ['fieldtype_metas' => ['og:image' => ['icon' => 'image']]],
            'site_a' => ['fieldtype_metas' => ['og:image' => ['label' => 'Site A']]],
        ]);

        $metas = $container->getParameter('masilia_ibexa_seo.site_a.fieldtype_metas');
        self::assertSame(['Site A', 'image', 'image'], [$metas['og:image']['label'], $metas['og:image']['icon'], $metas['og:image']['type']]);
        self::assertSame('Mine', $container->getParameter('masilia_ibexa_seo.grp.fieldtype_metas')['og:image']['label']);
    }

    public function testRewritingAMetaPartiallyKeepsItsParams(): void
    {
        $container = $this->load([
            'default' => ['fieldtype_metas' => ['robots' => ['label' => 'R']]],
            'grp' => ['fieldtype_metas' => ['robots' => ['icon' => 'tags']]],
        ]);

        $default = $container->getParameter('masilia_ibexa_seo.default.fieldtype_metas')['robots'];
        self::assertNotEmpty($default['params']['choices'] ?? $default['params'], 'the choices of the select stay');
        self::assertSame($default['params'], $container->getParameter('masilia_ibexa_seo.site_a.fieldtype_metas')['robots']['params']);
    }

    public function testAScopeMayNameItsOwnFallbackService(): void
    {
        $container = $this->load([
            'default' => ['custom_fallback_service' => 'app.fallback'],
            'site_a' => ['custom_fallback_service' => 'app.fallback_a'],
        ]);

        self::assertSame('app.fallback_a', $container->getParameter('masilia_ibexa_seo.site_a.custom_fallback_service'));
        self::assertSame('app.fallback', $container->getParameter('masilia_ibexa_seo.default.custom_fallback_service'));
    }

    /** @param array<string, array<string, mixed>> $system */
    private function load(array $system): ContainerBuilder
    {
        ConfigurationProcessor::setAvailableSiteAccesses(['site_a']);
        ConfigurationProcessor::setGroupsBySiteAccess(['site_a' => ['grp']]);
        ConfigurationProcessor::setAvailableSiteAccessGroups(['grp' => ['site_a']]);
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('kernel.project_dir', sys_get_temp_dir());
        (new MasiliaIbexaSeoExtension())->load([['system' => $system]], $container);

        return $container;
    }
}
