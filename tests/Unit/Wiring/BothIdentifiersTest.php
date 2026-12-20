<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Wiring;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/** The field type has two identifiers until 1.0: whatever is wired for `novaseometas` must be wired for `masilia_seo_metas` too. */
final class BothIdentifiersTest extends TestCase
{
    private const string OLD = 'novaseometas';
    private const string NEW = 'masilia_seo_metas';

    private function resources(string $path): string
    {
        return __DIR__.'/../../../src/bundle/Resources/'.$path;
    }

    /** @return iterable<string, array{string}> */
    public static function serviceFiles(): iterable
    {
        yield 'services.yml' => ['config/services.yml'];
        yield 'admin_ui/services.yml' => ['config/admin_ui/services.yml'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('serviceFiles')]
    public function testEveryTagOfTheOldIdentifierHasATwin(string $file): void
    {
        $services = Yaml::parseFile($this->resources($file), Yaml::PARSE_CUSTOM_TAGS)['services'] ?? [];
        $seen = ['old' => [], 'new' => []];
        foreach ($services as $id => $definition) {
            foreach ($definition['tags'] ?? [] as $tag) {
                $identifier = $tag['alias'] ?? $tag['fieldType'] ?? null;
                if (self::OLD === $identifier) {
                    $seen['old'][] = $tag['name'];
                } elseif (self::NEW === $identifier) {
                    $seen['new'][] = $tag['name'];
                }
            }
        }

        // Each tag (by name) of the old identifier is there the same number of times for the new one.
        self::assertNotSame([], $seen['old'], $file);
        self::assertEqualsCanonicalizing($seen['old'], $seen['new'], $file);
    }

    public function testTheTwigBlocksOfBothIdentifiersExist(): void
    {
        $blocks = [
            'views/fields/novaseometas.html.twig' => ['_field'],
            'views/fields/novaseometas_admin.html.twig' => ['_field'],
            'views/fields/fielddefinition_settings.html.twig' => ['_settings'],
            'views/fields/field_types.html.twig' => ['_field_definition_edit'],
        ];
        foreach ($blocks as $file => $suffixes) {
            $twig = (string) file_get_contents($this->resources($file));
            foreach ($suffixes as $suffix) {
                self::assertStringContainsString('block '.self::OLD.$suffix.' ', $twig.' ', $file);
                self::assertStringContainsString('block '.self::NEW.$suffix.' ', $twig.' ', $file);
            }
        }
    }

    public function testTheEditFormStyleHidesTheLegendForBothClasses(): void
    {
        $css = (string) file_get_contents($this->resources('public/css/views/fields/edit/novaseometas.css'));

        self::assertMatchesRegularExpression('/\.ibexa-field-edit--novaseometas legend,\s*\.ibexa-field-edit--masilia_seo_metas legend\s*\{/', $css);
    }

    public function testTheStylesheetIsLinkedFromTheFolderWhereTheBundleAssetsAreInstalled(): void
    {
        $services = (string) file_get_contents($this->resources('config/admin_ui/services.yml'));

        self::assertStringContainsString('/bundles/masiliaibexaseo/css/views/fields/edit/novaseometas.css', $services);
        self::assertFileExists($this->resources('public/css/views/fields/edit/novaseometas.css'));
    }

    public function testTheFieldTypeHasANameInTheTranslationsForBothIdentifiers(): void
    {
        $names = Yaml::parseFile($this->resources('translations/fieldtypes.en.yml'));

        self::assertArrayHasKey(self::OLD, $names);
        self::assertArrayHasKey(self::NEW, $names);
    }
}
