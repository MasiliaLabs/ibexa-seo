<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Check;

use Doctrine\DBAL\DriverManager;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Core\Repository\Values\ContentType\ContentTypeGroup;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinitionCollection;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Masilia\Lib\IbexaSeo\Check\SeoChecker;
use Masilia\Lib\IbexaSeo\Check\StorageChecker;
use PHPUnit\Framework\TestCase;

final class SeoCheckerTest extends TestCase
{
    /** @param list<string> $fieldTypes the field type identifier of the `metas` field of each content type */
    private function findings(array $fieldTypes): array
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE novaseo_meta (objectattribute_id INTEGER, meta_name TEXT, meta_content TEXT, objectattribute_version INTEGER)');
        $connection->executeStatement('CREATE TABLE novaseo_redirect_import_history (id INTEGER)');
        $connection->executeStatement('CREATE TABLE masilia_seo_site_settings (id INTEGER)');
        $connection->executeStatement('CREATE TABLE ibexa_content_field (id INTEGER, version INTEGER, data_type_string TEXT)');

        $types = [];
        foreach ($fieldTypes as $index => $fieldType) {
            $types[] = new ContentType([
                'id' => $index + 1,
                'identifier' => 'type_'.($index + 1),
                'fieldDefinitions' => new FieldDefinitionCollection([new FieldDefinition(['identifier' => 'metas', 'fieldTypeIdentifier' => $fieldType, 'fieldSettings' => []])]),
            ]);
        }
        $service = $this->createStub(ContentTypeService::class);
        $service->method('loadContentTypeGroups')->willReturn([new ContentTypeGroup(['id' => 1])]);
        $service->method('loadContentTypes')->willReturn($types);
        $repository = $this->createStub(Repository::class);
        $repository->method('getContentTypeService')->willReturn($service);
        $repository->method('sudo')->willReturnCallback(static fn (callable $callback): mixed => $callback($repository));

        return (new SeoChecker(new StorageChecker($connection), $repository))->check(false);
    }

    /** @param list<Finding> $findings @return list<string> */
    private static function messages(array $findings): array
    {
        return array_map(static fn (Finding $finding): string => $finding->message, $findings);
    }

    public function testAContentTypeOnTheOldFieldTypeIsToldTheCommandThatMovesIt(): void
    {
        $messages = self::messages($this->findings(['novaseometas', 'masilia_seo_metas']));

        $old = array_values(array_filter($messages, static fn (string $message): bool => str_contains($message, 'novaseometas')));
        self::assertCount(1, $old, 'only the type that is still on the old field type is noted');
        self::assertStringContainsString('type_1.metas', $old[0]);
        self::assertStringContainsString('masilia:seo:migrate-field-type', $old[0]);
        self::assertContains('2 content type field(s) of SEO metas.', $messages);
    }

    public function testNothingIsNotedWhenEveryTypeIsOnTheNewFieldType(): void
    {
        $messages = self::messages($this->findings(['masilia_seo_metas']));

        self::assertSame(['1 content type field(s) of SEO metas.'], $messages);
    }
}
