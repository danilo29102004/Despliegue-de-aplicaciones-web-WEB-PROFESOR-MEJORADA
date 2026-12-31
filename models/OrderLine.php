<?php

class OrderLine
{
    public function __construct(
        private int $id,
        private Product $product,
        private int $quantity,
        private int $priceCents
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getTotalCents(): int
    {
        return $this->priceCents * $this->quantity;
    }

    /** En el carrito: si se puede comprar tal y como está ahora mismo. */
    public function isAvailable(): bool
    {
        return $this->product->isActive() && $this->product->getStock() >= $this->quantity;
    }
}
