<?php

declare(strict_types=1);

namespace Masilia\IbexaSeo\Tests\Unit\Controller\Api;

use DateTime;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Masilia\Bundle\IbexaSeo\Controller\Api\ImportApiController;
use Masilia\Contracts\IbexaSeo\Redirect\RedirectImporter;
use Masilia\Lib\IbexaSeo\Entity\RedirectImportHistory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class ImportApiControllerTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir().'/seo-import-'.bin2hex(random_bytes(4)).'.txt';
        file_put_contents($this->file, "/a;/b\n");
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    private function controller(RedirectImporter $importer, bool $allowed = true): ImportApiController
    {
        $permissions = $this->createStub(PermissionResolver::class);
        $permissions->method('hasAccess')->willReturnCallback(static fn (string $module, string $function): bool => $allowed && 'novaseobundle.redirects' === $module && 'import' === $function);

        return new ImportApiController($importer, $permissions);
    }

    private function upload(): Request
    {
        return new Request([], [], [], [], ['file' => new UploadedFile($this->file, 'urls.txt', 'text/plain', null, true)]);
    }

    /** @return array<string, mixed> */
    private static function json(JsonResponse $response): array
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testAnImportIsReportedAndKeptInTheHistory(): void
    {
        $importer = $this->createMock(RedirectImporter::class);
        $importer->method('importUrlRedirection')->willReturn([
            'totalImported' => 1, 'totalUrls' => 2, 'fileLog' => 'log-path',
            'return' => [['source' => '/a', 'destination' => '/b', 'msg' => 'ok', 'imported' => 'OK'], ['source' => '/c', 'destination' => '/c', 'msg' => 'exists', 'imported' => 'KO']],
        ]);
        $importer->expects(self::once())->method('saveFileHistory')->with('urls.txt', 'log-path');

        $response = $this->controller($importer)->import($this->upload());

        self::assertSame(201, $response->getStatusCode());
        $data = self::json($response);
        self::assertSame([1, 2], [$data['totalImported'], $data['totalUrls']]);
        self::assertSame([true, false], array_column($data['items'], 'imported'));
    }

    public function testAFileTheImporterRefusesIsAProblemOfTheFile(): void
    {
        $importer = $this->createMock(RedirectImporter::class);
        $importer->method('importUrlRedirection')->willReturn(['errorType' => 'Invalid file']);
        $importer->expects(self::never())->method('saveFileHistory');

        $response = $this->controller($importer)->import($this->upload());

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['file'], array_column(self::json($response)['problems'], 'path'));
    }

    public function testNoFileAndNoRightAreRefused(): void
    {
        $importer = $this->createMock(RedirectImporter::class);
        $importer->expects(self::never())->method('importUrlRedirection');

        self::assertSame(400, $this->controller($importer)->import(new Request())->getStatusCode());
        self::assertSame(403, $this->controller($importer, false)->import($this->upload())->getStatusCode());
        self::assertSame(403, $this->controller($importer, false)->history()->getStatusCode());
    }

    public function testTheHistoryComesNewestFirst(): void
    {
        $old = new RedirectImportHistory();
        $old->setId(1);
        $old->setNameFile('old.txt');
        $old->setDate(new DateTime('2026-01-01 10:00:00'));
        $new = new RedirectImportHistory();
        $new->setId(2);
        $new->setNameFile('new.txt');
        $new->setDate(new DateTime('2026-02-01 10:00:00'));
        $importer = $this->createStub(RedirectImporter::class);
        $importer->method('getLogsHistory')->willReturn([$old, $new]);

        $items = self::json($this->controller($importer)->history())['items'];

        self::assertSame([2, 1], array_column($items, 'id'));
        self::assertSame('new.txt', $items[0]['name']);
    }
}
