<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\FieldType;

use Doctrine\DBAL\DriverManager;
use Ibexa\Contracts\Core\Persistence\Content\Field;
use Ibexa\Contracts\Core\Persistence\Content\FieldValue;
use Ibexa\Contracts\Core\Persistence\Content\VersionInfo;
use Masilia\Lib\IbexaSeo\FieldType\Metas\MetasStorage\Gateway\DoctrineStorage;
use PHPUnit\Framework\TestCase;

final class DoctrineStorageTest extends TestCase
{
    public function testStoreLoadDelete(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE novaseo_meta (objectattribute_id INTEGER, meta_name TEXT, meta_content TEXT, objectattribute_version INTEGER)');
        $storage = new DoctrineStorage($connection);

        $field = new Field();
        $field->id = 7;
        $field->value = new FieldValue();
        $field->value->externalData = [
            ['meta_name' => 'title', 'meta_content' => 'A title'],
            ['meta_name' => 'description', 'meta_content' => 'A description & more'],
        ];
        $version = new VersionInfo();
        $version->versionNo = 3;

        $storage->storeFieldData($version, $field);

        $loaded = new Field();
        $loaded->id = 7;
        $rows = $storage->loadFieldData($version, $loaded);
        self::assertCount(2, $rows);
        self::assertSame(['A title', 'A description & more'], array_column($rows, 'meta_content'));

        $otherVersion = new VersionInfo();
        $otherVersion->versionNo = 4;
        self::assertSame([], $storage->loadFieldData($otherVersion, $loaded));

        $storage->deleteFieldData($version, [7]);
        self::assertSame([], $storage->loadFieldData($version, $loaded));
    }
}
