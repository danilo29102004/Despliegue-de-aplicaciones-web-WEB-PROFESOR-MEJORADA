<?php

class OrderLineRepository
{
    public const MAX_UNITS = 20;

    /**
     * Las líneas de varios pedidos con sus productos, en una sola consulta.
     * En el carrito cuenta el precio actual; en un pedido hecho, el que se pagó.
     *
     * @return array<int, OrderLine[]> líneas agrupadas por número de pedido
     */
    public static function getOrderLinesByOrderIds(array $orderIds, bool $isCart = false): array
    {
        if ($orderIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($orderIds), '?'));
        $rows = DB::run(
            "SELECT p.*, l.id AS line_id, l.order_id, l.quantity, l.price AS line_price
             FROM order_lines l INNER JOIN products p ON p.id = l.product_id
             WHERE l.order_id IN ($marks) ORDER BY l.id",
            $orderIds
        );

        $lines = [];
        foreach ($rows as $row) {
            $product = Product::fromRow($row);
            $price = $isCart ? $product->getPriceCents() : (int) round((float) $row['line_price'] * 100);
            $lines[(int) $row['order_id']][] = new OrderLine((int) $row['line_id'], $product, (int) $row['quantity'], $price);
        }

        return $lines;
    }

    public static function countCartUnits(int $userId): int
    {
        return (int) DB::run(
            'SELECT COALESCE(SUM(l.quantity), 0) FROM order_lines l
             INNER JOIN orders o ON o.id = l.order_id WHERE o.buyer_id = ? AND o.status = 0',
            [$userId]
        )->fetchColumn();
    }

    /** Añade unidades; si el producto ya estaba en el carrito, suma en la misma línea. */
    public static function addProductToCart(int $userId, int $productId, int $quantity): void
    {
        DB::transaction(function () use ($userId, $productId, $quantity): void {
            $cartId = OrderRepository::lockCart($userId);
            $product = ProductRepository::getProductById($productId);
            if ($product === null) {
                throw new DomainException('Esa lámina ya no está a la venta.');
            }

            $line = DB::run('SELECT id, quantity FROM order_lines WHERE order_id = ? AND product_id = ?', [$cartId, $productId])->fetch();
            $total = $quantity + (int) ($line['quantity'] ?? 0);
            self::checkQuantity($product, $total);

            $price = ProductRepository::decimal($product->getPriceCents());
            if ($line) {
                DB::run('UPDATE order_lines SET quantity = ?, price = ? WHERE id = ?', [$total, $price, $line['id']]);
            } else {
                DB::run('INSERT INTO order_lines (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)', [$cartId, $productId, $total, $price]);
            }
        });
    }

    public static function updateCartLine(int $userId, int $lineId, int $quantity): void
    {
        DB::transaction(function () use ($userId, $lineId, $quantity): void {
            $cartId = OrderRepository::lockCart($userId);
            $productId = DB::run('SELECT product_id FROM order_lines WHERE id = ? AND order_id = ?', [$lineId, $cartId])->fetchColumn();
            $product = $productId ? ProductRepository::getProductById((int) $productId) : null;
            if ($product === null) {
                throw new DomainException('Esa lámina ya no está en tu carrito.');
            }
            self::checkQuantity($product, $quantity);
            DB::run('UPDATE order_lines SET quantity = ? WHERE id = ?', [$quantity, $lineId]);
        });
    }

    public static function deleteCartLine(int $userId, int $lineId): void
    {
        DB::transaction(function () use ($userId, $lineId): void {
            $cartId = OrderRepository::lockCart($userId);
            DB::run('DELETE FROM order_lines WHERE id = ? AND order_id = ?', [$lineId, $cartId]);
        });
    }

    private static function checkQuantity(Product $product, int $quantity): void
    {
        if ($product->getStock() === 0) {
            throw new DomainException($product->getName() . ' está agotada.');
        }
        if ($quantity > $product->getStock()) {
            throw new DomainException('Solo quedan ' . $product->getStock() . ' unidades de ' . $product->getName() . '.');
        }
        if ($quantity > self::MAX_UNITS) {
            throw new DomainException('El máximo son ' . self::MAX_UNITS . ' unidades de cada lámina por pedido.');
        }
    }
}
