<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Csv;

final class Cid2CsvInvoiceParser extends AbstractCsvInvoiceParser
{
    public static function getClientId(): string
    {
        return 'cid_2';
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
