<?php

class Product
{
    public function __construct(
        private int $id,
        private string $name,
        private string $description,
        private int $priceCents,
        private int $stock,
        private string $img,
        private bool $active = true
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            $row['name'],
            (string) $row['description'],
            (int) round((float) $row['price'] * 100),
            (int) $row['stock'],
            (string) $row['img'],
            (bool) $row['active']
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /** El dinero se calcula en céntimos para no arrastrar errores de decimales. */
    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function getImage(): string
    {
        return $this->img;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
