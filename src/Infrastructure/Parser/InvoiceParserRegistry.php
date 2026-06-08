<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser;

use App\Domain\Parser\InvoiceParserInterface;
use App\Domain\Parser\InvoiceParserRegistryInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class InvoiceParserRegistry implements InvoiceParserRegistryInterface
{
    /** @var iterable<InvoiceParserInterface> */
    private iterable $parsers;

    public function __construct(
        #[AutowireIterator('app.invoice_parser')]
        iterable $parsers,
    ) {
        $this->parsers = $parsers;
    }

    public function getParser(string $filePath): ?InvoiceParserInterface
    {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($filePath)) {
                return $parser;
            }
        }

        return null;
    }
}
