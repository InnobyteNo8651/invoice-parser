<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Json;

final class Cid4JsonInvoiceParser extends AbstractJsonInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_4');
    }

    public function getFieldMap(): array
    {
        return [
            'name' => 'nom_prenom',
            'amount' => 'price',
            'currency' => 'devise',
            'date' => 'date',
        ];
    }
}
