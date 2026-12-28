<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Settings;

use Doctrine\DBAL\Driver\PDO\Exception as PdoDriverException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\ConnectionException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use Masilia\Contracts\IbexaSites\CurrentSite;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaSeo\Tests\Unit\Support\ConfigResolverStub;
use Masilia\Lib\IbexaSeo\Entity\SiteSettingsRecord;
use Masilia\Lib\IbexaSeo\Settings\DoctrineSiteSettings;
use Masilia\Lib\IbexaSeo\Settings\SettingsResolver;
use Masilia\Lib\IbexaSeo\Settings\SettingsValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    private EntityManager $em;
    private ?string $current = 'imal';

    protected function setUp(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $config = ORMSetup::createAttributeMetadataConfiguration([\dirname(__DIR__, 3).'/src/lib/Entity'], true);
        $this->em = new EntityManager($connection, $config);
        (new SchemaTool($this->em))->createSchema([$this->em->getClassMetadata(SiteSettingsRecord::class)]);
    }

    public function testTheDatabaseWinsOverTheYaml(): void
    {
        $settings = $this->settings();
        $settings->save('imal', [SettingKey::GOOGLE_VERIFICATION => 'abc123', SettingKey::GOOGLE_ANONYMIZE_IP => false]);

        $resolver = $this->resolver($settings, [SettingKey::GOOGLE_VERIFICATION => 'fromyaml', SettingKey::BING_VERIFICATION => 'bingyaml', SettingKey::GOOGLE_ANONYMIZE_IP => true]);

        self::assertSame('abc123', $resolver->get(SettingKey::GOOGLE_VERIFICATION));
        self::assertFalse($resolver->get(SettingKey::GOOGLE_ANONYMIZE_IP), 'false is a value of the site, not "not set"');
        self::assertSame('bingyaml', $resolver->get(SettingKey::BING_VERIFICATION), 'a key the site did not set falls back to the YAML');
    }

    public function testWithoutACurrentSiteTheYamlApplies(): void
    {
        $settings = $this->settings();
        $settings->save('imal', [SettingKey::GOOGLE_VERIFICATION => 'abc123']);
        $this->current = null;

        self::assertSame('fromyaml', $this->resolver($settings, [SettingKey::GOOGLE_VERIFICATION => 'fromyaml'])->get(SettingKey::GOOGLE_VERIFICATION));
    }

    public function testASiteDoesNotSeeTheSettingsOfAnother(): void
    {
        $settings = $this->settings();
        $settings->save('other', [SettingKey::GOOGLE_VERIFICATION => 'secret']);

        self::assertSame('fromyaml', $this->resolver($settings, [SettingKey::GOOGLE_VERIFICATION => 'fromyaml'])->get(SettingKey::GOOGLE_VERIFICATION));
    }

    public function testTheTildeOfTheConfigurationTreeMeansNotSet(): void
    {
        self::assertNull($this->resolver($this->settings(), [SettingKey::GOOGLE_GATRACKER => '~'])->get(SettingKey::GOOGLE_GATRACKER));
        self::assertNull($this->resolver($this->settings(), [])->get(SettingKey::GOOGLE_GATRACKER));
    }

    public function testWithoutTheTableTheYamlApplies(): void
    {
        (new SchemaTool($this->em))->dropSchema([$this->em->getClassMetadata(SiteSettingsRecord::class)]);

        self::assertSame('fromyaml', $this->resolver($this->settings(), [SettingKey::GOOGLE_VERIFICATION => 'fromyaml'])->get(SettingKey::GOOGLE_VERIFICATION));
    }

    public function testWithoutADatabaseTheYamlApplies(): void
    {
        // The registry of the sites is in the database: when it cannot be reached (the build of an image) there is no current site.
        $unreachable = new readonly class implements CurrentSite {
            public function siteaccess(): ?string
            {
                return null;
            }

            public function site(): ?Site
            {
                throw new ConnectionException(PdoDriverException::new(new \PDOException('Connection refused', 2002)), null);
            }
        };
        $settings = new DoctrineSiteSettings($this->em, new SettingsValidator(), $unreachable);

        self::assertSame('fromyaml', $this->resolver($settings, [SettingKey::GOOGLE_VERIFICATION => 'fromyaml'])->get(SettingKey::GOOGLE_VERIFICATION));
    }

    public function testASettingsReadThatCannotReachTheDatabaseIsNotRemembered(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_mysql', 'host' => '127.0.0.1', 'port' => 1, 'user' => 'x', 'dbname' => 'x']);
        $config = ORMSetup::createAttributeMetadataConfiguration([\dirname(__DIR__, 3).'/src/lib/Entity'], true);
        $settings = new DoctrineSiteSettings(new EntityManager($connection, $config), new SettingsValidator());

        self::assertSame([], $settings->forSite('imal'));
        self::assertSame([], $settings->forSite('imal'), 'asked again, it tries again instead of keeping the empty answer');
    }

    public function testResetForgetsAKeyOrEverythingAndTheRowGoesWhenEmpty(): void
    {
        $settings = $this->settings();
        $settings->save('imal', [SettingKey::GOOGLE_VERIFICATION => 'abc', SettingKey::BING_VERIFICATION => 'def']);

        $settings->reset('imal', SettingKey::GOOGLE_VERIFICATION);
        self::assertSame([SettingKey::BING_VERIFICATION => 'def'], $settings->forSite('imal'));

        $settings->reset('imal');
        self::assertSame([], $settings->forSite('imal'));
        self::assertNull($this->em->find(SiteSettingsRecord::class, 'imal'));
    }

    public function testNullOrEmptyForgetsTheKeyAndTheRestStays(): void
    {
        $settings = $this->settings();
        $settings->save('imal', [SettingKey::GOOGLE_VERIFICATION => 'abc', SettingKey::BING_VERIFICATION => 'def']);
        $settings->save('imal', [SettingKey::GOOGLE_VERIFICATION => '']);

        self::assertSame([SettingKey::BING_VERIFICATION => 'def'], $settings->forSite('imal'));
    }

    public function testWhatIsSavedIsReadBackByANewInstance(): void
    {
        $this->settings()->save('imal', [SettingKey::DEFAULT_METAS => ['description' => 'Équipe & co']]);

        $this->em->clear();
        self::assertSame(['description' => 'Équipe & co'], $this->settings()->forSite('imal')[SettingKey::DEFAULT_METAS]);
    }

    public function testAnUnknownKeyIsRefusedEverywhere(): void
    {
        $settings = $this->settings();
        foreach ([
            static fn () => $settings->save('imal', ['sitemap_excludes' => []]),
            static fn () => $settings->get('sitemap_excludes'),
            static fn () => $settings->reset('imal', 'nope'),
        ] as $call) {
            try {
                $call();
                self::fail('An unknown key was accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testASiteIdentifierIsChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->save("imal'; DROP", [SettingKey::GOOGLE_VERIFICATION => 'abc']);
    }

    public function testAnInvalidSaveWritesNothing(): void
    {
        $settings = $this->settings();
        try {
            $settings->save('imal', [SettingKey::BING_VERIFICATION => 'ok', SettingKey::GOOGLE_GATRACKER => 'UA-1-1']);
            self::fail('UA id accepted');
        } catch (InvalidArgumentException) {
        }

        self::assertSame([], $settings->forSite('imal'));
        self::assertNull($this->em->find(SiteSettingsRecord::class, 'imal'));
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('invalid')]
    public function testInvalidValuesAreRefused(string $key, mixed $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SettingsValidator())->normalize($key, $value);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function invalid(): iterable
    {
        yield 'path in a verification key' => [SettingKey::GOOGLE_VERIFICATION, '../x'];
        yield 'Universal Analytics' => [SettingKey::GOOGLE_GATRACKER, 'UA-123-1'];
        yield 'injection in the tracker' => [SettingKey::GOOGLE_GATRACKER, 'G-1"><script>'];
        yield 'not a boolean' => [SettingKey::GOOGLE_ANONYMIZE_IP, 'maybe'];
        yield 'line break adds a rule' => [SettingKey::ROBOTS, ['disallow' => ["/a\nUser-agent: x"]]];
        yield 'unknown robots key' => [SettingKey::ROBOTS, ['crawl_delay' => 5]];
        yield 'rule without agent' => [SettingKey::ROBOTS, ['rules' => [['user_agents' => [], 'disallow' => ['/']]]]];
        yield 'sitemap not http' => [SettingKey::ROBOTS, ['sitemap' => [['url' => 'javascript:alert(1)']]]];
        yield 'sitemap with two kinds' => [SettingKey::ROBOTS, ['sitemap' => [['url' => 'https://a.test/s.xml', 'route' => 'x']]]];
        yield 'meta name with a space' => [SettingKey::DEFAULT_METAS, ['bad name' => 'x']];
        yield 'meta content not text' => [SettingKey::DEFAULT_METAS, ['description' => ['x']]];
        yield 'link without href' => [SettingKey::DEFAULT_LINKS, ['canonical' => ['rel' => 'x']]];
    }

    public function testRobotsIsGivenInTheShapeTheControllerReads(): void
    {
        $robots = (new SettingsValidator())->normalize(SettingKey::ROBOTS, [
            'disallow' => [' /private '],
            'rules' => [['user_agents' => ['GPTBot'], 'disallow' => ['/']]],
            'sitemap' => [['route' => '_novaseo_sitemap_index'], ['url' => 'https://example.test/s.xml']],
        ]);

        self::assertSame([
            'sitemap' => [['route' => '_novaseo_sitemap_index'], ['url' => 'https://example.test/s.xml']],
            'allow' => [],
            'disallow' => ['/private'],
            'rules' => [['user_agents' => ['GPTBot'], 'allow' => [], 'disallow' => ['/']]],
        ], $robots);
    }

    public function testBooleanLikeValuesAreNormalised(): void
    {
        self::assertTrue((new SettingsValidator())->normalize(SettingKey::GOOGLE_ANONYMIZE_IP, '1'));
        self::assertFalse((new SettingsValidator())->normalize(SettingKey::GOOGLE_ANONYMIZE_IP, 'false'));
        self::assertNull((new SettingsValidator())->normalize(SettingKey::GOOGLE_ANONYMIZE_IP, null));
    }

    private function settings(): DoctrineSiteSettings
    {
        $current = new readonly class($this) implements CurrentSite {
            public function __construct(private SettingsTest $test)
            {
            }

            public function siteaccess(): ?string
            {
                return null;
            }

            public function site(): ?Site
            {
                $identifier = $this->test->currentIdentifier();

                return null === $identifier ? null : new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', []);
            }
        };

        return new DoctrineSiteSettings($this->em, new SettingsValidator(), $current);
    }

    public function currentIdentifier(): ?string
    {
        return $this->current;
    }

    /**
     * @param array<string, mixed> $yaml
     */
    private function resolver(DoctrineSiteSettings $settings, array $yaml): SettingsResolver
    {
        return new SettingsResolver($settings, new ConfigResolverStub($yaml));
    }
}
