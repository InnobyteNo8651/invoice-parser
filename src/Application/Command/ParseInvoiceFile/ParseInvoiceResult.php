<?php

declare(strict_types=1);

namespace App\Application\Command\ParseInvoiceFile;

final class ParseInvoiceResult
{
    private int $inserted = 0;
    private int $updated = 0;
    private int $skipped = 0;

    /** @var array<int, array{line: int, field: string, message: string, critical: bool}> */
    private array $errors = [];

    public function incrementInserted(): void
    {
        $this->inserted++;
    }

    public function incrementUpdated(): void
    {
        $this->updated++;
    }

    public function addError(int $line, string $field, string $message, bool $critical = false): void
    {
        $this->errors[] = ['line' => $line, 'field' => $field, 'message' => $message, 'critical' => $critical];
    }

    public function incrementSkipped(): void
    {
        $this->skipped++;
    }

    public function merge(self $other): void
    {
        $this->inserted += $other->getInserted();
        $this->updated += $other->getUpdated();
        $this->skipped += $other->getSkipped();
        $this->errors = array_merge($this->errors, $other->getErrors());
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function getInserted(): int
    {
        return $this->inserted;
    }

    public function getUpdated(): int
    {
        return $this->updated;
    }

    public function getSkipped(): int
    {
        return $this->skipped;
    }

    /** @return array<int, array{line: int, field: string, message: string, critical: bool}> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
