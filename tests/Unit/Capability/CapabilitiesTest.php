<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Capability;

use Ibexa\Contracts\Core\Repository\URLWildcardService;
use Ibexa\Contracts\Core\Repository\Values\Content\URLWildcard;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSeo\Check\Checker;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Masilia\Lib\IbexaSeo\Capability\SeoCheckCapability;
use Masilia\Lib\IbexaSeo\Capability\SeoRedirectListCapability;
use PHPUnit\Framework\TestCase;

final class CapabilitiesTest extends TestCase
{
    public function testCheckReportsErrorsAndNeverAsksForAFix(): void
    {
        $checker = $this->createMock(Checker::class);
        $checker->expects(self::once())->method('check')->with(false)->willReturn([
            new Finding(Finding::WARNING, 'w'),
            new Finding(Finding::ERROR, 'Missing tables'),
        ]);

        $result = (new SeoCheckCapability($checker))->execute([])->toArray();

        self::assertFalse($result['data']['ok']);
        self::assertSame([['level' => 'warning', 'message' => 'w'], ['level' => 'error', 'message' => 'Missing tables']], $result['data']['findings']);
        self::assertSame(Risk::READ, (new SeoCheckCapability($checker))->risk());
    }

    public function testCheckIsOkWithoutError(): void
    {
        $checker = $this->createStub(Checker::class);
        $checker->method('check')->willReturn([new Finding(Finding::NOTE, 'n')]);

        self::assertTrue((new SeoCheckCapability($checker))->execute([])->toArray()['data']['ok']);
    }

    public function testRedirectListFiltersAndTypes(): void
    {
        $service = $this->createStub(URLWildcardService::class);
        $service->method('loadAll')->willReturn([
            new URLWildcard(['id' => 1, 'sourceUrl' => '/blog/*', 'destinationUrl' => '/news/{1}', 'forward' => true]),
            new URLWildcard(['id' => 2, 'sourceUrl' => '/a', 'destinationUrl' => '/b', 'forward' => false]),
        ]);
        $capability = new SeoRedirectListCapability($service);

        $all = $capability->execute([])->toArray()['data'];
        self::assertSame(2, $all['total']);

        $filtered = $capability->execute(['search' => ' BLOG '])->toArray()['data'];
        self::assertSame([['id' => 1, 'source' => '/blog/*', 'destination' => '/news/{1}', 'type' => 'redirect']], $filtered['items']);
        self::assertFalse($filtered['truncated']);
        self::assertSame([['novaseobundle.redirects', 'view']], $capability->requires());
    }
}
