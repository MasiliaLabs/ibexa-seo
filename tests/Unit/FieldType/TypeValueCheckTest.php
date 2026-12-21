<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\FieldType;

use Masilia\Contracts\IbexaSeo\FieldType\Value;
use Masilia\Lib\IbexaSeo\FieldType\Metas\MasiliaSeoMetasType;
use Masilia\Lib\IbexaSeo\FieldType\Metas\Type;
use Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter\SeoMetadataFieldTypeRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Ibexa derives the expected value class from the namespace of the field type unless the type says otherwise. */
final class TypeValueCheckTest extends TestCase
{
    /** @return iterable<string, array{class-string<Type>}> */
    public static function types(): iterable
    {
        yield 'novaseometas' => [Type::class];
        yield 'masilia_seo_metas' => [MasiliaSeoMetasType::class];
    }

    /** @param class-string<Type> $class */
    #[DataProvider('types')]
    #[\PHPUnit\Framework\Attributes\DoesNotPerformAssertions]
    public function testTheValueOfTheContractIsAccepted(string $class): void
    {
        $type = new $class($this->createStub(SeoMetadataFieldTypeRegistry::class));

        $type->acceptValue(new Value());
    }
}
