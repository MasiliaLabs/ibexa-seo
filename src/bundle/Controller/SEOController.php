<?php

/**
 * NovaeZSEOBundle SEOController.
 *
 * @package   Masilia\Bundle\IbexaSeo
 *
 * @author    Novactive <novaseobundle@novactive.com>
 * @copyright 2015 Novactive
 * @license   https://github.com/Novactive/NovaeZSEOBundle/blob/master/LICENSE MIT Licence
 */

namespace Masilia\Bundle\IbexaSeo\Controller;

use DOMDocument;
use Ibexa\Bundle\Core\Controller;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSeo\Settings\SettingsReader;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SEOController extends Controller
{
    public function __construct(private readonly SettingsReader $settings)
    {
    }

        #[\Symfony\Component\Routing\Attribute\Route(path: '/robots.txt', name: 'masilia_seo_robots', methods: ['GET'])]
    public function robotsAction(): Response
    {
        $response = new Response();
        $response->setSharedMaxAge(86400);

        // The robots of the current site when it has its own, the YAML one otherwise.
        $robotsParameters = $this->settings->get(SettingKey::ROBOTS);
        if (!\is_array($robotsParameters)) {
            $robotsParameters = [];
        }
        $backwardCompatibleRules = $this->getConfigResolver()->getParameter(
            'robots_disallow',
            'masilia_ibexa_seo'
        );

        $robotRules = ['*' => []];
        $addRule = function (array|string $paths, bool $allow = true, string $userAgent = '*') use (&$robotRules) {
            if (is_string($paths)) {
                $paths = [$paths];
            }
            foreach ($paths as $path) {
                $robotRules[$userAgent][] = sprintf(
                    '%s: %s',
                    $allow ? 'Allow' : 'Disallow',
                    $path
                );
            }
        };

        if ('prod' !== $this->getParameter('kernel.environment')) {
            $addRule('/', false);
        } else {
            if (\is_array($robotsParameters['allow'] ?? null)) {
                $addRule($robotsParameters['allow']);
            }

            if (\is_array($robotsParameters['disallow'] ?? null)) {
                $addRule($robotsParameters['disallow'], false);
            }

            $rules = $robotsParameters['rules'] ?? [];
            foreach ($rules as $rule) {
                foreach ($rule['user_agents'] as $userAgent) {
                    $addRule($rule['allow'], true, $userAgent);
                    $addRule($rule['disallow'], false, $userAgent);
                }
            }

            if (\is_array($backwardCompatibleRules)) {
                foreach ($backwardCompatibleRules as $rule) {
                    $addRule($rule, false);
                }
            }
        }

        $robotsTxt = '';
        foreach ($robotRules as $userAgent => $userAgentRules) {
            if ([] === $userAgentRules) {
                continue;
            }

            $robotsTxt .= "User-agent: $userAgent".PHP_EOL;
            foreach ($userAgentRules as $userAgentRule) {
                $robotsTxt .= $userAgentRule.PHP_EOL;
            }
            $robotsTxt .= PHP_EOL;
        }

        if (\is_array($robotsParameters['sitemap'] ?? null)) {
            foreach ($robotsParameters['sitemap'] as $sitemapRules) {
                foreach ($sitemapRules as $key => $value) {
                    if ('route' === $key) {
                        $url = $this->generateUrl($value, [], UrlGeneratorInterface::ABSOLUTE_URL);
                        $robotsTxt .= "Sitemap: {$url}".PHP_EOL;
                    }
                    if ('url' === $key) {
                        $robotsTxt .= "Sitemap: {$value}".PHP_EOL;
                    }
                }
            }
        }

        $response->setContent($robotsTxt);
        $response->headers->set('Content-Type', 'text/plain');

        return $response;
    }

    #[\Symfony\Component\Routing\Attribute\Route(
        path: '/google{key}.html',
        name: 'masilia_seo_google_verification',
        requirements: ['key' => '[a-zA-Z0-9]*'],
        methods: ['GET']
    )]
    public function googleVerifAction(string $key): Response
    {
        $expected = $this->verificationKey(SettingKey::GOOGLE_VERIFICATION);
        if (null === $expected || $expected !== $key) {
            throw new NotFoundHttpException('Google Verification Key not found');
        }
        $response = new Response();
        $response->setSharedMaxAge(86400);
        $response->setContent("google-site-verification: google{$key}.html");

        return $response;
    }

    #[\Symfony\Component\Routing\Attribute\Route(path: '/BingSiteAuth.xml', name: 'masilia_seo_bing_verification', methods: ['GET'])]
    public function bingVerifAction(): Response
    {
        $key = $this->verificationKey(SettingKey::BING_VERIFICATION);
        if (null === $key) {
            throw new NotFoundHttpException('Bing Verification Key not found');
        }

        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        $root = $xml->createElement('users');
        $user = $xml->createElement('user');
        $user->appendChild($xml->createTextNode($key));
        $root->appendChild($user);
        $xml->appendChild($root);

        $response = new Response($xml->saveXML());
        $response->setSharedMaxAge(86400);
        $response->headers->set('Content-Type', 'text/xml');

        return $response;
    }

    /**
     * The key of a verification file, or null when it is not set: nothing, empty, or the "~" that the configuration tree gives to an option
     * that no file sets.
     */
    private function verificationKey(string $option): ?string
    {
        $value = $this->settings->get($option);
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $value = trim((string) $value);

        return '' === $value || '~' === $value ? null : $value;
    }
}
