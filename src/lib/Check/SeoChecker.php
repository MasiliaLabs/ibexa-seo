<?php

declare(strict_types=1);

namespace Masilia\Lib\IbexaSeo\Check;

use Ibexa\Contracts\Core\Repository\Repository;
use Masilia\Contracts\IbexaSeo\Check\Checker;
use Masilia\Contracts\IbexaSeo\Check\Finding;
use Masilia\Lib\IbexaSeo\FieldType\Metas\MasiliaSeoMetasType;
use Masilia\Lib\IbexaSeo\FieldType\Metas\Type;

final readonly class SeoChecker implements Checker
{
    public function __construct(private StorageChecker $storage, private Repository $repository)
    {
    }

    public function check(bool $fix = false): array
    {
        $missing = $this->storage->missingTables();
        if ([] !== $missing) {
            return [new Finding(Finding::ERROR, 'Missing tables: '.implode(', ', $missing).'. Run doctrine:migrations:migrate.')];
        }

        $findings = [];
        $orphans = $this->storage->countOrphans();
        if ($orphans > 0) {
            $findings[] = $fix
                ? new Finding(Finding::FIXED, sprintf('%d row(s) of metas without a field deleted.', $this->storage->deleteOrphans()))
                : new Finding(Finding::WARNING, sprintf('%d row(s) of metas belong to a field that does not exist any more (--fix deletes them).', $orphans));
        }

        $withField = 0;
        $contentTypes = $this->repository->sudo(static function (Repository $repository): array {
            $service = $repository->getContentTypeService();
            $all = [];
            foreach ($service->loadContentTypeGroups() as $group) {
                foreach ($service->loadContentTypes($group) as $contentType) {
                    $all[$contentType->id] = $contentType;
                }
            }

            return $all;
        });

        foreach ($contentTypes as $contentType) {
            $fields = [];
            foreach ($contentType->getFieldDefinitions() as $definition) {
                $fields[] = $definition->identifier;
            }
            foreach ($contentType->getFieldDefinitions() as $definition) {
                if (!in_array($definition->fieldTypeIdentifier, [Type::IDENTIFIER, MasiliaSeoMetasType::NEW_IDENTIFIER], true)) {
                    continue;
                }
                ++$withField;
                $where = $contentType->identifier.'.'.$definition->identifier;
                if (Type::IDENTIFIER === $definition->fieldTypeIdentifier) {
                    $findings[] = new Finding(Finding::NOTE, sprintf('%s uses the field type "%s", which goes away in 1.0: "%s" is the new one (php bin/console masilia:seo:migrate-field-type moves them; it only counts unless --force).', $where, Type::IDENTIFIER, MasiliaSeoMetasType::NEW_IDENTIFIER));
                }
                $configuration = $definition->getFieldSettings()['configuration'] ?? [];
                foreach (is_array($configuration) ? $configuration : [] as $meta => $pattern) {
                    if (!is_string($pattern) || '' === $pattern) {
                        continue;
                    }
                    foreach (PatternChecker::unresolvableTokens($pattern, $fields) as $token) {
                        $findings[] = new Finding(Finding::WARNING, sprintf('%s: the pattern of "%s" has <%s>, and the type has none of these fields.', $where, $meta, $token));
                    }
                }
            }
        }

        $findings[] = new Finding(Finding::NOTE, sprintf('%d content type field(s) of SEO metas.', $withField));

        return $findings;
    }
}
