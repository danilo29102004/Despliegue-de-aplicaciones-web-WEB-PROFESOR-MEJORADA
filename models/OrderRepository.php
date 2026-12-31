<?php

class OrderRepository
{
    private const SELECT = 'SELECT o.*, u.username FROM orders o INNER JOIN users u ON u.id = o.buyer_id ';

    /** @return Order[] */
    public static function getAllOrders(): array
    {
        return self::build(DB::run(self::SELECT . 'WHERE o.status <> 0 ORDER BY o.id DESC LIMIT 200')->fetchAll());
    }

    /** @return Order[] */
    public static function getOrdersByUserId(int $userId): array
    {
        return self::build(DB::run(self::SELECT . 'WHERE o.buyer_id = ? AND o.status <> 0 ORDER BY o.id DESC', [$userId])->fetchAll());
    }

    public static function getOrderForUser(int $orderId, int $userId): ?Order
    {
        return self::build(DB::run(self::SELECT . 'WHERE o.id = ? AND o.buyer_id = ? AND o.status <> 0', [$orderId, $userId])->fetchAll())[0] ?? null;
    }

    /** Mirar el carrito no crea nada; el carrito se crea al añadir el primer producto. */
    public static function getCarritoByUserId(int $userId): ?Order
    {
        return self::build(DB::run(self::SELECT . 'WHERE o.buyer_id = ? AND o.status = 0 ORDER BY o.id LIMIT 1', [$userId])->fetchAll(), true)[0] ?? null;
    }

    /**
     * Busca o crea el carrito y lo reserva hasta que acabe la transacción.
     * Dos clics a la vez del mismo usuario pasan de uno en uno.
     */
    public static function lockCart(int $userId): int
    {
        DB::run('UPDATE users SET rol = rol WHERE id = ?', [$userId]);
        $cartId = DB::run('SELECT id FROM orders WHERE buyer_id = ? AND status = 0 ORDER BY id LIMIT 1', [$userId])->fetchColumn();
        if ($cartId === false) {
            DB::run('INSERT INTO orders (buyer_id, total_price, date, status) VALUES (?, 0, ?, 0)', [$userId, date('Y-m-d H:i:s')]);
            $cartId = DB::connect()->lastInsertId();
        }

        return (int) $cartId;
    }

    /**
     * Convierte el carrito en pedido: descuenta existencias y guarda el precio de cada línea.
     * $seenTotalCents es el total que el cliente tenía delante: si ha cambiado, no se cobra otro sin avisar.
     */
    public static function checkout(int $userId, int $seenTotalCents): int
    {
        return DB::transaction(function () use ($userId, $seenTotalCents): int {
            $cartId = self::lockCart($userId);
            // Siempre en el mismo orden de producto, para que dos compras a la vez no se bloqueen entre sí.
            $lines = DB::run('SELECT id, product_id, quantity FROM order_lines WHERE order_id = ? ORDER BY product_id', [$cartId])->fetchAll();
            if ($lines === []) {
                throw new DomainException('Tu carrito está vacío.');
            }

            foreach ($lines as $line) {
                // La propia consulta comprueba que quedan unidades: nunca se vende la misma dos veces.
                $sold = DB::run(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND active = 1 AND stock >= ?',
                    [$line['quantity'], $line['product_id'], $line['quantity']]
                )->rowCount();
                if ($sold !== 1) {
                    throw new DomainException('Una de las láminas ya no tiene unidades suficientes. Revisa tu carrito.');
                }
                DB::run('UPDATE order_lines SET price = (SELECT price FROM products WHERE id = ?) WHERE id = ?', [$line['product_id'], $line['id']]);
            }

            $total = DB::run('SELECT SUM(quantity * price) FROM order_lines WHERE order_id = ?', [$cartId])->fetchColumn();
            $totalCents = (int) round((float) $total * 100);
            if ($totalCents !== $seenTotalCents) {
                throw new DomainException('El total ha cambiado desde que abriste el carrito. Revísalo antes de confirmar.');
            }
            DB::run(
                'UPDATE orders SET status = 1, total_price = ?, date = ? WHERE id = ?',
                [ProductRepository::decimal($totalCents), date('Y-m-d H:i:s'), $cartId]
            );

            return $cartId;
        });
    }

    /** Anula un pedido y devuelve sus unidades a la venta. Con $userId, solo si el pedido es suyo. */
    public static function cancelOrder(int $orderId, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($orderId, $userId): bool {
            $sql = 'UPDATE orders SET status = 2 WHERE id = ? AND status = 1';
            $params = [$orderId];
            if ($userId !== null) {
                $sql .= ' AND buyer_id = ?';
                $params[] = $userId;
            }
            if (DB::run($sql, $params)->rowCount() !== 1) {
                return false;
            }
            $lines = DB::run('SELECT product_id, quantity FROM order_lines WHERE order_id = ? ORDER BY product_id', [$orderId])->fetchAll();
            foreach ($lines as $line) {
                DB::run('UPDATE products SET stock = stock + ? WHERE id = ?', [$line['quantity'], $line['product_id']]);
            }

            return true;
        });
    }

    /** @return Order[] */
    private static function build(array $rows, bool $isCart = false): array
    {
        $lines = OrderLineRepository::getOrderLinesByOrderIds(array_column($rows, 'id'), $isCart);

        return array_map(fn (array $row) => new Order(
            (int) $row['id'],
            $row['username'],
            (int) round((float) $row['total_price'] * 100),
            $row['date'],
            (int) $row['status'],
            $lines[(int) $row['id']] ?? []
        ), $rows);
    }
}
