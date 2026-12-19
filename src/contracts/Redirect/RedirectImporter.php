<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSeo\Redirect;

/**
 * The import of redirections from a CSV file, and the history of the imports.
 */
interface RedirectImporter
{
    /**
     * @return array<string, mixed> the lines imported or refused, and the counters
     */
    public function importUrlRedirection(string $filePath): array;

    public function saveFileHistory(string $originalFileName, string $fileLog): void;

    /**
     * @return list<ImportLog> the imports, newest data last (what `novaseo_redirect_import_history` holds)
     */
    public function getLogsHistory(): array;

    /**
     * The report file of an import.
     *
     * @return array{name: string, content: string}|null null when the import or its file does not exist
     */
    public function downloadFile(int $logId): ?array;
}
