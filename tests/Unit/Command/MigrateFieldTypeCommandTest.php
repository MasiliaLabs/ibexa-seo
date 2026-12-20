<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Command;

use Masilia\Bundle\IbexaSeo\Command\MigrateFieldTypeCommand;
use Masilia\Contracts\IbexaSeo\Install\FieldTypeMover;
use Masilia\Contracts\IbexaSeo\Install\MovedRows;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class MigrateFieldTypeCommandTest extends TestCase
{
    /** @return array{0: CommandTester, 1: object{moves: list<array{string, string}>}} */
    private function command(MovedRows $rows): array
    {
        $mover = new class($rows) implements FieldTypeMover {
            /** @var list<array{string, string}> */
            public array $moves = [];

            public function __construct(private readonly MovedRows $rows)
            {
            }

            public function pending(string $from, string $to): MovedRows
            {
                return $this->rows;
            }

            public function move(string $from, string $to): MovedRows
            {
                $this->moves[] = [$from, $to];

                return $this->rows;
            }
        };

        return [new CommandTester(new MigrateFieldTypeCommand($mover)), $mover];
    }

    public function testWithoutForceItOnlyCountsAndWritesNothing(): void
    {
        [$tester, $mover] = $this->command(new MovedRows(4, 120));

        self::assertSame(0, $tester->execute([]));
        self::assertSame([], $mover->moves);
        $display = $tester->getDisplay();
        self::assertStringContainsString('Dry run', $display);
        self::assertStringContainsString('120', $display);
        self::assertStringContainsString('"novaseometas" to "masilia_seo_metas"', preg_replace('/\s+/', ' ', $display) ?? '');
    }

    public function testForceMovesToTheNewTypeAndTellsToClearTheCaches(): void
    {
        [$tester, $mover] = $this->command(new MovedRows(4, 120));

        self::assertSame(0, $tester->execute(['--force' => true]));
        self::assertSame([['novaseometas', 'masilia_seo_metas']], $mover->moves);
        self::assertStringContainsString('Moved 4 field definition(s) and 120 value(s)', preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
        self::assertStringContainsString('cache:pool:clear', preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
    }

    public function testReverseGoesBack(): void
    {
        [$tester, $mover] = $this->command(new MovedRows(1, 2));

        self::assertSame(0, $tester->execute(['--force' => true, '--reverse' => true]));
        self::assertSame([['masilia_seo_metas', 'novaseometas']], $mover->moves);
    }

    public function testNothingToMoveSaysSoAndWritesNothingEvenWithForce(): void
    {
        [$tester, $mover] = $this->command(new MovedRows(0, 0));

        self::assertSame(0, $tester->execute(['--force' => true]));
        self::assertSame([], $mover->moves);
        self::assertStringContainsString('nothing to move', $tester->getDisplay());
    }
}
