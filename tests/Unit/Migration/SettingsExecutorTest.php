<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Migration;

use Kaliop\IbexaMigrationBundle\API\Exception\InvalidStepDefinitionException;
use Kaliop\IbexaMigrationBundle\API\Exception\MigrationBundleException;
use Kaliop\IbexaMigrationBundle\API\Value\MigrationStep;
use Kaliop\IbexaMigrationBundle\Core\ReferenceResolver\CustomReferenceResolver;
use Masilia\Bundle\IbexaSeo\Migration\SettingsExecutor;
use Masilia\Contracts\IbexaSeo\Install\FieldTypeMover;
use Masilia\Contracts\IbexaSeo\Install\MovedRows;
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
    /** @var object{moves: list<array{string, string}>}&FieldTypeMover */
    private object $mover;

    protected function setUp(): void
    {
        $this->settings = new ArraySiteSettings(['bing_verification' => 'old']);
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('find')->willReturnCallback(
            static fn (string $identifier): ?Site => 'imal' === $identifier ? new Site('imal', 'Imal', SiteStatus::Active, 62, 'standard', []) : null
        );
        $this->references = new CustomReferenceResolver();
        $this->mover = new class implements FieldTypeMover {
            /** @var list<array{string, string}> */
            public array $moves = [];

            public function pending(string $from, string $to): MovedRows
            {
                return new MovedRows(0, 0);
            }

            public function move(string $from, string $to): MovedRows
            {
                $this->moves[] = [$from, $to];

                return new MovedRows(4, 120);
            }
        };
        $this->executor = new SettingsExecutor($this->mover, $registry, $this->settings);
        $this->executor->setReferenceResolver($this->references);
    }

    /** @param array<string, mixed> $dsl */
    private function step(string $mode, array $dsl): mixed
    {
        return (new ReflectionMethod($this->executor, $mode))->invoke($this->executor, new MigrationStep('seo', ['mode' => $mode] + $dsl));
    }

    public function testTheStepIsTheSeoStep(): void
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

    public function testMigrateFieldTypeMovesToTheNewTypeAndReverseGoesBack(): void
    {
        $moved = $this->step('migrate_field_type', []);
        $this->step('migrate_field_type', ['reverse' => true]);

        self::assertEquals(new MovedRows(4, 120), $moved);
        self::assertSame([['novaseometas', 'masilia_seo_metas'], ['masilia_seo_metas', 'novaseometas']], $this->mover->moves);
    }

    public function testMigrateFieldTypeNeedsNeitherTheRegistryNorTheSettings(): void
    {
        $executor = new SettingsExecutor($this->mover);
        $executor->setReferenceResolver($this->references);

        $moved = (new ReflectionMethod($executor, 'migrate_field_type'))->invoke($executor, new MigrationStep('seo', ['mode' => 'migrate_field_type']));

        self::assertSame(124, $moved->total());
    }

    public function testTheSiteModesSayTheyNeedIbexaSitesWhenItIsNotThere(): void
    {
        $executor = new SettingsExecutor($this->mover);
        $executor->setReferenceResolver($this->references);

        $this->expectException(MigrationBundleException::class);
        $this->expectExceptionMessage('masilia/ibexa-sites');
        (new ReflectionMethod($executor, 'update'))->invoke($executor, new MigrationStep('seo', ['mode' => 'update', 'site' => 'imal', 'settings' => ['robots' => 'x']]));
    }

    public function testReverseMustBeABooleanOtherwiseTheStepIsRefusedAndNothingMoves(): void
    {
        foreach (['true', 1, 'yes', 'false'] as $value) {
            try {
                $this->step('migrate_field_type', ['reverse' => $value]);
                self::fail(sprintf('reverse: %s must be refused', var_export($value, true)));
            } catch (InvalidStepDefinitionException) {
                self::assertSame([], $this->mover->moves);
            }
        }
    }
}
