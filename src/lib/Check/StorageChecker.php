<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Check;

use Doctrine\DBAL\Connection;
use Masilia\Lib\IbexaSeo\Entity\SiteSettingsRecord;

/**
 * What can be wrong with the stored metas: a missing table, rows of fields that do not exist any more.
 */
final readonly class StorageChecker
{
    public const string META_TABLE = 'novaseo_meta';
    public const string FIELD_TABLE = 'ibexa_content_field';

    public function __construct(private Connection $connection)
    {
    }

    /**
     * @return list<string> the tables of the bundle that the database does not have
     */
    public function missingTables(): array
    {
        $schemaManager = $this->connection->createSchemaManager();
        $missing = [];
        foreach ([self::META_TABLE, 'novaseo_redirect_import_history', SiteSettingsRecord::TABLE] as $table) {
            if (!$schemaManager->tablesExist([$table])) {
                $missing[] = $table;
            }
        }

        return $missing;
    }

    /**
     * The rows of metas whose field (this version of it) is not in the content tables: left behind by a content that was deleted.
     */
    public function countOrphans(): int
    {
        return (int) $this->connection->fetchOne($this->orphansSql('SELECT COUNT(*)'));
    }

    public function deleteOrphans(): int
    {
        return (int) $this->connection->executeStatement(
            \sprintf(
                'DELETE FROM %1$s WHERE NOT EXISTS (SELECT 1 FROM %2$s f WHERE f.id = %1$s.objectattribute_id AND f.version = %1$s.objectattribute_version)',
                self::META_TABLE,
                self::FIELD_TABLE
            )
        );
    }

    private function orphansSql(string $select): string
    {
        return \sprintf(
            '%s FROM %s m WHERE NOT EXISTS (SELECT 1 FROM %s f WHERE f.id = m.objectattribute_id AND f.version = m.objectattribute_version)',
            $select,
            self::META_TABLE,
            self::FIELD_TABLE
        );
    }
}
