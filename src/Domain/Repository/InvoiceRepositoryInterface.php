<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Invoice;
use DateTimeImmutable;

interface InvoiceRepositoryInterface
{
    public function findByNameAndDate(string $name, DateTimeImmutable $date): ?Invoice;
    public function create(Invoice $invoice): void;
    public function update(Invoice $invoice): void;
    public function flush(): void;
}
