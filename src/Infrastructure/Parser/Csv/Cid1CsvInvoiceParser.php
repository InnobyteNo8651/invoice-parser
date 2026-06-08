<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Csv;

final class Cid1CsvInvoiceParser extends AbstractCsvInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_1');
    }

    public function getSeparator(): string
    {
        return "\t";
    }

    public function getColumns(): array
    {
        return ['name', 'amount', 'currency', 'date'];
    }

    public function getPositions(): array
    {
        return [2, 0, 1, 3];
    }

    public function hasHeader(): bool
    {
        return false;
    }
}
