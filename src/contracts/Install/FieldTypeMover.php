<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Install;

use InvalidArgumentException;

/**
 * Moves the field definitions and the values of the SEO metas from the field type `novaseometas` to `masilia_seo_metas` (or back). Both
 * identifiers store their data in the same table, so nothing else changes. Only these two identifiers are accepted.
 */
interface FieldTypeMover
{
    public const string OLD_IDENTIFIER = 'novaseometas';
    public const string NEW_IDENTIFIER = 'masilia_seo_metas';

    /**
     * What a move from `$from` would change, without writing anything.
     *
     * @throws InvalidArgumentException when an identifier is not one of the two, or they are the same
     */
    public function pending(string $from, string $to): MovedRows;

    /**
     * Changes the identifier in the field definitions of every content type (drafts included) and in the values of every content, in one
     * transaction. Rows that do not hold `$from` are not touched: running it again changes nothing.
     *
     * @throws InvalidArgumentException when an identifier is not one of the two, or they are the same
     */
    public function move(string $from, string $to): MovedRows;
}
