<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\FieldType;

use Symfony\Component\Form\FormBuilderInterface;

/**
 * Builds the form field of a meta, by the type of the meta (`text`, `boolean`, `select`…).
 */
interface MetadataFormMapper
{
    /**
     * @param array<string, mixed> $params the options of the meta in the configuration
     */
    public function mapForm(FormBuilderInterface &$builder, array $params, string $fieldType): void;
}
