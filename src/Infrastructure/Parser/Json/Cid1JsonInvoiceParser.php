<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Json;

final class Cid1JsonInvoiceParser extends AbstractJsonInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_1');
    }

    public function getFieldMap(): array
    {
        return [
            'name' => 'nom',
            'amount' => 'montant',
            'currency' => 'devise',
            'date' => 'date',
        ];
    }
}
