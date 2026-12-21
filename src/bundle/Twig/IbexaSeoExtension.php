<?php

/**
 * NovaeZSEOBundle NovaeZSEOExtension.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Twig;

use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Exceptions\UnauthorizedException;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Base\Exceptions\InvalidArgumentType;
use Ibexa\Core\MVC\Symfony\Locale\LocaleConverterInterface as LocaleConverter;
use Masilia\Contracts\IbexaSeo\CustomFallbackInterface;
use Masilia\Contracts\IbexaSeo\FieldType\Value as MetasFieldValue;
use Masilia\Contracts\IbexaSeo\Meta;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SettingsReader;
use Masilia\Contracts\IbexaSeo\MetaResolver;
use Psr\Container\ContainerInterface;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;

class IbexaSeoExtension extends AbstractExtension implements GlobalsInterface
{
    /** The metas that are never taken from the root content. */
    private const array NOT_INHERITED = ['canonical', 'robots'];

    /**
     * The Ibexa Platform object name pattern service (extended).
     */
    protected MetaResolver $metaNameSchema;

    /**
     * ConfigResolver useful to get the config aware of siteaccess.
     */
    protected ConfigResolverInterface $configResolver;

    /**
     * The Ibexa Platform API.
     */
    protected Repository $ibexaRepository;

    /**
     * Locale Converter.
     */
    protected LocaleConverter $localeConverter;

    /**
     * CustomFallBack Service.
     */
    protected CustomFallbackInterface $customFallBackService;

    /** The services that a scope names as its fallback (`custom_fallback_service`), by id. */
    private ?ContainerInterface $fallbackServices = null;

    public function __construct(
        Repository $repository,
        MetaResolver $nameSchema,
        ConfigResolverInterface $configResolver,
        LocaleConverter $localeConverter,
        private readonly SettingsReader $settings,
        private readonly bool $consentAvailable = false,
    ) {
        $this->metaNameSchema = $nameSchema;
        $this->ibexaRepository = $repository;
        $this->configResolver = $configResolver;
        $this->localeConverter = $localeConverter;
    }

    public function setCustomFallbackService(CustomFallbackInterface $service): void
    {
        $this->customFallBackService = $service;
    }

    public function setCustomFallbackServices(ContainerInterface $services): void
    {
        $this->fallbackServices = $services;
    }

    /** The fallback of the current siteaccess: the service its scope names, else the one of `default`, else the dummy. */
    private function currentFallback(): CustomFallbackInterface
    {
        $id = $this->configResolver->hasParameter('custom_fallback_service', 'masilia_ibexa_seo')
            ? $this->configResolver->getParameter('custom_fallback_service', 'masilia_ibexa_seo')
            : null;
        if (\is_string($id) && '' !== $id && '~' !== $id && null !== $this->fallbackServices && $this->fallbackServices->has($id)) {
            $service = $this->fallbackServices->get($id);
            if ($service instanceof CustomFallbackInterface) {
                return $service;
            }
        }

        return $this->customFallBackService;
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('compute_novaseometas', $this->computeMetas(...)),
            new TwigFilter('getposixlocale_novaseometas', $this->getPosixLocale(...)),
            new TwigFilter('fallback_novaseometas', $this->getFallbackedMetaContent(...)),
        ];
    }

    public function getPosixLocale(string $ibexaLocale): ?string
    {
        return $this->localeConverter->convertToPOSIX($ibexaLocale);
    }

    public function getFallbackedMetaContent(ContentInfo $contentInfo, string $metaName): string
    {
        return $this->currentFallback()->getMetaContent($metaName, $contentInfo);
    }

    /**
     * Compute Metas of the Field thanks to its Content and the Fallback.
     */
    // @param $content: use type Content rather than ContentInfo, the last one is @deprecated
    public function computeMetas(Field $field, $content): string
    {
        $fallback = false;
        $languages = $this->configResolver->getParameter('languages');

        if ($content instanceof ContentInfo) {
            try {
                $content = $this->ibexaRepository->getContentService()->loadContentByContentInfo($content, $languages);
            } catch (NotFoundException|UnauthorizedException) {
                return '';
            }
        } elseif (!$content instanceof Content) {
            throw new InvalidArgumentType('$content', 'Content of ContentType');
        }

        $contentMetas = $this->innerComputeMetas($content, $field, $fallback);

        if ($fallback) {
            $this->fillFromRootContent($content, $contentMetas);
        }

        return '';
    }

    /**
     * Compute Meta by reference.
     */
    /**
     * The metas that stay empty take the value of the root content of the site (its title, its description, its image).
     *
     * Not the canonical address nor the robots directive: the ones of the root would be wrong on every other page.
     *
     * @param array<string, Meta> $contentMetas
     */
    protected function fillFromRootContent(Content $content, array $contentMetas): void
    {
        $rootLocationId = $this->configResolver->getParameter('content.tree_root.location_id');

        try {
            $rootContent = $this->ibexaRepository->getLocationService()->loadLocation($rootLocationId)->getContent();
        } catch (NotFoundException|UnauthorizedException) {
            return;
        }

        if ($rootContent->id === $content->id) {
            return;
        }

        $metasIdentifier = $this->configResolver->getParameter('fieldtype_metas_identifier', 'masilia_ibexa_seo');
        $stillNeeded = false;
        $rootMetas = $this->innerComputeMetas($rootContent, $metasIdentifier, $stillNeeded);

        foreach ($contentMetas as $key => $meta) {
            if (\in_array($key, self::NOT_INHERITED, true) || !$meta->isEmpty() || !\array_key_exists($key, $rootMetas)) {
                continue;
            }
            $meta->setContent($rootMetas[$key]->getContent());
        }
    }

    protected function innerComputeMetas(
        Content $content,
        $field,
        &$needFallback = false
    ): array {
        if ($field instanceof Field) {
            $metasFieldValue = $field->value;
            $fieldDefIdentifier = $field->fieldDefIdentifier;
        } else {
            $metasFieldValue = $content->getFieldValue($field);
            $fieldDefIdentifier = $field;
        }

        if ($metasFieldValue instanceof MetasFieldValue) {
            $metasConfig = $this->configResolver->getParameter('fieldtype_metas', 'masilia_ibexa_seo');
            // as the configuration is the last fallback we need to loop on it.
            foreach (array_keys($metasConfig) as $metaName) {
                if ($metasFieldValue->nameExists($metaName)) {
                    $meta = $metasFieldValue->metas[$metaName];
                } else {
                    $meta = new Meta($metaName);
                    $metasFieldValue->metas[$metaName] = $meta;
                }

                /** @var Meta $meta */
                if ($meta->isEmpty()) {
                    $meta->setContent($metasConfig[$meta->getName()]['default_pattern']);
                    $fieldDefinition = $content->getContentType()->getFieldDefinition($fieldDefIdentifier);
                    $configuration = $fieldDefinition->getFieldSettings()['configuration'];
                    // but if we need something is the configuration we take it
                    if (isset($configuration[$meta->getName()]) && '' !== $configuration[$meta->getName()]) {
                        $meta->setContent($configuration[$meta->getName()]);
                    }
                }
                if (!$this->metaNameSchema->resolveMeta($meta, $content)) {
                    $needFallback = true;
                }
            }

            return $metasFieldValue->metas;
        }

        return [];
    }

    public function getName()
    {
        return 'novaezseo_extension';
    }

    public function getGlobals(): array
    {
        $identifier = $this->configResolver->getParameter('fieldtype_metas_identifier', 'masilia_ibexa_seo');
        $fieldtypeMetas = $this->configResolver->getParameter('fieldtype_metas', 'masilia_ibexa_seo');
        // What the current site set in the database, the YAML configuration otherwise.
        $metas = $this->settings->get(SettingKey::DEFAULT_METAS) ?? [];
        $links = $this->settings->get(SettingKey::DEFAULT_LINKS) ?? [];
        $gatracker = $this->settings->get(SettingKey::GOOGLE_GATRACKER);
        $anonymizeIp = $this->settings->get(SettingKey::GOOGLE_ANONYMIZE_IP);
        $trackerId = \is_string($gatracker) && '' !== trim($gatracker) && '~' !== trim($gatracker) ? trim($gatracker) : null;
        $novaeZseo = [
            'fieldtype_metas_identifier' => $identifier,
            'fieldtype_metas' => $fieldtypeMetas,
            'default_metas' => $metas,
            'default_links' => $links,
            'google_gatracker' => '~' !== $gatracker ? $gatracker : null,
            'google_anonymizeIp' => null !== $anonymizeIp ? (bool) $anonymizeIp : true,
            // What the template of the tracker needs: the id, whether it is a Google Analytics 4 id (the only kind that exists any more),
            // and whether masilia/ibexa-consent is there to hold the script back until the visitor accepts it.
            'analytics' => [
                'id' => $trackerId,
                'valid' => null !== $trackerId && 1 === preg_match('/^G-[A-Z0-9]+$/', $trackerId),
                'consent' => $this->consentAvailable,
            ],
        ];

        // `nova_ezseo` is the name the templates of novactive/ezseobundle use: kept as an alias.
        return ['masilia_seo' => $novaeZseo, 'nova_ezseo' => $novaeZseo];
    }
}
