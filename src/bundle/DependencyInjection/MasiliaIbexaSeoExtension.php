<?php

/**
 * NovaeZSEOBundle Extension.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\DependencyInjection;

use Ibexa\Bundle\Core\DependencyInjection\Configuration\SiteAccessAware\ConfigurationProcessor;
use Ibexa\Bundle\Core\DependencyInjection\Configuration\SiteAccessAware\ContextualizerInterface;
use Override;
use Kaliop\IbexaMigrationBundle\Core\Executor\RepositoryExecutor;
use Masilia\Contracts\IbexaAi\Os\Capability;
use Masilia\Contracts\IbexaBlocks\SeoHead;
use Masilia\Contracts\IbexaSites\SiteResource;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\Yaml\Yaml;

class MasiliaIbexaSeoExtension extends Extension implements PrependExtensionInterface
{
    #[Override]
    public function getAlias(): string
    {
        return 'masilia_ibexa_seo';
    }

    public function prepend(ContainerBuilder $container): void
    {
        // The configuration of novactive/ezseobundle (`nova_ezseo:`) still works: it is put under the new key, below what that key says.
        foreach (array_reverse($container->getExtensionConfig(LegacyNovaEzseoExtension::ALIAS)) as $legacyConfig) {
            $container->prependExtensionConfig($this->getAlias(), $legacyConfig);
        }

        $container->prependExtensionConfig('assetic', ['bundles' => ['MasiliaIbexaSeoBundle']]);

        // The entity of the history of the imports is in lib/: the mapping is by directory, not by bundle.
        $container->prependExtensionConfig('ibexa', [
            'orm' => [
                'entity_mappings' => [
                    'MasiliaIbexaSeo' => [
                        'is_bundle' => false,
                        'type' => 'attribute',
                        'dir' => \dirname(__DIR__, 2).'/lib/Entity',
                        'prefix' => 'Masilia\\Lib\\IbexaSeo\\Entity',
                    ],
                ],
            ],
        ]);

        $container->prependExtensionConfig('doctrine_migrations', [
            'migrations_paths' => [
                'Masilia\\Bundle\\IbexaSeo\\Migrations' => __DIR__.'/../Migrations',
            ],
        ]);

        $configs = [
            'wildcard_routing.yml' => 'ibexa',
            'ez_field_templates.yml' => 'ibexa',
            'variations.yml' => 'ibexa',
            'admin_ui/ez_field_templates.yml' => 'ibexa',
        ];

        foreach ($configs as $fileName => $extensionName) {
            $configFile = __DIR__.'/../Resources/config/'.$fileName;
            $config = Yaml::parse(file_get_contents($configFile));
            $container->prependExtensionConfig($extensionName, $config);
            $container->addResource(new FileResource($configFile));
        }
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        // masilia/ibexa-consent holds the script of the tracker back until the visitor accepts it.
        $container->setParameter(
            'masilia_ibexa_seo.consent_available',
            isset($container->getParameter('kernel.bundles')['MasiliaIbexaConsentBundle'])
        );

        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
        $loader->load('services.yml');
        $loader->load('services_nonautowired.yml');
        $loader->load('default_settings.yml');
        $loader->load('admin_ui/services.yml');
        // The SEO head of the layout of masilia/ibexa-blocks, when it is there.
        if (interface_exists(SeoHead::class)) {
            $loader->load('blocks.yaml');
        }
        // The permissions of a site need the registry of sites and its limitation "Site".
        if (class_exists(SiteResource::class)) {
            $loader->load('services_sites.yaml');
        }
        // The step `seo` of the Kaliop migrations, only when that bundle is there (its site modes also need masilia/ibexa-sites).
        if (class_exists(RepositoryExecutor::class)) {
            $loader->load('kaliop.yaml');
        }
        // The capabilities of the assistant only when masilia/ibexa-ai is there to run them.
        if (interface_exists(Capability::class)) {
            $loader->load('capabilities.yaml');
            if (class_exists(SiteResource::class)) {
                $loader->load('capabilities_sites.yaml');
            }
        }

        $config = $this->mergeProjectDefaults($config, $container);

        $processor = new ConfigurationProcessor($container, 'masilia_ibexa_seo');
        $processor->mapSetting('fieldtype_metas_identifier', $config);
        $processor->mapSetting('custom_fallback_service', $config);
        $processor->mapSetting('google_verification', $config);
        $processor->mapSetting('google_gatracker', $config);
        $processor->mapSetting('google_anonymizeIp', $config);
        $processor->mapSetting('bing_verification', $config);
        $processor->mapSetting('limit_to_rootlocation', $config);
        $processor->mapSetting('display_images_in_sitemap', $config);
        $processor->mapConfigArray('fieldtype_metas', $config, ContextualizerInterface::MERGE_FROM_SECOND_LEVEL);
        $processor->mapConfigArray('default_metas', $config);
        $processor->mapConfigArray('default_links', $config);
        $processor->mapConfigArray('sitemap_excludes', $config, ContextualizerInterface::MERGE_FROM_SECOND_LEVEL);
        $processor->mapConfigArray('sitemap_includes', $config, ContextualizerInterface::MERGE_FROM_SECOND_LEVEL);
        $processor->mapConfigArray('robots_disallow', $config);
        $processor->mapConfigArray('robots', $config, ContextualizerInterface::MERGE_FROM_SECOND_LEVEL);

        if ($container->hasParameter('novactive.novaseobundle.admin_user_id')) {
            $container->setParameter(
                'novactive.novaseobundle.default.admin_user_id',
                $container->getParameter('novactive.novaseobundle.admin_user_id')
            );
        }
    }

    /**
     * The `default` scope of the project is merged into the defaults of the package one level down, as the groups and the
     * siteaccesses are merged into `default`: a project that writes `og:image: {label: X}` keeps the `type` and the `icon`
     * of the package, and the lists of `sitemap_excludes`, `sitemap_includes` and `robots` are added to, not replaced.
     *
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function mergeProjectDefaults(array $config, ContainerBuilder $container): array
    {
        foreach (['fieldtype_metas', 'sitemap_excludes', 'sitemap_includes', 'robots'] as $key) {
            $project = $config['system']['default'][$key] ?? [];
            $name = 'masilia_ibexa_seo.default.'.$key;
            if ([] === $project || !$container->hasParameter($name) || !\is_array($package = $container->getParameter($name))) {
                continue;
            }
            $merged = $package;
            foreach ($project as $id => $value) {
                $merged[$id] = isset($package[$id]) && \is_array($package[$id]) && \is_array($value)
                    ? self::mergeLevel($package[$id], $value)
                    : $value;
            }
            $config['system']['default'][$key] = $merged;
        }

        return $config;
    }

    /**
     * Properties of a hash are replaced one by one; the items of a list are added (without repeating one).
     *
     * @param array<mixed> $package
     * @param array<mixed> $project
     *
     * @return array<mixed>
     */
    private static function mergeLevel(array $package, array $project): array
    {
        if (array_is_list($package) && array_is_list($project)) {
            $all = array_merge($package, $project);
            $seen = [];
            foreach ($all as $item) {
                $seen[serialize($item)] = $item;
            }

            return array_values($seen);
        }

        return array_merge($package, $project);
    }
}
