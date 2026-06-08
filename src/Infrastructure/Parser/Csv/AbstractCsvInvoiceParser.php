<?php

declare(strict_types=1);

namespace App\Infrastructure\Parser\Csv;

use App\Domain\Entity\Invoice;
use App\Domain\Parser\InvoiceParserInterface;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

abstract class AbstractCsvInvoiceParser implements InvoiceParserInterface
{
    protected const EXTENSION = 'csv';

    abstract protected function supportsClient(string $filePath): bool;

    abstract public function getSeparator(): string;

    /** @return string[] logical field names: ['name', 'amount', 'currency', 'date'] */
    abstract public function getColumns(): array;

    /** @return int[] 0-based CSV column index for each field in getColumns() */
    abstract public function getPositions(): array;

    abstract public function hasHeader(): bool;

    public function supports(string $filePath): bool
    {
        return pathinfo($filePath, PATHINFO_EXTENSION) === self::EXTENSION
            && $this->supportsClient($filePath);
    }

    public function parse(string $filePath): array
    {
        $lines = @file($filePath, FILE_SKIP_EMPTY_LINES | FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            throw new RuntimeException(sprintf('Cannot read file "%s".', $filePath));
        }

        if ($this->hasHeader()) {
            array_shift($lines);
        }

        $map = array_combine($this->getColumns(), $this->getPositions());
        $result = [];

        foreach ($lines as $line) {
            try {
                $row = str_getcsv($line, $this->getSeparator());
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
