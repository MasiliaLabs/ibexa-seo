<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Form;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Bundle\IbexaSeo\Form\Type\MetaType;
use Masilia\Bundle\IbexaSeo\Form\Type\MetasCollectionType;
use Masilia\Bundle\IbexaSeo\Form\Type\MetasFieldType;
use Masilia\Contracts\IbexaSeo\FieldType\Value;
use Masilia\Contracts\IbexaSeo\Image\ImageMeta;
use Masilia\Contracts\IbexaSeo\Meta;
use Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter\SeoMetadataDefaultFieldType;
use Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter\SeoMetadataFieldTypeRegistry;
use Masilia\Lib\IbexaSeo\FieldType\MetaFieldConverter\SeoMetadataImageFieldType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Yaml\Yaml;

/** The image metas of the content edit form get the picker, found by their name, whatever the configuration of the project says of their label. */
final class ImageMetaFormTest extends TestCase
{
    /** @param array<string, array<string, mixed>> $config */
    private function views(array $config, array $names): array
    {
        $resolver = $this->createStub(ConfigResolverInterface::class);
        $resolver->method('getParameter')->willReturn($config);
        $registry = new SeoMetadataFieldTypeRegistry([new SeoMetadataDefaultFieldType(), new SeoMetadataImageFieldType()]);
        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([new MetasFieldType(), new MetasCollectionType(), new MetaType($resolver, $registry)], []))
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();

        $metas = array_map(static fn (string $name): Meta => (new Meta())->setName($name)->setFieldType('text')->setContent('/var/a.jpg'), $names);
        $view = $factory->create(MetasFieldType::class, new Value($metas))->createView();

        /** @var array<string, FormView> $entries */
        $entries = iterator_to_array($view['metas']);

        return $entries;
    }

    public function testTheImageMetasAreThoseWhoseTypeIsImage(): void
    {
        $entries = $this->views(['og:image' => ['label' => 'Image', 'type' => 'image'], 'cover' => ['label' => 'Cover', 'type' => 'image']], ['og:image', 'cover']);

        foreach ($entries as $entry) {
            self::assertContains(ImageMeta::BLOCK_PREFIX, $entry['content']->vars['block_prefixes']);
        }
        self::assertSame('cover', $entries['cover']['content']->vars['attr']['data-masilia-seo-image-meta']);
    }

    public function testAMetaWithoutATypeIsATextInputEvenWhenItIsNamedImage(): void
    {
        $entries = $this->views(['og:image' => ['label' => 'Image'], 'twitter:image' => ['label' => 'Image', 'type' => 'text']], ['og:image', 'twitter:image']);

        foreach ($entries as $entry) {
            self::assertNotContains(ImageMeta::BLOCK_PREFIX, $entry['content']->vars['block_prefixes']);
        }
    }

    public function testTheIconOfTheConfigurationIsGivenToTheLabelAsAnIdOfTheIbexaSet(): void
    {
        $entries = $this->views([
            'og:title' => ['label' => 'Facebook - Title', 'icon' => 'facebook-official'],
            'twitter:title' => ['label' => 'Twitter - Title', 'icon' => 'twitter'],
            'og:image' => ['label' => 'Image', 'type' => 'image', 'icon' => 'image'],
            'canonical' => ['label' => 'Canonical'],
        ], ['og:title', 'twitter:title', 'og:image', 'canonical']);

        self::assertSame('facebook', $entries['og:title']['content']->vars['label_attr']['data-masilia-icon']);
        self::assertSame('twitter', $entries['twitter:title']['content']->vars['label_attr']['data-masilia-icon']);
        self::assertSame('image', $entries['og:image']['content']->vars['label_attr']['data-masilia-icon']);
        self::assertArrayNotHasKey('data-masilia-icon', $entries['canonical']['content']->vars['label_attr']);
    }

    public function testTheValueIsStillTheTextOfTheAddress(): void
    {
        $entries = $this->views(['og:image' => ['label' => 'Image']], ['og:image']);

        self::assertSame('/var/a.jpg', $entries['og:image']['content']->vars['value']);
    }

    public function testTheThemeOfTheFormIsRegisteredAndDrawsTheWidget(): void
    {
        $config = (string) file_get_contents(__DIR__.'/../../../src/bundle/Resources/config/admin_ui/ez_field_templates.yml');
        $theme = (string) file_get_contents(__DIR__.'/../../../src/bundle/Resources/views/form/image_meta.html.twig');

        self::assertStringContainsString('@MasiliaIbexaSeo/form/image_meta.html.twig', $config);
        // The key of Ibexa: admin_ui_forms.content_edit.form_templates (a wrong key is refused when the container is built).
        $parsed = Yaml::parse($config)['system']['admin_group']['admin_ui_forms']['content_edit']['form_templates'] ?? [];
        self::assertSame('@MasiliaIbexaSeo/form/image_meta.html.twig', $parsed[0]['template'] ?? null);
        self::assertStringContainsString('block '.ImageMeta::BLOCK_PREFIX.'_widget', $theme);
        self::assertStringContainsString("path('masilia_seo_api_image_meta')", $theme);
        self::assertStringContainsString("path('masilia_seo_api_image_meta_automatic')", $theme);
        // The script opens the admin's widget with this configuration (the images of the media library, one at a time).
        self::assertStringContainsString("ibexa_udw_config('image_asset', {})", $theme);
    }

    public function testEveryMessageOfTheThemeIsTranslatedInEnglishAndFrench(): void
    {
        $theme = (string) file_get_contents(__DIR__.'/../../../src/bundle/Resources/views/form/image_meta.html.twig');
        preg_match_all("/'(image_meta\\.[a-z_]+)'\\|trans\\(\\{\\}, 'masilia_ibexa_seo'\\)/", $theme, $found);

        self::assertNotSame([], $found[1]);
        foreach (['en', 'fr'] as $locale) {
            $messages = Yaml::parseFile(__DIR__.'/../../../src/bundle/Resources/translations/masilia_ibexa_seo.'.$locale.'.yml');
            foreach ($found[1] as $key) {
                self::assertArrayHasKey($key, $messages, $locale);
                self::assertNotSame('', $messages[$key], $locale.' '.$key);
            }
        }
    }
}
