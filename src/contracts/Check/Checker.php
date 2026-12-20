<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Check;

/**
 * Checks the SEO tables, the stored metas and the patterns of the content types.
 */
interface Checker
{
    /**
     * @param bool $fix delete the rows of metas whose field does not exist any more
     *
     * @return list<Finding>
     */
    public function check(bool $fix = false): array;
}
