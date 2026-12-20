<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Migrations;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\Exception\AbortMigration;
use Masilia\Bundle\IbexaSeo\Migrations\Version20261219000000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class SiteSettingsMigrationTest extends TestCase
{
    public function testItCreatesTheTableOnlyWhenMissingSoItCanRunTwice(): void
    {
        $migration = $this->migration(new MariaDBPlatform());
        $migration->up(new Schema());

        $sql = array_map(static fn ($query): string => $query->getStatement(), $migration->getSql());
        self::assertCount(1, $sql);
        self::assertStringContainsString('CREATE TABLE IF NOT EXISTS masilia_seo_site_settings', $sql[0]);
        self::assertStringContainsString('PRIMARY KEY(site)', $sql[0]);
        self::assertFalse($migration->isTransactional());
    }

    public function testItRefusesAnotherPlatform(): void
    {
        $this->expectException(AbortMigration::class);

        $this->migration(new SQLitePlatform())->up(new Schema());
    }

    private function migration(object $platform): Version20261219000000
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);

        return new Version20261219000000($connection, new NullLogger());
    }
}
