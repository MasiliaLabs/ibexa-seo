<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Controller\Api;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\URLWildcardService;
use Ibexa\Contracts\Core\Repository\Values\Content\URLWildcard;
use Ibexa\Contracts\Core\Repository\Values\Content\URLWildcardTranslationResult;
use Masilia\Bundle\IbexaSeo\Controller\Api\RedirectsApiController;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class RedirectsApiControllerTest extends TestCase
{
    /** @var list<string> */
    private array $granted = ['view', 'add', 'remove'];
    private URLWildcardService&MockObject $service;

    protected function setUp(): void
    {
        $this->service = $this->createMock(URLWildcardService::class);
    }

    private function controller(): RedirectsApiController
    {
        $permissions = $this->createStub(PermissionResolver::class);
        $permissions->method('hasAccess')->willReturnCallback(fn (string $module, string $function): bool => 'novaseobundle.redirects' === $module && \in_array($function, $this->granted, true));

        return new RedirectsApiController($this->service, $permissions);
    }

    private function wildcard(int $id, string $source, string $destination, bool $forward = true): URLWildcard
    {
        return new URLWildcard(['id' => $id, 'sourceUrl' => $source, 'destinationUrl' => $destination, 'forward' => $forward]);
    }

    /** @return array<string, mixed> */
    private static function json(\Symfony\Component\HttpFoundation\JsonResponse $response): array
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testListFiltersAndPages(): void
    {
        $this->service->method('loadAll')->willReturn([$this->wildcard(1, '/a', '/x'), $this->wildcard(2, '/blog/*', '/news/{1}'), $this->wildcard(3, '/blog2', '/y', false)]);

        $all = self::json($this->controller()->list(new Request(['limit' => '2', 'page' => '2'])));
        self::assertSame(3, $all['total']);
        self::assertSame([3], array_column($all['items'], 'id'));
        self::assertSame('rewrite', $all['items'][0]['type']);

        $found = self::json($this->controller()->list(new Request(['search' => 'NEWS'])));
        self::assertSame([2], array_column($found['items'], 'id'));
    }

    public function testEachActionNeedsItsOwnRight(): void
    {
        $this->granted = [];
        $this->service->expects(self::never())->method('create');
        $this->service->expects(self::never())->method('remove');
        $controller = $this->controller();

        self::assertSame(403, $controller->list(new Request())->getStatusCode());
        self::assertSame(403, $controller->create(new Request([], [], [], [], [], [], '{}'))->getStatusCode());
        self::assertSame(403, $controller->delete(1)->getStatusCode());
    }

    public function testCreateValidatesPerFieldAndCreates(): void
    {
        $this->service->method('translate')->willThrowException(new \RuntimeException('no'));
        $this->service->expects(self::once())->method('create')->with('/blog/*', '/news/{1}', true)->willReturn($this->wildcard(9, '/blog/*', '/news/{1}'));
        $controller = $this->controller();

        $bad = $controller->create(new Request([], [], [], [], [], [], '{"source":"blog","destination":"javascript:x","type":"maybe"}'));
        self::assertSame(422, $bad->getStatusCode());
        self::assertEqualsCanonicalizing(['source', 'destination', 'type'], array_column(self::json($bad)['problems'], 'path'));
        self::assertSame(400, $controller->create(new Request([], [], [], [], [], [], 'nope'))->getStatusCode());

        $good = $controller->create(new Request([], [], [], [], [], [], '{"source":"/blog/*","destination":"/news/{1}"}'));
        self::assertSame(201, $good->getStatusCode());
        self::assertSame(9, self::json($good)['id']);
    }

    public function testACreateThatChainsIsRefused(): void
    {
        $this->service->method('translate')->willReturn($this->createStub(URLWildcardTranslationResult::class));
        $this->service->expects(self::never())->method('create');

        $response = $this->controller()->create(new Request([], [], [], [], [], [], '{"source":"/a","destination":"/b"}'));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['destination'], array_column(self::json($response)['problems'], 'path'));
    }

    public function testDelete(): void
    {
        $wildcard = $this->wildcard(7, '/old', '/new');
        $this->service->method('load')->willReturnCallback(static fn (int $id) => 7 === $id ? $wildcard : throw new \RuntimeException('not found'));
        $this->service->expects(self::once())->method('remove')->with($wildcard);
        $controller = $this->controller();

        self::assertSame(404, $controller->delete(99)->getStatusCode());
        self::assertSame(200, $controller->delete(7)->getStatusCode());
    }
}
