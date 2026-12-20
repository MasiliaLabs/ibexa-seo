<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Migration;

use InvalidArgumentException;
use Kaliop\IbexaMigrationBundle\API\Exception\InvalidStepDefinitionException;
use Kaliop\IbexaMigrationBundle\API\Exception\MigrationBundleException;
use Kaliop\IbexaMigrationBundle\Core\Executor\RepositoryExecutor;
use Masilia\Contracts\IbexaSeo\Install\FieldTypeMover;
use Masilia\Contracts\IbexaSeo\Install\MovedRows;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * The step `type: seo` of the Kaliop migrations: the SEO settings of a site of the registry.
 *
 *     - type: seo
 *       mode: update          # or reset
 *       site: imal
 *       settings: { google_gatracker: G-ABC123XYZ }      # update: a null value forgets the key
 *       key: google_gatracker                             # reset: one key; leave it out to forget them all
 *
 *     - type: seo
 *       mode: migrate_field_type                          # novaseometas -> masilia_seo_metas (field definitions and values)
 *       reverse: true                                     # optional: the way back
 *
 * `update` and `reset` need masilia/ibexa-sites; `migrate_field_type` does not. Clear the caches after it (the content types are cached).
 *
 * @internal
 */
final class SettingsExecutor extends RepositoryExecutor
{
    protected $supportedStepTypes = ['seo'];
    protected $supportedActions = ['update', 'reset', 'migrate_field_type'];

    public function __construct(
        private readonly FieldTypeMover $mover,
        private readonly ?SiteRegistry $sites = null,
        private readonly ?SiteSettings $settings = null,
    ) {
    }

    protected function migrate_field_type($step): MovedRows
    {
        $reverse = false;
        if (isset($step->dsl['reverse'])) {
            $reverse = $this->resolveReference($step->dsl['reverse']);
            if (!\is_bool($reverse)) {
                throw new InvalidStepDefinitionException("The 'reverse' key of a seo step must be true or false (a quoted or numeric value is refused: it would move the wrong way)");
            }
        }
        $from = $reverse ? FieldTypeMover::NEW_IDENTIFIER : FieldTypeMover::OLD_IDENTIFIER;
        $to = $reverse ? FieldTypeMover::OLD_IDENTIFIER : FieldTypeMover::NEW_IDENTIFIER;

        return $this->mover->move($from, $to);
    }

    /** @return array{0: SiteRegistry, 1: SiteSettings} */
    private function sitesAndSettings(): array
    {
        if (null === $this->sites || null === $this->settings) {
            throw new MigrationBundleException("The 'update' and 'reset' modes of a seo step need masilia/ibexa-sites.");
        }

        return [$this->sites, $this->settings];
    }

    protected function update($step)
    {
        $site = $this->site($step);
        $settings = $this->resolveReferencesRecursively($step->dsl['settings'] ?? null);
        if (!\is_array($settings) || [] === $settings) {
            throw new InvalidStepDefinitionException("The 'settings' key of a seo step must be a map of setting => value");
        }

        try {
            $this->sitesAndSettings()[1]->save($site->identifier, $settings);
        } catch (InvalidArgumentException $e) {
            throw new MigrationBundleException($e->getMessage(), 0, $e);
        }
        $this->setReferences($site, $step);

        return $site;
    }

    protected function reset($step)
    {
        $site = $this->site($step);
        $key = isset($step->dsl['key']) ? (string) $this->resolveReference($step->dsl['key']) : null;

        try {
            $this->sitesAndSettings()[1]->reset($site->identifier, $key);
        } catch (InvalidArgumentException $e) {
            throw new MigrationBundleException($e->getMessage(), 0, $e);
        }
        $this->setReferences($site, $step);

        return $site;
    }

    private function site($step): Site
    {
        if (!isset($step->dsl['site'])) {
            throw new InvalidStepDefinitionException("The 'site' key is missing in a seo step");
        }
        $identifier = (string) $this->resolveReference($step->dsl['site']);
        $site = $this->sitesAndSettings()[0]->find($identifier);
        if (!$site instanceof Site) {
            throw new MigrationBundleException(sprintf('There is no site "%s" in the registry.', $identifier));
        }

        return $site;
    }

    protected function getReferencesValues($object, array $referencesDefinitions, $step)
    {
        $refs = [];
        foreach ($referencesDefinitions as $key => $reference) {
            $reference = $this->parseReferenceDefinition($key, $reference);
            $refs[$reference['identifier']] = match ($reference['attribute']) {
                'site', 'identifier' => $object->identifier,
                'root_location_id' => $object->rootLocationId,
                default => throw new InvalidStepDefinitionException('The seo step does not support setting references for attribute '.$reference['attribute']),
            };
        }

        return $refs;
    }
}
