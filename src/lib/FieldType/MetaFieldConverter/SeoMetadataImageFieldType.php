<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter;

use Masilia\Contracts\IbexaSeo\Image\ImageMeta;
use Masilia\Contracts\IbexaSeo\Meta;
use Override;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * A meta that holds the address of an image (`og:image`, `twitter:image`): the value is still the text of that address, so what
 * is stored does not change. The form draws a picker with a preview over the text input (see the theme `image_meta.html.twig`);
 * without the script the input stays an input.
 */
class SeoMetadataImageFieldType extends SeoMetadataDefaultFieldType
{
    public const IDENTIFIER = ImageMeta::TYPE;

    #[Override]
    public function support(string $fieldType): bool
    {
        return self::IDENTIFIER === $fieldType;
    }

    #[Override]
    public function fromHash($hash): Meta
    {
        $meta = parent::fromHash($hash);
        $meta->setFieldType(self::IDENTIFIER);

        return $meta;
    }

    #[Override]
    public function mapForm(FormBuilderInterface &$builder, array $params)
    {
        $params['empty_data'] = '';
        $params['block_prefix'] = ImageMeta::BLOCK_PREFIX;
        $params['attr'] = array_merge($params['attr'] ?? [], [
            'data-masilia-seo-image-meta' => $builder->getName(),
            'class' => trim(($params['attr']['class'] ?? '').' ibexa-input ibexa-input--text'),
        ]);

        $builder->add('content', TextType::class, $params);
    }
}
