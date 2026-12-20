<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Capability;

use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSeo\Access\SitePermissions;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use Masilia\Lib\IbexaSeo\Access\SiteScope;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSettingsGetCapability;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSettingsResetCapability;
use Masilia\Lib\IbexaSeo\Capability\Site\SeoSettingsSetCapability;
use Masilia\Lib\IbexaSeo\Settings\SettingsValidator;
use PHPUnit\Framework\TestCase;

final class SeoSettingsCapabilitiesTest extends TestCase
{
    public function testGetReadsWhatTheSiteSetAndNothingElse(): void
    {
        $settings = new ArraySiteSettings(['google_verification' => 'abc']);
        $result = $this->get($settings, ['view' => ['imal']])->execute(['site' => 'imal'])->toArray();

        self::assertEquals((object) ['google_verification' => 'abc'], $result['data']['settings']);
        self::assertSame(Risk::READ, $this->get($settings, [])->risk());
    }

    public function testASiteTheRolesDoNotAllowAnswersLikeAnUnknownOne(): void
    {
        $settings = new ArraySiteSettings();
        $capability = $this->set($settings, ['manage' => ['imal']]);

        $refused = $capability->execute(['site' => 'mattcch', 'values' => ['google_verification' => 'x']])->toArray();
        $unknown = $capability->execute(['site' => 'nope', 'values' => ['google_verification' => 'x']])->toArray();

        self::assertFalse($refused['success']);
        self::assertSame(str_replace('mattcch', 'X', $refused['message']), str_replace('nope', 'X', $unknown['message']));
        self::assertSame([], $settings->forSite('mattcch'));
        self::assertNotNull($capability->validate(['site' => 'mattcch', 'values' => ['google_verification' => 'x']]));
    }

    public function testSetWritesValidatedValuesAndForgetsNullOnes(): void
    {
        $settings = new ArraySiteSettings(['bing_verification' => 'old']);
        $capability = $this->set($settings, ['manage' => ['imal']]);

        $result = $capability->execute(['site' => 'imal', 'values' => ['google_gatracker' => 'G-ABC123', 'bing_verification' => null]])->toArray();

        self::assertTrue($result['success']);
        self::assertSame(['google_gatracker' => 'G-ABC123'], $settings->forSite('imal'));
    }

    public function testAnInvalidValueWritesNothingAndSaysWhy(): void
    {
        $settings = new ArraySiteSettings(['bing_verification' => 'keep']);
        $capability = $this->set($settings, ['manage' => ['imal']]);
        $arguments = ['site' => 'imal', 'values' => ['bing_verification' => 'fine', 'google_gatracker' => 'UA-1-1']];

        self::assertStringContainsString('Google Analytics 4', (string) $capability->validate($arguments));
        $result = $capability->execute($arguments)->toArray();

        self::assertFalse($result['success']);
        self::assertSame(['bing_verification' => 'keep'], $settings->forSite('imal'));
    }

    public function testAnUnknownKeyAndEmptyValuesAreRefused(): void
    {
        $capability = $this->set(new ArraySiteSettings(), ['manage' => ['imal']]);

        self::assertNotNull($capability->validate(['site' => 'imal', 'values' => ['sitemap_excludes' => []]]));
        self::assertNotNull($capability->validate(['site' => 'imal', 'values' => []]));
        self::assertNotNull($capability->validate(['site' => 'imal']));
        self::assertNull($capability->validate(['site' => 'imal', 'values' => ['google_anonymizeIp' => false]]));
    }

    public function testThePreviewWritesNothing(): void
    {
        $settings = new ArraySiteSettings();
        $preview = $this->set($settings, ['manage' => ['imal']])->preview(['site' => 'imal', 'values' => ['google_gatracker' => 'G-ABC123', 'bing_verification' => '']]);

        $labels = array_column($preview->rows, 0);
        self::assertContains('google_gatracker', $labels);
        self::assertContains('bing_verification', $labels);
        self::assertSame([], $settings->forSite('imal'));
    }

    public function testResetForgetsOneKeyOrAllAndIsDestructive(): void
    {
        $settings = new ArraySiteSettings(['google_verification' => 'a', 'bing_verification' => 'b']);
        $capability = $this->reset($settings, ['manage' => ['imal']]);

        $capability->execute(['site' => 'imal', 'key' => 'google_verification']);
        self::assertSame(['bing_verification' => 'b'], $settings->forSite('imal'));

        $capability->execute(['site' => 'imal']);
        self::assertSame([], $settings->forSite('imal'));
        self::assertSame(Risk::DESTRUCTIVE, $capability->risk());
        self::assertNotNull($capability->validate(['site' => 'imal', 'key' => 'nope']));
    }

    public function testEachWriteNeedsManageAndTheReadNeedsView(): void
    {
        $settings = new ArraySiteSettings();

        self::assertSame([['masilia_seo', 'view']], $this->get($settings, [])->requires());
        self::assertSame([['masilia_seo', 'manage']], $this->set($settings, [])->requires());
        self::assertSame([['masilia_seo', 'manage']], $this->reset($settings, [])->requires());
    }

    /** @param array<string, list<string>> $grants */
    private function get(ArraySiteSettings $settings, array $grants): SeoSettingsGetCapability
    {
        return new SeoSettingsGetCapability($this->scope($grants), $settings);
    }

    /** @param array<string, list<string>> $grants */
    private function set(ArraySiteSettings $settings, array $grants): SeoSettingsSetCapability
    {
        return new SeoSettingsSetCapability($this->scope($grants), $settings, new SettingsValidator());
    }

    /** @param array<string, list<string>> $grants */
    private function reset(ArraySiteSettings $settings, array $grants): SeoSettingsResetCapability
    {
        return new SeoSettingsResetCapability($this->scope($grants), $settings);
    }

    /**
     * @param array<string, list<string>> $grants function => identifiers of the sites the role reaches
     */
    private function scope(array $grants): SiteScope
    {
        $sites = [];
        foreach (['imal', 'mattcch'] as $identifier) {
            $sites[] = new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', []);
        }
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn($sites);

        $permissions = $this->createStub(SitePermissions::class);
        $permissions->method('can')->willReturnCallback(
            static fn (string $function, Site $site): bool => \in_array($site->identifier, $grants[$function] ?? [], true)
                || (SitePermissions::VIEW === $function && \in_array($site->identifier, $grants['manage'] ?? [], true))
        );

        return new SiteScope($registry, $permissions);
    }
}
