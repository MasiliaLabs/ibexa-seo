<?php

/**
 * NovaeZSEOBundle Metas list provider for Admin UI.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Lib\IbexaSeo;

use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Masilia\Contracts\IbexaSeo\CustomFallbackInterface;

class DummyCustomFallback implements CustomFallbackInterface
{
    public function getMetaContent($metaName, ContentInfo $contentInfo): string
    {
        return "This is meta {$metaName} and Content Id: {$contentInfo->id}";
    }
}
