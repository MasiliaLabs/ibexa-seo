<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Check;

/**
 * One thing that the check reports.
 */
final readonly class Finding
{
    public const string ERROR = 'error';
    public const string WARNING = 'warning';
    public const string NOTE = 'note';
    public const string FIXED = 'fixed';

    /**
     * @param self::ERROR|self::WARNING|self::NOTE|self::FIXED $level
     */
    public function __construct(public string $level, public string $message)
    {
    }
}
