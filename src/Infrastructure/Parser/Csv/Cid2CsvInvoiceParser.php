<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Csv;

final class Cid2CsvInvoiceParser extends AbstractCsvInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_2');
    }

    public function getSeparator(): string
    {
        return ',';
    }

    public function getColumns(): array
    {
        return ['name', 'amount', 'currency', 'date'];
    }

    public function getPositions(): array
    {
        return [0, 1, 2, 4];
    }

    public function hasHeader(): bool
    {
        return true;
    }
}
