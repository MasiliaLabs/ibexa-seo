<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Command;

use InvalidArgumentException;
use Masilia\Bundle\IbexaSeo\Command\ExportSettingsCommand;
use Masilia\Bundle\IbexaSeo\Command\ImportSettingsCommand;
use Masilia\Contracts\IbexaSeo\Settings\SettingsFile;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaSeo\Tests\Unit\Support\ArraySiteSettings;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class ExportImportTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir().'/seo-settings-'.bin2hex(random_bytes(4)).'.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testWhatIsExportedIsImportedBackIntoAnotherSite(): void
    {
        $source = new ArraySiteSettings(['google_gatracker' => 'G-ABC123', 'default_metas' => ['description' => 'Équipe & co']]);
        $export = new CommandTester(new ExportSettingsCommand($this->registry(), $source));
        self::assertSame(0, $export->execute(['site' => 'imal', 'file' => $this->file]));

        $target = new ArraySiteSettings(['bing_verification' => 'old']);
        $import = new CommandTester(new ImportSettingsCommand($this->registry(), $target));
        self::assertSame(0, $import->execute(['file' => $this->file, '--site' => 'mattcch']));

        self::assertSame(['google_gatracker' => 'G-ABC123', 'default_metas' => ['description' => 'Équipe & co']], $target->forSite('mattcch'), 'what the file does not say is forgotten');
    }

    public function testMergeKeepsWhatTheFileDoesNotMention(): void
    {
        file_put_contents($this->file, SettingsFile::encode('imal', ['google_gatracker' => 'G-ABC123']));
        $target = new ArraySiteSettings(['bing_verification' => 'keep']);

        (new CommandTester(new ImportSettingsCommand($this->registry(), $target)))->execute(['file' => $this->file, '--merge' => true]);

        self::assertSame(['bing_verification' => 'keep', 'google_gatracker' => 'G-ABC123'], $target->forSite('imal'));
    }

    public function testOneInvalidValueChangesNothing(): void
    {
        file_put_contents($this->file, SettingsFile::encode('imal', ['bing_verification' => 'fine', 'google_gatracker' => 'UA-1-1']));
        $target = new ArraySiteSettings(['google_verification' => 'keep']);
        $tester = new CommandTester(new ImportSettingsCommand($this->registry(), $target));

        self::assertSame(1, $tester->execute(['file' => $this->file]));
        self::assertStringContainsString('Google Analytics 4', $tester->getDisplay());
        self::assertSame(['google_verification' => 'keep'], $target->forSite('imal'));
    }

    public function testDryRunWritesNothing(): void
    {
        file_put_contents($this->file, SettingsFile::encode('imal', ['google_gatracker' => 'G-ABC123']));
        $target = new ArraySiteSettings();
        $tester = new CommandTester(new ImportSettingsCommand($this->registry(), $target));

        self::assertSame(0, $tester->execute(['file' => $this->file, '--dry-run' => true]));
        self::assertSame([], $target->forSite('imal'));
        self::assertStringContainsString('nothing was written', $tester->getDisplay());
    }

    public function testAnUnknownSiteAndAForeignFileAreRefused(): void
    {
        file_put_contents($this->file, SettingsFile::encode('nope', ['google_gatracker' => 'G-ABC123']));
        $tester = new CommandTester(new ImportSettingsCommand($this->registry(), new ArraySiteSettings()));
        self::assertSame(1, $tester->execute(['file' => $this->file]));
        self::assertStringContainsString('no site "nope"', $tester->getDisplay());

        file_put_contents($this->file, '{"format":"something-else"}');
        self::assertSame(1, $tester->execute(['file' => $this->file]));
        self::assertSame(1, $tester->execute(['file' => $this->file.'.missing']));
        self::assertSame(1, (new CommandTester(new ExportSettingsCommand($this->registry(), new ArraySiteSettings())))->execute(['site' => 'nope']));
    }

    public function testTheFileFormatIsChecked(): void
    {
        foreach (['not json', '{"format":"masilia-seo-site-settings","version":2,"site":"a","settings":{}}', '{"format":"masilia-seo-site-settings","version":1,"site":"a"}'] as $bad) {
            try {
                SettingsFile::decode($bad);
                self::fail('Accepted: '.$bad);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        self::assertSame(['site' => 'a', 'settings' => []], SettingsFile::decode(SettingsFile::encode('a', [])));
    }

    private function registry(): SiteRegistry
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('find')->willReturnCallback(
            static fn (string $identifier): ?Site => \in_array($identifier, ['imal', 'mattcch'], true) ? new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', []) : null
        );

        return $registry;
    }
}
