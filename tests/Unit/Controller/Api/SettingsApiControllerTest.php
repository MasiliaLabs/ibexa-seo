<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Controller\Api;

use Masilia\Bundle\IbexaSeo\Controller\Api\CheckApiController;
use Masilia\Bundle\IbexaSeo\Controller\Api\Sites\SettingsApiController;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSeo\Check\Checker;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class SettingsApiControllerTest extends TestCase
{
    private ArraySiteSettings $settings;

    protected function setUp(): void
    {
        $this->settings = new ArraySiteSettings(['bing_verification' => 'old']);
    }

    private function resolver(bool $seoView): PermissionResolver
    {
        $resolver = $this->createStub(PermissionResolver::class);
        $resolver->method('hasAccess')->willReturn($seoView);

        return $resolver;
    }

    public function testTheSiteListNeedsTheViewPolicy(): void
    {
        $response = $this->controller(['a' => ['view']], false)->sites();

        self::assertSame(403, $response->getStatusCode());
        self::assertArrayNotHasKey('items', self::json($response));
    }

    /** @param array<string, list<string>> $rights site => functions */
    private function controller(array $rights, bool $seoView = true): SettingsApiController
    {
        $sites = [new Site('imal', 'Imal', SiteStatus::Active, 2, 'standard', []), new Site('other', 'Other', SiteStatus::Active, 3, 'standard', [])];
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn($sites);
        $registry->method('find')->willReturnCallback(static fn (string $id): ?Site => array_values(array_filter($sites, static fn (Site $s): bool => $s->identifier === $id))[0] ?? null);
        $permissions = $this->createStub(SitePermissions::class);
        $permissions->method('can')->willReturnCallback(static fn (string $function, Site $site): bool => \in_array($function, $rights[$site->identifier] ?? [], true));

        return new SettingsApiController($registry, $permissions, $this->settings, $this->resolver($seoView));
    }

    /** @return array<string, mixed> */
    private static function json(JsonResponse $response): array
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    private static function body(array $data): Request
    {
        return new Request([], [], [], [], [], [], json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function testOnlyTheAllowedSitesAreListed(): void
    {
        $data = self::json($this->controller(['imal' => ['view']])->sites());

        self::assertSame([['identifier' => 'imal', 'name' => 'Imal', 'manage' => false]], $data['items']);
    }

    public function testAForbiddenSiteAnswersLikeAnUnknownOne(): void
    {
        $controller = $this->controller(['imal' => ['view', 'manage']]);

        self::assertSame(404, $controller->get('other')->getStatusCode());
        self::assertSame(404, $controller->get('nope')->getStatusCode());
        self::assertSame(self::json($controller->get('other')), self::json($controller->get('nope')));
        self::assertSame(404, $controller->put('other', self::body(['settings' => ['bing_verification' => 'x']]))->getStatusCode());
        self::assertSame(404, $controller->reset('other')->getStatusCode());
        self::assertSame(['bing_verification' => 'old'], $this->settings->forSite('other'));
    }

    public function testViewDoesNotAllowToWrite(): void
    {
        $controller = $this->controller(['imal' => ['view']]);

        self::assertSame(200, $controller->get('imal')->getStatusCode());
        self::assertSame(404, $controller->put('imal', self::body(['settings' => ['bing_verification' => 'x']]))->getStatusCode());
        self::assertSame(404, $controller->reset('imal', 'bing_verification')->getStatusCode());
    }

    public function testPutReportsEachInvalidFieldAndWritesNothing(): void
    {
        $controller = $this->controller(['imal' => ['view', 'manage']]);

        $response = $controller->put('imal', self::body(['settings' => ['bing_verification' => 'new', 'google_gatracker' => 'UA-1-1', 'nope' => 'x']]));

        self::assertSame(422, $response->getStatusCode());
        self::assertEqualsCanonicalizing(['google_gatracker', 'nope'], array_column(self::json($response)['problems'], 'path'));
        self::assertSame(['bing_verification' => 'old'], $this->settings->forSite('imal'));
        self::assertSame(400, $controller->put('imal', new Request([], [], [], [], [], [], '{}'))->getStatusCode());
    }

    public function testPutSavesAndResetForgets(): void
    {
        $controller = $this->controller(['imal' => ['view', 'manage']]);

        $saved = self::json($controller->put('imal', self::body(['settings' => ['google_gatracker' => 'G-ABC123', 'bing_verification' => null]])));
        self::assertSame(['google_gatracker' => 'G-ABC123'], $saved['settings']);

        self::assertSame(422, $controller->reset('imal', 'nope')->getStatusCode());
        self::assertSame([], self::json($controller->reset('imal'))['settings']);
    }

    public function testTheCheckListsTheFindings(): void
    {
        $checker = $this->createStub(Checker::class);
        $checker->method('check')->willReturn([new Finding(Finding::WARNING, 'A table is missing.')]);

        self::assertSame(['findings' => [['level' => 'warning', 'message' => 'A table is missing.']]], self::json((new CheckApiController($checker, $this->permissions(['masilia_seo.view'])))->check()));
    }

    /** @param list<string> $granted "module.function" */
    private function permissions(array $granted): \Ibexa\Contracts\Core\Repository\PermissionResolver
    {
        $permissions = $this->createStub(\Ibexa\Contracts\Core\Repository\PermissionResolver::class);
        $permissions->method('hasAccess')->willReturnCallback(static fn (string $module, string $function): bool => \in_array($module.'.'.$function, $granted, true));

        return $permissions;
    }

    public function testTheCheckNeedsARightOfTheSeoPolicies(): void
    {
        $checker = $this->createMock(Checker::class);
        $checker->expects(self::never())->method('check');

        self::assertSame(403, (new CheckApiController($checker, $this->permissions([])))->check()->getStatusCode());
    }
}
