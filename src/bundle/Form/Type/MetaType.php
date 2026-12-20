<?php

/**
 * NovaeZSEOBundle MetaType.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Form\Type;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Contracts\IbexaSeo\FieldType\MetadataFormMapper;
use Masilia\Contracts\IbexaSeo\Image\ImageMeta;
use Masilia\Contracts\IbexaSeo\Meta;
use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Form Type representing meta field type.
 */
class MetaType extends AbstractType
{
    /**
     * Constructor.
     */
    public function __construct(
        protected ConfigResolverInterface $configResolver,
        protected MetadataFormMapper $metadataFieldTypeRegistry
    ) {
    }

    public function getName(): string
    {
        return $this->getBlockPrefix();
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'novaseo_fieldtype_metas_meta';
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $config = [];
        $type = 'text';
        $configuredType = null;
        $options = ['label' => ucfirst($builder->getName())];

        $novaEzseo = $this->configResolver->getParameter('fieldtype_metas', 'masilia_ibexa_seo');
        if (isset($novaEzseo[$builder->getName()])) {
            $config = $novaEzseo[$builder->getName()];
            // The label an editor reads is the configured one (the one the display of the metas uses); the technical name is the fallback.
            if (isset($config['label']) && \is_string($config['label']) && '' !== $config['label']) {
                $options['label'] = $config['label'];
            }
            $configuredType = isset($config['type']) && \is_string($config['type']) ? $config['type'] : null;
            $type = $configuredType ?? $type;
            if ('select' === $type) {
                $options = array_merge($options, $config['params']);
            }
        }

        // A project that redefines `og:image` without a `type` (the usual way to change its label) still gets the picker: an image
        // meta is found by its name, unless the configuration says another type.
        if (null === $configuredType && ImageMeta::isImageName($builder->getName())) {
            $type = ImageMeta::TYPE;
        }

        $constraints = $this->getConstraints($config);
        $options['constraints'] = $constraints;

        $builder
            ->add('name', HiddenType::class);
        $this->metadataFieldTypeRegistry->mapForm($builder, $options, $type);
    }

    private function getConstraints(array $config)
    {
        $constraints = [];

        if (isset($config['minLength']) || isset($config['maxLength'])) {
            $constraints[] = new Length(min: $config['minLength'] ?? null, max: $config['maxLength'] ?? null);
        }

        if (isset($config['required'])) {
            $constraints[] = new NotBlank();
        }

        return $constraints;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Meta::class,
            'cascade_validation' => false,
        ]);
    }
}
