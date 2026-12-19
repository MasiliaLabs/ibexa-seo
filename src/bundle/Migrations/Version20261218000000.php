<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The tables of the bundle, for a database that does not have them. A project that ran novactive/ezseobundle has them already (created
 * by hand from its schema.sql) with its metas and its import history: they are left as they are.
 *
 * @internal
 */
final class Version20261218000000 extends AbstractMigration
{
    /** A table that is created is created by the server, which commits as it goes: there is nothing to roll back. */
    public function isTransactional(): bool
    {
        return false;
    }

    public function getDescription(): string
    {
        return 'Create novaseo_meta and novaseo_redirect_import_history when they do not exist yet.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'The tables of the SEO bundle are created for MySQL / MariaDB.');

        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS novaseo_meta (
                objectattribute_id BIGINT UNSIGNED NOT NULL,
                meta_name VARCHAR(255) NOT NULL,
                meta_content TEXT NOT NULL,
                objectattribute_version INT UNSIGNED NOT NULL,
                PRIMARY KEY(objectattribute_id, objectattribute_version, meta_name),
                INDEX novaseo_idx_content (objectattribute_id, objectattribute_version)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE IF NOT EXISTS novaseo_redirect_import_history (
                id INT AUTO_INCREMENT NOT NULL,
                name_file VARCHAR(255) NOT NULL,
                date DATETIME NOT NULL,
                path VARCHAR(255) NOT NULL,
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        // The tables may hold the metas of existing contents: they are never dropped by a migration.
        $this->warnIf(true, 'The tables novaseo_meta and novaseo_redirect_import_history are kept: they may hold data that existed before this package.');
    }
}
