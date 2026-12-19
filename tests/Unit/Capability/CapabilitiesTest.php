<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Capability;

use Ibexa\Contracts\Core\Repository\URLWildcardService;
use Ibexa\Contracts\Core\Repository\Values\Content\URLWildcard;
use Ibexa\Contracts\Core\Repository\Values\Content\URLWildcardTranslationResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSeo\Check\Checker;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Masilia\Lib\IbexaSeo\Capability\SeoCheckCapability;
use Masilia\Lib\IbexaSeo\Capability\SeoRedirectAddCapability;
use Masilia\Lib\IbexaSeo\Capability\SeoRedirectListCapability;
use Masilia\Lib\IbexaSeo\Capability\SeoRedirectRemoveCapability;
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

    public function testAddCreatesARedirectAndRefusesWhatTheAdminPageRefuses(): void
    {
        $service = $this->createMock(URLWildcardService::class);
        $service->method('translate')->willReturnCallback(fn (string $url) => '/taken' === $url ? $this->createStub(URLWildcardTranslationResult::class) : throw new \RuntimeException('no'));
        $service->expects(self::once())->method('create')->with('/blog/*', '/news/{1}', true)->willReturn(new URLWildcard(['id' => 5, 'sourceUrl' => '/blog/*', 'destinationUrl' => '/news/{1}', 'forward' => true]));
        $capability = new SeoRedirectAddCapability($service);

        self::assertNull($capability->validate(['source' => '/blog/*', 'destination' => '/news/{1}']));
        self::assertNotNull($capability->validate(['source' => 'blog', 'destination' => '/x']));
        self::assertNotNull($capability->validate(['source' => '/a', 'destination' => 'javascript:alert(1)']));
        self::assertNotNull($capability->validate(['source' => '/a', 'destination' => '/a']));
        self::assertNotNull($capability->validate(['source' => '/a', 'destination' => '/taken']));
        self::assertNotNull($capability->validate(['source' => '/a', 'destination' => '/b', 'type' => 'maybe']));

        $result = $capability->execute(['source' => '/blog/*', 'destination' => '/news/{1}'])->toArray();
        self::assertTrue($result['success']);
        self::assertSame(5, $result['data']['id']);
        self::assertSame([['novaseobundle.redirects', 'add']], $capability->requires());
    }

    public function testRewriteIsNotAForward(): void
    {
        $service = $this->createMock(URLWildcardService::class);
        $service->method('translate')->willThrowException(new \RuntimeException('no'));
        $service->expects(self::once())->method('create')->with('/a', '/b', false)->willReturn(new URLWildcard(['id' => 1, 'sourceUrl' => '/a', 'destinationUrl' => '/b', 'forward' => false]));

        self::assertTrue((new SeoRedirectAddCapability($service))->execute(['source' => '/a', 'destination' => '/b', 'type' => 'rewrite'])->toArray()['success']);
    }

    public function testRemoveNeedsAnExistingRedirectAndIsDestructive(): void
    {
        $wildcard = new URLWildcard(['id' => 7, 'sourceUrl' => '/old', 'destinationUrl' => '/new', 'forward' => true]);
        $service = $this->createMock(URLWildcardService::class);
        $service->method('load')->willReturnCallback(static fn (int $id) => 7 === $id ? $wildcard : throw new \RuntimeException('not found'));
        $service->expects(self::once())->method('remove')->with($wildcard);
        $capability = new SeoRedirectRemoveCapability($service);

        self::assertNotNull($capability->validate(['id' => 99]));
        self::assertNotNull($capability->validate(['id' => 'abc']));
        self::assertFalse($capability->execute(['id' => 99])->toArray()['success']);
        self::assertSame('/old', $capability->preview(['id' => 7])->rows[1][1]);
        self::assertTrue($capability->execute(['id' => '7'])->toArray()['success']);
        self::assertSame(Risk::DESTRUCTIVE, $capability->risk());
        self::assertSame([['novaseobundle.redirects', 'remove']], $capability->requires());
    }
}
