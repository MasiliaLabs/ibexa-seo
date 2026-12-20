<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Controller;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Masilia\Bundle\IbexaSeo\Controller\SEOController;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\HttpFoundation\Response;

final class SEOControllerTest extends TestCase
{
    private const array ROBOTS = [
        'allow' => ['/public'],
        'disallow' => ['/admin', '/private'],
        'rules' => [['user_agents' => ['GPTBot', 'CCBot'], 'allow' => [], 'disallow' => ['/']]],
        'sitemap' => [['route' => '_novaseo_sitemap_index'], ['url' => 'https://example.org/other.xml']],
    ];

    public function testRobotsInProduction(): void
    {
        $text = $this->robots('prod', self::ROBOTS);

        self::assertSame(
            "User-agent: *\nAllow: /public\nDisallow: /admin\nDisallow: /private\nDisallow: /old\n\n"
            ."User-agent: GPTBot\nDisallow: /\n\nUser-agent: CCBot\nDisallow: /\n\n"
            ."Sitemap: https://example.org/sitemap.xml\nSitemap: https://example.org/other.xml\n",
            str_replace(PHP_EOL, "\n", $text)
        );
    }

    public function testEverythingIsDisallowedOutsideProduction(): void
    {
        $text = str_replace(PHP_EOL, "\n", $this->robots('dev', self::ROBOTS));

        self::assertStringStartsWith("User-agent: *\nDisallow: /\n\n", $text);
        self::assertStringNotContainsString('/public', $text);
        self::assertStringNotContainsString('GPTBot', $text);
    }

    public function testRobotsAreCachedByTheSharedCache(): void
    {
        $controller = $this->controller('prod', ['robots' => self::ROBOTS, 'robots_disallow' => []]);

        self::assertSame(86400, $controller->robotsAction()->getMaxAge());
        self::assertSame('text/plain', $controller->robotsAction()->headers->get('Content-Type'));
    }

    public function testGoogleVerificationAnswersOnlyForTheConfiguredKey(): void
    {
        $controller = $this->controller('prod', ['google_verification' => 'abc123']);

        self::assertSame('google-site-verification: googleabc123.html', $controller->googleVerifAction('abc123')->getContent());
        $this->expectException(NotFoundHttpException::class);
        $controller->googleVerifAction('1234567890');
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unsetKeys')]
    public function testVerificationIsOffWhenNoKeyIsSet(array $parameters): void
    {
        $controller = $this->controller('prod', $parameters);

        $this->expectException(NotFoundHttpException::class);
        $controller->googleVerifAction('1234567890');
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unsetKeys')]
    public function testBingIsOffWhenNoKeyIsSet(array $parameters): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller('prod', $parameters)->bingVerifAction();
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function unsetKeys(): iterable
    {
        yield 'absent' => [[]];
        yield 'null' => [['google_verification' => null, 'bing_verification' => null]];
        yield 'the tilde of the configuration tree' => [['google_verification' => '~', 'bing_verification' => '~']];
        yield 'empty' => [['google_verification' => ' ', 'bing_verification' => '']];
    }

    public function testBingKeyIsEscaped(): void
    {
        $response = $this->controller('prod', ['bing_verification' => 'a&b'])->bingVerifAction();

        self::assertStringContainsString('<user>a&amp;b</user>', (string) $response->getContent());
    }

    public function testTheRobotsOfTheSiteReplacesTheYamlOnes(): void
    {
        $site = ['robots' => ['allow' => [], 'disallow' => ['/only-this-site'], 'rules' => [], 'sitemap' => [['url' => 'https://site.test/s.xml']]]];

        $text = str_replace(PHP_EOL, "\n", (string) $this->controller('prod', ['robots' => self::ROBOTS, 'robots_disallow' => []], $site)->robotsAction()->getContent());

        self::assertSame("User-agent: *\nDisallow: /only-this-site\n\nSitemap: https://site.test/s.xml\n", $text);
        self::assertStringNotContainsString('GPTBot', $text);
    }

    public function testTheVerificationKeysOfTheSiteWinOverTheYamlOnes(): void
    {
        $yaml = ['google_verification' => 'yamlkey', 'bing_verification' => 'yamlbing'];
        $controller = $this->controller('prod', $yaml, ['google_verification' => 'sitekey', 'bing_verification' => 'sitebing']);

        self::assertSame('google-site-verification: googlesitekey.html', $controller->googleVerifAction('sitekey')->getContent());
        self::assertStringContainsString('<user>sitebing</user>', (string) $controller->bingVerifAction()->getContent());
        $this->expectException(NotFoundHttpException::class);
        $controller->googleVerifAction('yamlkey');
    }

    public function testASiteWithoutAKeyFallsBackToTheYaml(): void
    {
        $controller = $this->controller('prod', ['google_verification' => 'yamlkey'], ['bing_verification' => 'sitebing']);

        self::assertSame('google-site-verification: googleyamlkey.html', $controller->googleVerifAction('yamlkey')->getContent());
    }

    /**
     * @param array<string, mixed> $robots
     */
    private function robots(string $environment, array $robots): string
    {
        return (string) $this->controller($environment, ['robots' => $robots, 'robots_disallow' => ['/old']])->robotsAction()->getContent();
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function controller(string $environment, array $parameters, array $site = []): SEOController
    {
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(static fn (string $route): string => 'https://example.org/'.('_novaseo_sitemap_index' === $route ? 'sitemap.xml' : $route));

        $container = new Container();
        $container->set('ibexa.config.resolver', new ConfigResolverStub($parameters));
        $container->set('router', $router);
        $container->set('parameter_bag', new ParameterBag(['kernel.environment' => $environment]));

        $controller = new SEOController(ArraySiteSettings::resolver($parameters, $site));
        $controller->setContainer($container);

        return $controller;
    }
}
