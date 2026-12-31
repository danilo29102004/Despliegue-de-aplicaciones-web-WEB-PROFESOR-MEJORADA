CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password TEXT NOT NULL,
    rol TEXT NOT NULL DEFAULT 'user'
);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    price NUMERIC NOT NULL CHECK (price >= 0),
    stock INTEGER NOT NULL CHECK (stock >= 0),
    img TEXT NOT NULL DEFAULT '',
    active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    buyer_id INTEGER NOT NULL REFERENCES users(id),
    total_price NUMERIC NOT NULL DEFAULT 0,
    date TEXT NOT NULL,
    status INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX orders_buyer ON orders (buyer_id, status);

CREATE TABLE order_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id),
    product_id INTEGER NOT NULL REFERENCES products(id),
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    price NUMERIC NOT NULL,
    UNIQUE (order_id, product_id)
);

CREATE TABLE login_attempts (
    attempt_key TEXT NOT NULL,
    attempted_at INTEGER NOT NULL
);
CREATE INDEX attempts_key ON login_attempts (attempt_key);
