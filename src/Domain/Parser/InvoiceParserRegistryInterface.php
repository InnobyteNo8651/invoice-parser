<?php

declare(strict_types=1);

namespace App\Domain\Parser;

interface InvoiceParserRegistryInterface
{
    public function getParser(string $filePath): ?InvoiceParserInterface;
}
