<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Migration;

use InvalidArgumentException;
use Kaliop\IbexaMigrationBundle\API\Exception\InvalidStepDefinitionException;
use Kaliop\IbexaMigrationBundle\API\Exception\MigrationBundleException;
use Kaliop\IbexaMigrationBundle\Core\Executor\RepositoryExecutor;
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
 * @internal
 */
final class SettingsExecutor extends RepositoryExecutor
{
    protected $supportedStepTypes = ['seo'];
    protected $supportedActions = ['update', 'reset'];

    public function __construct(private readonly SiteRegistry $sites, private readonly SiteSettings $settings)
    {
    }

    protected function update($step)
    {
        $site = $this->site($step);
        $settings = $this->resolveReferencesRecursively($step->dsl['settings'] ?? null);
        if (!\is_array($settings) || [] === $settings) {
            throw new InvalidStepDefinitionException("The 'settings' key of a seo step must be a map of setting => value");
        }

        try {
            $this->settings->save($site->identifier, $settings);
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
            $this->settings->reset($site->identifier, $key);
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
        $site = $this->sites->find($identifier);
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
