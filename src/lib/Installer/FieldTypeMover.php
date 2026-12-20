<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Installer;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Install\FieldTypeMover as FieldTypeMoverContract;
use Masilia\Contracts\IbexaSeo\Install\MovedRows;

/**
 * @internal
 */
final readonly class FieldTypeMover implements FieldTypeMoverContract
{
    private const string DEFINITIONS = 'ibexa_content_type_field_definition';
    private const string FIELDS = 'ibexa_content_field';

    public function __construct(private Connection $connection)
    {
    }

    public function pending(string $from, string $to): MovedRows
    {
        $this->check($from, $to);

        return new MovedRows($this->count(self::DEFINITIONS, $from), $this->count(self::FIELDS, $from));
    }

    public function move(string $from, string $to): MovedRows
    {
        $this->check($from, $to);

        return $this->connection->transactional(fn (): MovedRows => new MovedRows(
            $this->update(self::DEFINITIONS, $from, $to),
            $this->update(self::FIELDS, $from, $to),
        ));
    }

    private function check(string $from, string $to): void
    {
        $known = [self::OLD_IDENTIFIER, self::NEW_IDENTIFIER];
        if (!\in_array($from, $known, true) || !\in_array($to, $known, true)) {
            throw new InvalidArgumentException(sprintf('Only the field types "%s" and "%s" can be moved.', self::OLD_IDENTIFIER, self::NEW_IDENTIFIER));
        }
        if ($from === $to) {
            throw new InvalidArgumentException('The field type to move from and to are the same.');
        }
    }

    private function count(string $table, string $from): int
    {
        return (int) $this->connection->fetchOne(sprintf('SELECT COUNT(*) FROM %s WHERE data_type_string = :from', $table), ['from' => $from]);
    }

    private function update(string $table, string $from, string $to): int
    {
        return (int) $this->connection->executeStatement(sprintf('UPDATE %s SET data_type_string = :to WHERE data_type_string = :from', $table), ['from' => $from, 'to' => $to]);
    }
}
