<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Redirect;

use DateTime;

/** One line of the history of the imports of redirections. */
interface ImportLog
{
    public function getId(): int;

    public function getNameFile(): string;

    public function getDate(): DateTime;
}
