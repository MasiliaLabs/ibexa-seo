<?php

/**
 * NovaeZSEOBundle Legacy Injection.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Contracts\IbexaSeo;

use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;

interface CustomFallbackInterface
{
    /**
     * Return a value for a meta name.
     *
     * @param string $metaName
     *
     * @return string
     */
    public function getMetaContent($metaName, ContentInfo $contentInfo);
}
