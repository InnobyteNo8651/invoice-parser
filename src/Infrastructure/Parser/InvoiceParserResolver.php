<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser;

use App\Domain\Parser\InvoiceExtensionStrategyInterface;
use App\Domain\Parser\InvoiceParserInterface;
use App\Domain\Parser\InvoiceParserResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class InvoiceParserResolver implements InvoiceParserResolverInterface
{
    /** @var array<string, InvoiceExtensionStrategyInterface> */
    private array $extensionStrategies;

    public function __construct(
        #[AutowireIterator('app.extension_registry', defaultIndexMethod: 'getExtension')]
        iterable $extensionStrategies,
    ) {
        $this->extensionStrategies = iterator_to_array($extensionStrategies);
    }

    public function getParser(string $filePath): ?InvoiceParserInterface
    {
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $clientId  = $this->extractClientId($filePath);

        if ($clientId === null) {
            return null;
        }

        return ($this->extensionStrategies[$extension] ?? null)?->findParserForClient($clientId);
    }

    private function extractClientId(string $filePath): ?string
    {
        if (preg_match(InvoiceParserResolverInterface::FILENAME_CLIENT_ID_PATTERN, basename($filePath), $matches)) {
            return $matches[1];
        }
        return null;
    }
}
