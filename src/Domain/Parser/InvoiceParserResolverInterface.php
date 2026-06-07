<?php

declare(strict_types=1);

namespace App\Domain\Parser;

interface InvoiceParserResolverInterface
{
    public const FILENAME_CLIENT_ID_PATTERN = '/(cid_\d+)[_.]/';

    public function getParser(string $filePath): ?InvoiceParserInterface;
}
