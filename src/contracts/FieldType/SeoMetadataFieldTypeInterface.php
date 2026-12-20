<?php

/**
 * NovaeZSEOBundle SeoMetadataFieldTypeInterface.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2021 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Contracts\IbexaSeo\FieldType;

use Masilia\Contracts\IbexaSeo\Meta;
use Symfony\Component\Form\FormBuilderInterface;

interface SeoMetadataFieldTypeInterface
{
    public function fromHash($hash): Meta;

    public function support(string $fieldType): bool;

    public function mapForm(FormBuilderInterface &$builder, array $params);
}
