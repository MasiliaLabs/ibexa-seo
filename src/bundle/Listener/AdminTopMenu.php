<?php

/**
 * NovaeZSEOBundle MenuListener or Admin UI.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2019 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Listener;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\Contracts\Core\Repository\PermissionResolver;

class AdminTopMenu
{
    public function __construct(protected PermissionResolver $permissionResolver)
    {
    }

    public function onMenuConfigure(ConfigureMenuEvent $event): void
    {
        if (!$this->permissionResolver->hasAccess('novaseobundle.redirects', 'view') && !$this->permissionResolver->hasAccess('masilia_seo', 'view')) {
            return;
        }

        $event->getMenu()
            ->addChild('masilia_seo', ['route' => 'masilia_seo_page'])
            ->setLabel('menu.main_menu.header')
            ->setExtra('translation_domain', 'redirect')
            ->setExtra('bottom_item', true)
            ->setExtra('icon', 'move')
            ->setExtra('orderNumber', 150)
            ->setAttribute('data-tooltip-placement', 'right')
            ->setAttribute('data-tooltip-extra-class', 'ibexa-tooltip--info-neon');
    }
}
