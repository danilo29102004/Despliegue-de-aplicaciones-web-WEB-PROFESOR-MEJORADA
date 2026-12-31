<?php

class Order
{
    public const CART = 0;
    public const PLACED = 1;
    public const CANCELLED = 2;

    /** @param OrderLine[] $orderLines */
    public function __construct(
        private int $id,
        private string $buyerName,
        private int $totalCents,
        private string $date,
        private int $status,
        private array $orderLines = []
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getBuyerName(): string
    {
        return $this->buyerName;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getDate(): string
    {
        return date('d/m/Y, H:i', strtotime($this->date));
    }

    /** @return OrderLine[] */
    public function getOrderLines(): array
    {
        return $this->orderLines;
    }

    public function getTotalCents(): int
    {
        if ($this->status !== self::CART) {
            return $this->totalCents;
        }

        return array_sum(array_map(fn (OrderLine $line) => $line->getTotalCents(), $this->orderLines));
    }

    public function canBePlaced(): bool
    {
        foreach ($this->orderLines as $line) {
            if (!$line->isAvailable()) {
                return false;
            }
        }

        return $this->orderLines !== [];
    }
}
