-- Pasa a la versión nueva una base de datos MySQL creada con la tienda original.
-- Haz antes una copia de seguridad. Las contraseñas antiguas siguen valiendo y se
-- actualizan solas la primera vez que entra cada persona.
-- El repositorio original no incluía las tablas: estos cambios se basan en las columnas que usa su código.
-- Si hay dos usuarios con el mismo nombre, el primer cambio falla a propósito: decide antes cuál se queda.

ALTER TABLE users MODIFY username VARCHAR(100) NOT NULL, MODIFY password VARCHAR(255) NOT NULL, ADD UNIQUE KEY username (username);
ALTER TABLE products ADD COLUMN active TINYINT NOT NULL DEFAULT 1;
UPDATE products SET stock = 0 WHERE stock < 0;
UPDATE products SET img = '' WHERE img IS NULL;
ALTER TABLE products MODIFY stock INT UNSIGNED NOT NULL;

-- Vacía los carritos sin confirmar: la versión antigua permitía cantidades negativas y líneas repetidas.
DELETE l FROM order_lines l INNER JOIN orders o ON o.id = l.order_id WHERE o.status = 0;
DELETE FROM orders WHERE status = 0;

-- Los pedidos ya hechos no se tocan. Un producto borrado en la versión antigua se repone como retirado.
INSERT INTO products (id, name, description, price, stock, img, active)
SELECT DISTINCT l.product_id, CONCAT('Producto ', l.product_id, ' (borrado)'), '', 0, 0, '', 0
FROM order_lines l LEFT JOIN products p ON p.id = l.product_id WHERE p.id IS NULL;

CREATE TABLE login_attempts (
    attempt_key CHAR(64) NOT NULL,
    attempted_at INT NOT NULL,
    INDEX attempts_key (attempt_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
