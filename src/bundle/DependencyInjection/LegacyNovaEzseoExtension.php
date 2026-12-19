<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\DependencyInjection;

use Override;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;

/**
 * The `nova_ezseo:` configuration key of novactive/ezseobundle.
 *
 * It loads nothing: {@see MasiliaIbexaSeoExtension::prepend()} moves what is under this key to `masilia_ibexa_seo:`, which is where it is
 * validated. The key is deprecated, it goes away in 1.0.
 */
final class LegacyNovaEzseoExtension implements ExtensionInterface
{
    public const string ALIAS = 'nova_ezseo';

    #[Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        if ([] !== $configs) {
            trigger_deprecation(
                'masilia/ibexa-seo',
                '0.1',
                'The "nova_ezseo" configuration key is deprecated, use "masilia_ibexa_seo".'
            );
        }
    }

    #[Override]
    public function getNamespace(): string
    {
        return 'http://masilia.com/schema/dic/'.self::ALIAS;
    }

    #[Override]
    public function getXsdValidationBasePath(): string|false
    {
        return false;
    }

    #[Override]
    public function getAlias(): string
    {
        return self::ALIAS;
    }
}
