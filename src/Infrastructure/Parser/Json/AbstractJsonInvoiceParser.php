<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Json;

use App\Domain\Entity\Invoice;
use App\Domain\Parser\InvoiceParserInterface;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

abstract class AbstractJsonInvoiceParser implements InvoiceParserInterface
{
    protected const EXTENSION = 'json';

    abstract protected function supportsClient(string $filePath): bool;

    /**
     * Maps logical field names to JSON keys.
     * e.g. ['name' => 'nom', 'amount' => 'montant', 'currency' => 'devise', 'date' => 'date']
     *
     * @return array<string, string>
     */
    abstract public function getFieldMap(): array;

    public function supports(string $filePath): bool
    {
        return pathinfo($filePath, PATHINFO_EXTENSION) === self::EXTENSION
            && $this->supportsClient($filePath);
    }

    public function parse(string $filePath): array
    {
        $contents = @file_get_contents($filePath);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Cannot read file "%s".', $filePath));
        }

        $data = json_decode(
            $contents,
            associative: true,
            depth: 512,
            flags: JSON_THROW_ON_ERROR,
        );

        $map = $this->getFieldMap();
        $result = [];

        foreach ($data as $row) {
            try {
                $result[] = new Invoice(
                    name: $row[$map['name']],
                    amount: (float) $row[$map['amount']],
                    currency: $row[$map['currency']],
                    date: new DateTimeImmutable($row[$map['date']]),
                );
            } catch (Throwable $e) {
                $result[] = $e;
            }
        }

        return $result;
    }
}
