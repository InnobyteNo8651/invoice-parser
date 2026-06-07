<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Invoice;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class InvoiceTest extends TestCase
{
    public function testConstructorAndGetters(): void
    {
        $date = new DateTimeImmutable('2025-02-03');
        $invoice = new Invoice('John Doe', 100.50, 'EUR', $date);

        self::assertSame('John Doe', $invoice->getName());
        self::assertSame(100.50, $invoice->getAmount());
        self::assertSame('EUR', $invoice->getCurrency());
        self::assertSame($date, $invoice->getDate());
    }

    public function testUpdateAmountAndCurrencyDoesNotChangeName(): void
    {
        $invoice = new Invoice('John Doe', 100.50, 'EUR', new DateTimeImmutable('2025-02-03'));

        $invoice->updateAmountAndCurrency(200.00, 'USD');

        self::assertSame(200.00, $invoice->getAmount());
        self::assertSame('USD', $invoice->getCurrency());
        self::assertSame('John Doe', $invoice->getName());
    }

    public function testUpdateAmountAndCurrencyDoesNotChangeDate(): void
    {
        $date = new DateTimeImmutable('2025-02-03');
        $invoice = new Invoice('John Doe', 100.50, 'EUR', $date);

        $invoice->updateAmountAndCurrency(200.00, 'USD');

        self::assertSame($date, $invoice->getDate());
    }
}
