<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Check;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Masilia\Lib\IbexaSeo\Check\StorageChecker;
use PHPUnit\Framework\TestCase;

final class StorageCheckerTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
    }

    public function testMissingTables(): void
    {
        self::assertSame(['novaseo_meta', 'novaseo_redirect_import_history', 'masilia_seo_site_settings'], (new StorageChecker($this->connection))->missingTables());

        $this->createTables();
        self::assertSame([], (new StorageChecker($this->connection))->missingTables());
    }

    public function testOrphansAreCountedAndDeleted(): void
    {
        $this->createTables();
        $this->connection->insert('ibexa_content_field', ['id' => 1, 'version' => 1]);
        $this->connection->insert('novaseo_meta', ['objectattribute_id' => 1, 'objectattribute_version' => 1, 'meta_name' => 'title', 'meta_content' => 'kept']);
        $this->connection->insert('novaseo_meta', ['objectattribute_id' => 1, 'objectattribute_version' => 2, 'meta_name' => 'title', 'meta_content' => 'no such version']);
        $this->connection->insert('novaseo_meta', ['objectattribute_id' => 9, 'objectattribute_version' => 1, 'meta_name' => 'title', 'meta_content' => 'no such field']);

        $checker = new StorageChecker($this->connection);
        self::assertSame(2, $checker->countOrphans());
        self::assertSame(2, $checker->deleteOrphans());
        self::assertSame(0, $checker->countOrphans());
        self::assertSame('kept', $this->connection->fetchOne('SELECT meta_content FROM novaseo_meta'));
    }

    private function createTables(): void
    {
        $this->connection->executeStatement('CREATE TABLE novaseo_meta (objectattribute_id INTEGER, meta_name TEXT, meta_content TEXT, objectattribute_version INTEGER)');
        $this->connection->executeStatement('CREATE TABLE novaseo_redirect_import_history (id INTEGER PRIMARY KEY, name_file TEXT, date TEXT, path TEXT)');
        $this->connection->executeStatement('CREATE TABLE masilia_seo_site_settings (site TEXT PRIMARY KEY, settings TEXT, updated_at TEXT)');
        $this->connection->executeStatement('CREATE TABLE ibexa_content_field (id INTEGER, version INTEGER)');
    }
}
