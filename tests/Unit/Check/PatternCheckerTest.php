<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Check;

use Masilia\Lib\IbexaSeo\Check\PatternChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PatternCheckerTest extends TestCase
{
    /**
     * @param list<string> $expected
     */
    #[DataProvider('patterns')]
    public function testUnresolvableTokens(string $pattern, array $expected): void
    {
        self::assertSame($expected, PatternChecker::unresolvableTokens($pattern, ['title', 'intro', 'image']));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function patterns(): iterable
    {
        yield 'plain text' => ['A site', []];
        yield 'a field' => ['<title>', []];
        yield 'one alternative is enough' => ['<name|title>', []];
        yield 'no alternative' => ['<name|label>', ['name|label']];
        yield 'text around' => ['<title> - Imal <missing>', ['missing']];
        yield 'spaces' => ['<name | intro>', []];
    }
}
