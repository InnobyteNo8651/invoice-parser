<?php

declare(strict_types=1);

namespace App\Domain\Parser;

use App\Domain\Entity\Invoice;
use Throwable;

interface InvoiceParserInterface
{
    public static function getClientId(): string;

    /** @return array<int, Invoice|Throwable> */
    public function parse(string $filePath): array;
}
