<?php

/**
 * NovaeZSEOBundle SeoMetadataFieldTypeRegistry.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2021 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Contracts\IbexaSeo\FieldType\MetadataFormMapper;
use Masilia\Contracts\IbexaSeo\FieldType\SeoMetadataFieldTypeInterface;
use Symfony\Component\Form\FormBuilderInterface;

class SeoMetadataFieldTypeRegistry implements MetadataFormMapper
{
    /** @var SeoMetadataFieldTypeInterface[] */
    protected $metaFieldTypes;

    /** @var ConfigResolverInterface */
    protected $configResolver;

    /**
     * SeoMetadataFieldTypeRegistry constructor.
     *
     * @param SeoMetadataFieldTypeInterface[] $metaFieldTypes
     */
    public function __construct(iterable $metaFieldTypes)
    {
        foreach ($metaFieldTypes as $metaFieldType) {
            $this->addMetaFieldType($metaFieldType);
        }
    }

    #[\Symfony\Contracts\Service\Attribute\Required]
    public function setConfigResolver(ConfigResolverInterface $configResolver): void
    {
        $this->configResolver = $configResolver;
    }

    public function addMetaFieldType(SeoMetadataFieldTypeInterface $metaFieldType): void
    {
        $this->metaFieldTypes[] = $metaFieldType;
    }

    public function fromHash($hash): array
    {
        $metasConfig = $this->configResolver->getParameter('fieldtype_metas', 'masilia_ibexa_seo');

        $metas = [];
        foreach ($hash as $hashItem) {
            if (!is_array($hashItem)) {
                continue;
            }
            $fieldConfig = $metasConfig[$hashItem['meta_name']] ?? null;
            $fieldType = $fieldConfig['type'] ?? SeoMetadataDefaultFieldType::IDENTIFIER;
            foreach ($this->metaFieldTypes as $metaFieldType) {
                if (!$metaFieldType->support($fieldType)) {
                    continue;
                }
                $metas[] = $metaFieldType->fromHash($hashItem);
            }
        }

        return $metas;
    }

    #[\Override]
    public function mapForm(FormBuilderInterface &$builder, array $params, string $fieldType): void
    {
        foreach ($this->metaFieldTypes as $metaFieldType) {
            if (!$metaFieldType->support($fieldType)) {
                continue;
            }
            $metaFieldType->mapForm($builder, $params);
        }
    }
}
