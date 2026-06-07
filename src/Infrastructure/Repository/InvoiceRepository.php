<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\Invoice;
use App\Domain\Repository\InvoiceRepositoryInterface;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class InvoiceRepository extends ServiceEntityRepository implements InvoiceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function create(Invoice $invoice): void
    {
        $this->getEntityManager()->persist($invoice);
    }

    public function update(Invoice $invoice): void
    {
        // Entity is already tracked by Doctrine UnitOfWork.
        // Changes will be flushed on flush() call.
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    public function findByNameAndDate(string $name, DateTimeImmutable $date): ?Invoice
    {
        return $this->findOneBy(['name' => $name, 'date' => $date]);
    }
}
