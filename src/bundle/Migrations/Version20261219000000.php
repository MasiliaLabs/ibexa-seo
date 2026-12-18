<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The SEO settings of each site of the registry (robots, verification files, tracker, default metas). Nothing existed before: the table is
 * new, and a site without a row keeps the YAML configuration.
 *
 * @internal
 */
final class Version20261219000000 extends AbstractMigration
{
    /** A table that is created is created by the server, which commits as it goes: there is nothing to roll back. */
    public function isTransactional(): bool
    {
        return false;
    }

    public function getDescription(): string
    {
        return 'Create masilia_seo_site_settings (SEO settings per site) when it does not exist yet.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'The tables of the SEO bundle are created for MySQL / MariaDB.');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS masilia_seo_site_settings (
                site VARCHAR(64) NOT NULL,
                settings LONGTEXT NOT NULL,
                updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                PRIMARY KEY(site)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS masilia_seo_site_settings');
    }
}
