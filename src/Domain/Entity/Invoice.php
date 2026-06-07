<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Invoice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $name;

    #[ORM\Column]
    #[Assert\Positive]
    private float $amount;

    #[ORM\Column(length: 3)]
    #[Assert\NotBlank]
    #[Assert\Length(exactly: 3)]
    private string $currency;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $date;

    public function __construct(
        string $name,
        float $amount,
        string $currency,
        DateTimeImmutable $date,
    ) {
        $this->name = $name;
        $this->amount = $amount;
        $this->currency = $currency;
        $this->date = $date;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getDate(): DateTimeImmutable
    {
        return $this->date;
    }

    public function updateAmountAndCurrency(float $amount, string $currency): void
    {
        $this->amount = $amount;
        $this->currency = $currency;
    }
}
