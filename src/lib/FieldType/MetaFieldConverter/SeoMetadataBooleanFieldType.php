<?php

/**
 * NovaeZSEOBundle SeoMetadataBooleanFieldType.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2021 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter;

use Masilia\Contracts\IbexaSeo\Meta;
use Override;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;

class SeoMetadataBooleanFieldType extends SeoMetadataDefaultFieldType
{
    public const IDENTIFIER = 'boolean';

    #[Override]
    public function fromHash($hash): Meta
    {
        $meta = parent::fromHash($hash);
        // A ticked box is "1", an unticked one is no content.
        $meta->setContent('1' === (string) ($hash['meta_content'] ?? '') ? '1' : '');

        return $meta;
    }

    #[Override]
    public function mapForm(FormBuilderInterface &$builder, array $params)
    {
        $option = [
            'class' => 'form-control',
            'false_values' => '0',
        ];
        $builder->add(
            'content',
            CheckboxType::class,
            array_merge($params, $option)
        );
    }
}
