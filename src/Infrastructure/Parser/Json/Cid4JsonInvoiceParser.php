<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Json;

final class Cid4JsonInvoiceParser extends AbstractJsonInvoiceParser
{
    public static function getClientId(): string
    { 
        return 'cid_4'; 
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
