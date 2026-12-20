<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Installer;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Install\FieldTypeMover as Contract;
use Masilia\Lib\IbexaSeo\Installer\FieldTypeMover;
use PHPUnit\Framework\TestCase;
use Throwable;

final class FieldTypeMoverTest extends TestCase
{
    private Connection $connection;
    private FieldTypeMover $mover;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        foreach (['ibexa_content_type_field_definition', 'ibexa_content_field'] as $table) {
            $this->connection->executeStatement(sprintf('CREATE TABLE %s (id INTEGER PRIMARY KEY, data_type_string TEXT, status INTEGER)', $table));
        }
        // 3 definitions of the old type (one of a draft), 1 of the new one, 1 of another type; 4 values of the old type, 1 of another.
        foreach ([[1, 'novaseometas', 0], [2, 'novaseometas', 0], [3, 'novaseometas', 1], [4, 'masilia_seo_metas', 0], [5, 'ibexa_string', 0]] as [$id, $type, $status]) {
            $this->connection->insert('ibexa_content_type_field_definition', ['id' => $id, 'data_type_string' => $type, 'status' => $status]);
        }
        foreach ([[1, 'novaseometas'], [2, 'novaseometas'], [3, 'novaseometas'], [4, 'novaseometas'], [5, 'ibexa_string']] as [$id, $type]) {
            $this->connection->insert('ibexa_content_field', ['id' => $id, 'data_type_string' => $type, 'status' => 1]);
        }
        $this->mover = new FieldTypeMover($this->connection);
    }

    /** @return array<string, int> the number of rows of each identifier, in both tables */
    private function counts(): array
    {
        $counts = [];
        foreach (['ibexa_content_type_field_definition', 'ibexa_content_field'] as $table) {
            foreach ($this->connection->fetchAllKeyValue(sprintf('SELECT data_type_string, COUNT(*) FROM %s GROUP BY data_type_string', $table)) as $type => $count) {
                $counts[$table.':'.$type] = (int) $count;
            }
        }
        ksort($counts);

        return $counts;
    }

    public function testPendingCountsWhatWouldMoveAndWritesNothing(): void
    {
        $before = $this->counts();

        $pending = $this->mover->pending(Contract::OLD_IDENTIFIER, Contract::NEW_IDENTIFIER);

        self::assertSame(3, $pending->definitions);
        self::assertSame(4, $pending->fields);
        self::assertSame(7, $pending->total());
        self::assertSame($before, $this->counts());
    }

    public function testMoveChangesBothTablesDraftsIncludedAndOnlyTheOldType(): void
    {
        $moved = $this->mover->move(Contract::OLD_IDENTIFIER, Contract::NEW_IDENTIFIER);

        self::assertSame([3, 4], [$moved->definitions, $moved->fields]);
        self::assertSame([
            'ibexa_content_field:ibexa_string' => 1,
            'ibexa_content_field:masilia_seo_metas' => 4,
            'ibexa_content_type_field_definition:ibexa_string' => 1,
            'ibexa_content_type_field_definition:masilia_seo_metas' => 4,
        ], $this->counts());
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT status FROM ibexa_content_type_field_definition WHERE id = 3'), 'the status of a draft is kept');
    }

    public function testRunningItAgainChangesNothing(): void
    {
        $this->mover->move(Contract::OLD_IDENTIFIER, Contract::NEW_IDENTIFIER);
        $after = $this->counts();

        $again = $this->mover->move(Contract::OLD_IDENTIFIER, Contract::NEW_IDENTIFIER);

        self::assertSame(0, $again->total());
        self::assertSame($after, $this->counts());
    }

    public function testTheWayBackRestoresTheOldIdentifierOnTheRowsThatHadIt(): void
    {
        $this->mover->move(Contract::OLD_IDENTIFIER, Contract::NEW_IDENTIFIER);

        // The way back moves every row of the new type, including the one that always had it: that is what going back means.
        $back = $this->mover->move(Contract::NEW_IDENTIFIER, Contract::OLD_IDENTIFIER);

        self::assertSame([4, 4], [$back->definitions, $back->fields]);
        self::assertSame(4, $this->counts()['ibexa_content_type_field_definition:novaseometas']);
    }

    public function testAnythingButTheTwoIdentifiersIsRefusedAndNothingIsWritten(): void
    {
        $before = $this->counts();

        foreach ([['ibexa_string', 'masilia_seo_metas'], ['novaseometas', 'ibexa_text'], ['novaseometas', 'novaseometas']] as [$from, $to]) {
            try {
                $this->mover->move($from, $to);
                self::fail(sprintf('moving %s to %s must be refused', $from, $to));
            } catch (InvalidArgumentException) {
                self::assertSame($before, $this->counts());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->mover->pending('ibexa_string', 'novaseometas');
    }

    public function testAFailureHalfwayRollsEverythingBack(): void
    {
        $this->connection->executeStatement('DROP TABLE ibexa_content_field');
        $definitions = static fn (Connection $connection): array => $connection->fetchAllKeyValue('SELECT data_type_string, COUNT(*) FROM ibexa_content_type_field_definition GROUP BY data_type_string');
        $before = $definitions($this->connection);

        try {
            $this->mover->move(Contract::OLD_IDENTIFIER, Contract::NEW_IDENTIFIER);
            self::fail('the missing table must make the move fail');
        } catch (Throwable) {
            self::assertSame($before, $definitions($this->connection), 'the definitions are not moved when the values cannot be');
        }
    }
}
