<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Form;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Bundle\IbexaSeo\Form\Type\MetaType;
use Masilia\Bundle\IbexaSeo\Form\Type\MetasCollectionType;
use Masilia\Bundle\IbexaSeo\Form\Type\MetasFieldType;
use Masilia\Contracts\IbexaSeo\FieldType\Value;
use Masilia\Contracts\IbexaSeo\Meta;
use Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter\SeoMetadataDefaultFieldType;
use Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter\SeoMetadataFieldTypeRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Validator\Validation;

/** The form of the SEO metas in the content edit form: what an editor reads above each field. */
final class MetasLabelTest extends TestCase
{
    private function factory(): FormFactoryInterface
    {
        $resolver = $this->createStub(ConfigResolverInterface::class);
        $resolver->method('getParameter')->willReturn([
            'og:description' => ['label' => 'Open Graph description', 'type' => 'text'],
            'title' => ['label' => 'Title', 'type' => 'text'],
        ]);
        $registry = new SeoMetadataFieldTypeRegistry([new SeoMetadataDefaultFieldType()]);

        return Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([
                new MetasFieldType(),
                new MetasCollectionType(),
                new MetaType($resolver, $registry),
            ], []))
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();
    }

    private static function meta(string $name): Meta
    {
        return (new Meta())->setName($name)->setFieldType('text')->setContent('');
    }

    /** @return array<string, FormView> the entry of each meta, by name */
    private function entries(): array
    {
        $value = new Value([self::meta('og:description'), self::meta('title')]);
        $view = $this->factory()->create(MetasFieldType::class, $value)->createView();

        return iterator_to_array($view['metas']);
    }

    /** Whether a form view puts a label above itself (`false` hides it; `null` is the default, written from its name). */
    private static function hasLabel(FormView $view): bool
    {
        return false !== $view->vars['label'] && '' !== $view->vars['label'];
    }

    public function testEachMetaHasOneLabelAboveItsField(): void
    {
        foreach ($this->entries() as $name => $entry) {
            $shown = (self::hasLabel($entry) ? 1 : 0) + (self::hasLabel($entry['content']) ? 1 : 0);

            self::assertSame(1, $shown, sprintf('the meta "%s" has %d labels above its field (the entry: %s, the field: %s)', $name, $shown, var_export($entry->vars['label'], true), var_export($entry['content']->vars['label'], true)));
        }
    }

    public function testTheLabelIsTheConfiguredOneWithTheNameAsFallbackAndNoInlineStyle(): void
    {
        $entries = $this->entries();

        self::assertSame('Open Graph description', $entries['og:description']['content']->vars['label']);
        self::assertSame('Title', $entries['title']['content']->vars['label']);
        foreach ($entries as $entry) {
            self::assertArrayNotHasKey('style', $entry['content']->vars['label_attr'] ?? []);
        }
    }

    public function testTheNameOfAMetaWithoutConfiguredLabelIsTheFallback(): void
    {
        $value = new Value([self::meta('robots')]);
        $view = $this->factory()->create(MetasFieldType::class, $value)->createView();

        self::assertSame('Robots', $view['metas']['robots']['content']->vars['label']);
    }

    public function testTheFieldsOfTheFormKeepTheirNames(): void
    {
        foreach ($this->entries() as $entry) {
            self::assertSame(['name', 'content'], array_keys(iterator_to_array($entry)));
        }
    }
}
