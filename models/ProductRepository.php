<?php

class ProductRepository
{
    /** @return Product[] */
    public static function getProducts(): array
    {
        return array_map([Product::class, 'fromRow'], DB::run('SELECT * FROM products WHERE active = 1 ORDER BY id')->fetchAll());
    }

    public static function getProductById(int $id): ?Product
    {
        $row = DB::run('SELECT * FROM products WHERE id = ? AND active = 1', [$id])->fetch();

        return $row ? Product::fromRow($row) : null;
    }

    public static function addProduct(string $name, string $description, int $priceCents, int $stock, string $image): int
    {
        DB::run(
            'INSERT INTO products (name, description, price, stock, img, active) VALUES (?, ?, ?, ?, ?, 1)',
            [$name, $description, self::decimal($priceCents), $stock, $image]
        );

        return (int) DB::connect()->lastInsertId();
    }

    public static function updateProduct(int $id, string $name, string $description, int $priceCents, int $stock, string $image): void
    {
        DB::run(
            'UPDATE products SET name = ?, description = ?, price = ?, stock = ?, img = ? WHERE id = ?',
            [$name, $description, self::decimal($priceCents), $stock, $image, $id]
        );
    }

    /** Se retira de la venta sin borrarlo, para que los pedidos antiguos sigan completos. */
    public static function retireProduct(int $id): bool
    {
        return DB::run('UPDATE products SET active = 0 WHERE id = ? AND active = 1', [$id])->rowCount() === 1;
    }

    public static function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
