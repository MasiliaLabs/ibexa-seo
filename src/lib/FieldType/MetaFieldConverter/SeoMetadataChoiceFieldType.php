<?php

/**
 * NovaeZSEOBundle SeoMetadataChoiceFieldType.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2021 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter;

use Override;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;

class SeoMetadataChoiceFieldType extends SeoMetadataDefaultFieldType
{
    public const IDENTIFIER = 'select';

    #[Override]
    public function mapForm(FormBuilderInterface &$builder, array $params)
    {
        $builder->add(
            'content',
            ChoiceType::class,
            $params
        );
    }
}
