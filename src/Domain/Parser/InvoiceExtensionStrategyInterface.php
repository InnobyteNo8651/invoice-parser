<?php

declare(strict_types=1);

namespace App\Domain\Parser;

interface InvoiceExtensionStrategyInterface
{
    public static function getExtension(): string;

    /** Returns the parser for the given client ID, or null if not found. */
    public function findParserForClient(string $clientId): ?InvoiceParserInterface;
}
