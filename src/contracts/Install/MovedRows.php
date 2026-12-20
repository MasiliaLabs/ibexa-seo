<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Install;

/** How many rows of the content model hold a field type: the field definitions of the content types, and the values of the contents. */
final readonly class MovedRows
{
    public function __construct(public int $definitions, public int $fields)
    {
    }

    public function total(): int
    {
        return $this->definitions + $this->fields;
    }
}
