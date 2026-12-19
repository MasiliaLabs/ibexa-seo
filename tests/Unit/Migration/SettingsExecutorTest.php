<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Migration;

use Kaliop\IbexaMigrationBundle\API\Exception\InvalidStepDefinitionException;
use Kaliop\IbexaMigrationBundle\API\Exception\MigrationBundleException;
use Kaliop\IbexaMigrationBundle\API\Value\MigrationStep;
use Kaliop\IbexaMigrationBundle\Core\ReferenceResolver\CustomReferenceResolver;
use Masilia\Bundle\IbexaSeo\Migration\SettingsExecutor;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/** The step is run through its own methods: what `execute()` adds (the admin login, `mode`) is the migration bundle's. */
final class SettingsExecutorTest extends TestCase
{
    private ArraySiteSettings $settings;
    private CustomReferenceResolver $references;
    private SettingsExecutor $executor;

    protected function setUp(): void
    {
        $this->settings = new ArraySiteSettings(['bing_verification' => 'old']);
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('find')->willReturnCallback(
            static fn (string $identifier): ?Site => 'imal' === $identifier ? new Site('imal', 'Imal', SiteStatus::Active, 62, 'standard', []) : null
        );
        $this->references = new CustomReferenceResolver();
        $this->executor = new SettingsExecutor($registry, $this->settings);
        $this->executor->setReferenceResolver($this->references);
    }

    /** @param array<string, mixed> $dsl */
    private function step(string $mode, array $dsl): mixed
    {
        return (new ReflectionMethod($this->executor, $mode))->invoke($this->executor, new MigrationStep('seo', ['mode' => $mode] + $dsl));
    }

    public function testTheStepIsTheSeoStepWithItsTwoActions(): void
    {
        self::assertSame(['seo'], $this->executor->supportedTypes());
    }

    public function testUpdateSetsAndForgetsKeysAndSetsTheReferences(): void
    {
        $site = $this->step('update', [
            'site' => 'imal',
            'settings' => ['google_gatracker' => 'G-ABC123', 'bing_verification' => null],
            'references' => [['identifier' => 'seo_site', 'attribute' => 'site'], ['identifier' => 'seo_root', 'attribute' => 'root_location_id']],
        ]);

        self::assertInstanceOf(Site::class, $site);
        self::assertSame(['google_gatracker' => 'G-ABC123'], $this->settings->forSite('imal'));
        self::assertSame('imal', $this->references->getReferenceValue('seo_site'));
        self::assertSame(62, $this->references->getReferenceValue('seo_root'));
    }

    public function testResetForgetsOneKeyOrAll(): void
    {
        $this->settings->save('imal', ['google_verification' => 'a']);

        $this->step('reset', ['site' => 'imal', 'key' => 'google_verification']);
        self::assertSame(['bing_verification' => 'old'], $this->settings->forSite('imal'));

        $this->step('reset', ['site' => 'imal']);
        self::assertSame([], $this->settings->forSite('imal'));
    }

    public function testAnInvalidValueFailsTheMigrationAndWritesNothing(): void
    {
        $this->expectException(MigrationBundleException::class);
        try {
            $this->step('update', ['site' => 'imal', 'settings' => ['bing_verification' => 'new', 'google_gatracker' => 'UA-1-1']]);
        } finally {
            self::assertSame(['bing_verification' => 'old'], $this->settings->forSite('imal'));
        }
    }

    public function testAnUnknownSiteAndABadDefinitionAreRefused(): void
    {
        foreach ([
            [MigrationBundleException::class, 'update', ['site' => 'nope', 'settings' => ['bing_verification' => 'x']]],
            [InvalidStepDefinitionException::class, 'update', ['settings' => ['bing_verification' => 'x']]],
            [InvalidStepDefinitionException::class, 'update', ['site' => 'imal']],
            [InvalidStepDefinitionException::class, 'update', ['site' => 'imal', 'settings' => []]],
            [MigrationBundleException::class, 'reset', ['site' => 'imal', 'key' => 'nope']],
        ] as [$exception, $mode, $dsl]) {
            try {
                $this->step($mode, $dsl);
                self::fail('Accepted: '.json_encode($dsl));
            } catch (\Throwable $e) {
                self::assertInstanceOf($exception, $e, json_encode($dsl));
            }
        }
    }
}
