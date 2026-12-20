<?php

/**
 * NovaeZSEOBundle RedirectImportHistory.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <m.bouchaala@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Lib\IbexaSeo\Entity;

use DateTime;
use Masilia\Contracts\IbexaSeo\Redirect\ImportLog;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'novaseo_redirect_import_history')]
#[ORM\Entity]
class RedirectImportHistory implements ImportLog
{
    /**
     * @var int
     */
    #[ORM\Column(type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    protected $id;

    /**
     * @var string
     */
    #[ORM\Column(name: 'name_file', type: 'string')]
    protected $nameFile;

    /**
     * @var DateTime
     */
    #[ORM\Column(type: 'datetime')]
    protected $date;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string')]
    protected $path;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getNameFile(): string
    {
        return $this->nameFile;
    }

    public function setNameFile(string $nameFile): void
    {
        $this->nameFile = $nameFile;
    }

    public function getDate(): DateTime
    {
        return $this->date;
    }

    public function setDate(DateTime $date): void
    {
        $this->date = $date;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
    }
}
