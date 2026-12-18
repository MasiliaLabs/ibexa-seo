<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\FieldType\Metas;

use Override;

/**
 * The field type of the metas under its new identifier.
 *
 * Same value, same storage (table `novaseo_meta`), same form: a content type can use `novaseometas` (the identifier of
 * novactive/ezseobundle, existing contents) or `masilia_seo_metas`. The old identifier goes away in 1.0, with a command that moves the
 * field definitions.
 */
final class MasiliaSeoMetasType extends Type
{
    public const string NEW_IDENTIFIER = 'masilia_seo_metas';

    #[Override]
    public function getFieldTypeIdentifier(): string
    {
        return self::NEW_IDENTIFIER;
    }
}
