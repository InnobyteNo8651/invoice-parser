<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Json;

final class Cid1JsonInvoiceParser extends AbstractJsonInvoiceParser
{
    public static function getClientId(): string 
    {
        return 'cid_1';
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
