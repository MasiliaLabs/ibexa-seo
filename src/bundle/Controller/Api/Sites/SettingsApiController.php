<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSeo\Controller\Api\Sites;

use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SiteSettings;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The SEO settings of a site for the admin page. Needs `masilia/ibexa-sites`. A site the roles do not allow answers like one that does not
 * exist (404), so that nobody can find out which sites exist.
 *
 * @internal
 */
final readonly class SettingsApiController
{
    public function __construct(
        private SiteRegistry $sites,
        private SitePermissions $permissions,
        private SiteSettings $settings,
        private PermissionResolver $permissionResolver,
    ) {
    }

    #[Route(path: '/seo/api/sites', name: 'masilia_seo_api_sites', methods: ['GET'])]
    public function sites(): JsonResponse
    {
        // Not signed in, or no `masilia_seo/view` at all: say so, instead of an empty list.
        if (!$this->permissionResolver->hasAccess('masilia_seo', 'view')) {
            return new JsonResponse(['message' => 'Limited access.'], 403);
        }

        $items = [];
        foreach ($this->sites->list() as $site) {
            if ($this->permissions->can(SitePermissions::VIEW, $site)) {
                $items[] = [
                    'identifier' => $site->identifier,
                    'name' => $site->name,
                    'manage' => $this->permissions->can(SitePermissions::MANAGE, $site),
                ];
            }
        }

        return new JsonResponse(['items' => $items, 'keys' => SettingKey::all()]);
    }

    #[Route(path: '/seo/api/settings/{site}', name: 'masilia_seo_api_settings_get', requirements: ['site' => '[A-Za-z0-9_-]{1,128}'], methods: ['GET'])]
    public function get(string $site): JsonResponse
    {
        $found = $this->allowed($site, SitePermissions::VIEW);
        if (!$found instanceof Site) {
            return self::unknown();
        }

        return new JsonResponse(['site' => $found->identifier, 'settings' => (object) $this->settings->forSite($found->identifier)]);
    }

    #[Route(path: '/seo/api/settings/{site}', name: 'masilia_seo_api_settings_put', requirements: ['site' => '[A-Za-z0-9_-]{1,128}'], methods: ['PUT'])]
    public function put(string $site, Request $request): JsonResponse
    {
        $found = $this->allowed($site, SitePermissions::MANAGE);
        if (!$found instanceof Site) {
            return self::unknown();
        }

        $data = json_decode($request->getContent(), true);
        $values = \is_array($data) ? ($data['settings'] ?? null) : null;
        if (!\is_array($values) || [] === $values) {
            return new JsonResponse(['message' => 'The body must be {"settings": {key: value}} with at least one key.'], 400);
        }

        // One by one, so that the page can show the problem next to its field; nothing is written unless all are valid.
        $problems = [];
        foreach ($values as $key => $value) {
            try {
                $this->settings->validate([(string) $key => $value]);
            } catch (InvalidArgumentException $e) {
                $problems[] = ['path' => (string) $key, 'message' => $e->getMessage()];
            }
        }
        if ([] !== $problems) {
            return new JsonResponse(['message' => 'Some settings are not valid.', 'problems' => $problems], 422);
        }

        $this->settings->save($found->identifier, $values);

        return new JsonResponse(['site' => $found->identifier, 'settings' => (object) $this->settings->forSite($found->identifier)]);
    }

    #[Route(path: '/seo/api/settings/{site}/{key}', name: 'masilia_seo_api_settings_reset', requirements: ['site' => '[A-Za-z0-9_-]{1,128}', 'key' => '[A-Za-z0-9_]{1,64}'], methods: ['DELETE'], defaults: ['key' => null])]
    public function reset(string $site, ?string $key = null): JsonResponse
    {
        $found = $this->allowed($site, SitePermissions::MANAGE);
        if (!$found instanceof Site) {
            return self::unknown();
        }

        try {
            $this->settings->reset($found->identifier, $key);
        } catch (InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 422);
        }

        return new JsonResponse(['site' => $found->identifier, 'settings' => (object) $this->settings->forSite($found->identifier)]);
    }

    private function allowed(string $identifier, string $function): ?Site
    {
        $site = $this->sites->find($identifier);

        return $site instanceof Site && $this->permissions->can($function, $site) ? $site : null;
    }

    private static function unknown(): JsonResponse
    {
        return new JsonResponse(['message' => 'There is no such site (or your roles do not allow it).'], 404);
    }
}
