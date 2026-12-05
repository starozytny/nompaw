<?php

namespace App\Entity\Invest;

use App\Repository\Invest\InTransactionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A buy or sell of a line. Feeds average-cost, realized gains and dividend amounts only: the
 * valuation history stays in InSnapshot. Price and fees are stored in cents like the rest of the module.
 */
#[ORM\Entity(repositoryClass: InTransactionRepository::class)]
#[ORM\Index(columns: ['line_id', 'date'], name: 'idx_in_transaction_line_date')]
class InTransaction
{
    public const BUY = 'BUY';
    public const SELL = 'SELL';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: InLine::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?InLine $line = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 4)]
    #[Assert\Choice(choices: [self::BUY, self::SELL])]
    private ?string $side = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 8)]
    #[Assert\Positive]
    private ?string $quantity = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $unitPrice = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $fees = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLine(): ?InLine
    {
        return $this->line;
    }

    public function setLine(?InLine $line): self
    {
        $this->line = $line;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(?\DateTimeInterface $date): self
    {
        $this->date = $date;
        return $this;
    }

    public function getSide(): ?string
    {
        return $this->side;
    }

    public function setSide(?string $side): self
    {
        $this->side = $side;
        return $this;
    }

    public function getQuantity(): float
    {
        return (float) $this->quantity;
    }

    public function setQuantity(float $quantity): self
    {
        $this->quantity = number_format($quantity, 8, '.', '');
        return $this;
    }

    /** Euros */
    public function getUnitPrice(): float
    {
        return $this->unitPrice / 100;
    }

    public function setUnitPrice(float $euros): self
    {
        $this->unitPrice = (int) round($euros * 100);
        return $this;
    }

    /** Euros */
    public function getFees(): float
    {
        return $this->fees / 100;
    }

    public function setFees(float $euros): self
    {
        $this->fees = (int) round($euros * 100);
        return $this;
    }
}
