<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Json;

use App\Domain\Parser\InvoiceExtensionStrategyInterface;
use App\Domain\Parser\InvoiceParserInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class JsonInvoiceParserStrategy implements InvoiceExtensionStrategyInterface
{
    /** @var array<string, InvoiceParserInterface> */
    private array $parsers;

    public function __construct(
        #[AutowireIterator('app.json_invoice_parser', defaultIndexMethod: 'getClientId')]
        iterable $parsers,
    ) {
        $this->parsers = iterator_to_array($parsers);
    }

    public static function getExtension(): string
    {
        return 'json';
    }

    public function findParserForClient(string $clientId): ?InvoiceParserInterface
    {
        return $this->parsers[$clientId] ?? null;
    }
}
