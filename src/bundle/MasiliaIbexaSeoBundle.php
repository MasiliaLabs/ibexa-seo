<?php

/**
 * NovaeZSEOBundle Bundle.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo;

use Ibexa\Bundle\Core\DependencyInjection\IbexaCoreExtension;
use Masilia\Contracts\IbexaSeo\FieldType\SeoMetadataFieldTypeInterface;
use Masilia\Bundle\IbexaSeo\DependencyInjection\Compiler\BlocksSeoHeadPass;
use Masilia\Bundle\IbexaSeo\DependencyInjection\Compiler\CustomFallbackPass;
use Masilia\Bundle\IbexaSeo\DependencyInjection\LegacyNovaEzseoExtension;
use Masilia\Bundle\IbexaSeo\DependencyInjection\Security\PolicyProvider\PolicyProvider;
use Override;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class MasiliaIbexaSeoBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Accepts the `nova_ezseo:` key of novactive/ezseobundle (read by the extension of this bundle).
        $container->registerExtension(new LegacyNovaEzseoExtension());
        $container->addCompilerPass(new CustomFallbackPass());
        $container->addCompilerPass(new BlocksSeoHeadPass());
        $ibexaExtension = $container->getExtension('ibexa');
        if ($ibexaExtension instanceof IbexaCoreExtension) {
            $ibexaExtension->addPolicyProvider(new PolicyProvider());
        }
        $container->registerForAutoconfiguration(SeoMetadataFieldTypeInterface::class)
            ->addTag('seometa.fieldtype');
    }

    #[Override]
    public function getContainerExtension(): ?ExtensionInterface
    {
        // The alias of the extension is `masilia_ibexa_seo`, which is what the name of the bundle gives: the check of Symfony is kept.
        return parent::getContainerExtension();
    }
}
