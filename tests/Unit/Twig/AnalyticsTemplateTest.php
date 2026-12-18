<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Twig;

use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Core\MVC\Symfony\Locale\LocaleConverterInterface;
use Masilia\Bundle\IbexaSeo\Twig\IbexaSeoExtension;
use Masilia\Contracts\IbexaSeo\MetaResolver;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class AnalyticsTemplateTest extends TestCase
{
    public function testNothingIsPrintedWithoutAnId(): void
    {
        foreach ([null, '~', '  '] as $id) {
            self::assertSame('', trim($this->render($id, 'prod', true)));
        }
    }

    public function testNothingButAnInertCommentOutsideProduction(): void
    {
        $html = $this->render('G-ABC123', 'dev', true);

        self::assertStringContainsString('<!-- Google Analytics: G-ABC123', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testTheScriptIsHeldByTheConsentWhenThePackageIsThere(): void
    {
        $html = $this->render('G-ABC123', 'prod', true);

        self::assertStringContainsString('HELD[ga4:G-ABC123]', $html);
        self::assertStringNotContainsString('googletagmanager.com', $html);
    }

    public function testWithoutConsentThePackagePrintsTheTagOfGoogleAnalytics4(): void
    {
        $html = $this->render('G-ABC123', 'prod', false);

        self::assertStringContainsString('https://www.googletagmanager.com/gtag/js?id=G-ABC123', $html);
        self::assertStringContainsString("gtag('config', 'G-ABC123')", $html);
        self::assertStringNotContainsString('analytics.js', $html);
    }

    #[DataProvider('notGa4')]
    public function testAnIdThatIsNotGoogleAnalytics4IsNeverPrinted(string $id): void
    {
        $html = $this->render($id, 'prod', true);

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('HELD', $html);
        self::assertStringContainsString('is not a measurement id of Google Analytics 4', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notGa4(): iterable
    {
        yield 'Universal Analytics' => ['UA-12345-1'];
        yield 'an injection' => ['G-1"></script><script>alert(1)</script>'];
        yield 'lower case' => ['g-abc'];
    }

    public function testTheTrackerOfTheSiteWinsOverTheYamlOne(): void
    {
        $html = $this->render('G-YAML1', 'prod', false, ['google_gatracker' => 'G-SITE2']);

        self::assertStringContainsString('G-SITE2', $html);
        self::assertStringNotContainsString('G-YAML1', $html);
    }

    public function testASiteCanSetItsTrackerWhenTheYamlHasNone(): void
    {
        self::assertStringContainsString('HELD[ga4:G-SITE2]', $this->render(null, 'prod', true, ['google_gatracker' => 'G-SITE2']));
    }

    /**
     * @param array<string, mixed> $site
     */
    private function render(?string $trackerId, string $environment, bool $consent, array $site = []): string
    {
        $config = new ConfigResolverStub([
            'fieldtype_metas_identifier' => 'metas',
            'fieldtype_metas' => [],
            'default_metas' => [],
            'default_links' => [],
            'google_gatracker' => $trackerId ?? '~',
            'google_anonymizeIp' => '~',
        ]);
        $extension = new IbexaSeoExtension(
            $this->createMock(Repository::class),
            $this->createMock(MetaResolver::class),
            $config,
            $this->createMock(LocaleConverterInterface::class),
            ArraySiteSettings::resolver($config->all(), $site),
            $consent
        );

        $twig = new Environment(new FilesystemLoader(\dirname(__DIR__, 3).'/src/bundle/Resources/views'), ['strict_variables' => true]);
        $twig->addExtension($extension);
        $twig->addGlobal('app', ['environment' => $environment]);
        $twig->addFunction(new TwigFunction(
            'masilia_consent_script',
            static fn (string $service, array $settings): string => sprintf('HELD[%s:%s]', $service, $settings['id']),
            ['is_safe' => ['html']]
        ));

        return $twig->render('seometas_ga.html.twig');
    }
}
