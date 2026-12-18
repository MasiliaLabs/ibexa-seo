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

use LogicException;
use Masilia\Contracts\IbexaSeo\FieldType\SeoMetadataFieldTypeInterface;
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
        $eZExtension = $container->getExtension('ibexa');
        $eZExtension->addPolicyProvider(new PolicyProvider());
        $container->registerForAutoconfiguration(SeoMetadataFieldTypeInterface::class)
            ->addTag('seometa.fieldtype');
    }

    #[Override]
    public function getContainerExtension(): ?ExtensionInterface
    {
        if (null === $this->extension) {
            $extension = $this->createContainerExtension();

            if (null !== $extension) {
                if (!$extension instanceof ExtensionInterface) {
                    $fqdn = $extension::class;
                    $message = 'Extension %s must implement %s.';
                    throw new LogicException(sprintf($message, $fqdn, ExtensionInterface::class));
                }
                $this->extension = $extension;
            } else {
                $this->extension = false;
            }
        }

        return $this->extension instanceof ExtensionInterface ? $this->extension : null;
    }
}
