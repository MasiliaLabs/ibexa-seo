<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Settings;

use InvalidArgumentException;
use Masilia\Contracts\IbexaSeo\Settings\SettingKey;
use PHPUnit\Framework\TestCase;

final class SettingKeyTest extends TestCase
{
    public function testTheKnownKeysAreTheOnesOfThePlan(): void
    {
        self::assertSame(
            ['robots', 'google_verification', 'bing_verification', 'google_gatracker', 'google_anonymizeIp', 'default_metas', 'default_links'],
            SettingKey::all()
        );
    }

    public function testEveryKnownKeyIsAccepted(): void
    {
        foreach (SettingKey::all() as $key) {
            self::assertTrue(SettingKey::isKnown($key));
            SettingKey::assertKnown($key);
        }
    }

    public function testAnUnknownKeyIsRefused(): void
    {
        self::assertFalse(SettingKey::isKnown('sitemap_excludes'));
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"sitemap_excludes" is not a setting of a site');

        SettingKey::assertKnown('sitemap_excludes');
    }

    public function testTheMatchIsStrict(): void
    {
        self::assertFalse(SettingKey::isKnown('Robots'));
        self::assertFalse(SettingKey::isKnown(''));
    }
}
