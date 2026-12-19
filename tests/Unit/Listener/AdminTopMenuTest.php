<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Listener;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Knp\Menu\FactoryInterface;
use Knp\Menu\MenuFactory;
use Masilia\Bundle\IbexaSeo\Listener\AdminTopMenu;
use PHPUnit\Framework\TestCase;

final class AdminTopMenuTest extends TestCase
{
    /** @param list<string> $granted "module.function" */
    private function items(array $granted): array
    {
        $permissions = $this->createStub(PermissionResolver::class);
        $permissions->method('hasAccess')->willReturnCallback(static fn (string $module, string $function): bool => \in_array($module.'.'.$function, $granted, true));
        $factory = new MenuFactory();
        $menu = $factory->createItem('root');
        (new AdminTopMenu($permissions))->onMenuConfigure(new ConfigureMenuEvent($this->createStub(FactoryInterface::class), $menu));

        return array_keys($menu->getChildren());
    }

    public function testOneItemLeadsToTheSeoPage(): void
    {
        self::assertSame(['masilia_seo'], $this->items(['novaseobundle.redirects.view']));
        self::assertSame(['masilia_seo'], $this->items(['masilia_seo.view']));
    }

    public function testNoRightNoItem(): void
    {
        self::assertSame([], $this->items([]));
    }
}
