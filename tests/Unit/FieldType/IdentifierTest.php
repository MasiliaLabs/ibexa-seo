<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\FieldType;

use Masilia\Lib\IbexaSeo\FieldType\Metas\MasiliaSeoMetasType;
use Masilia\Lib\IbexaSeo\FieldType\Metas\Type;
use PHPUnit\Framework\TestCase;

final class IdentifierTest extends TestCase
{
    public function testTheTwoIdentifiersAreDistinctAndTheOldOneIsKept(): void
    {
        self::assertSame('novaseometas', Type::IDENTIFIER);
        self::assertSame('masilia_seo_metas', MasiliaSeoMetasType::NEW_IDENTIFIER);
        self::assertTrue(is_subclass_of(MasiliaSeoMetasType::class, Type::class));
    }
}
