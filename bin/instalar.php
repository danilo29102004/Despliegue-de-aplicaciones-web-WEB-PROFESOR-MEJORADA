<?php

// Crea las tablas y un catálogo de ejemplo. Uso: php bin/instalar.php
// No toca una base de datos que ya tenga la tienda instalada.

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../db.php';

try {
    $db = DB::connect();
} catch (PDOException $e) {
    exit("No puedo abrir la base de datos: {$e->getMessage()}\nSi habla de «driver», activa extension=pdo_sqlite (o pdo_mysql) en php.ini.\n");
}

try {
    $db->query('SELECT 1 FROM users');
    exit("La tienda ya estaba instalada. No he cambiado nada.\n");
} catch (PDOException) {
    // Las tablas no existen todavía: se crean ahora.
}

foreach (explode(';', file_get_contents(__DIR__ . '/../database/' . DB::driver() . '.sql')) as $sql) {
    if (trim($sql) !== '') {
        $db->exec($sql);
    }
}

$products = [
    ['Pajarita', 'Tres brazos curvos que salen de un triángulo y encajan sin dejar huecos. En verde y teja.', 24, 12, 'pajarita-marco.webp'],
    ['Hueso', 'Un cuadrado al que se le quitan dos trozos y se le pegan en los otros dos lados. En azul.', 24, 8, 'hueso-marco.webp'],
    ['Lazo de ocho', 'Estrellas de ocho puntas unidas por una cinta clara que no se corta. En verde oscuro y ocre.', 28, 3, 'lazo-de-ocho-marco.webp'],
    ['Estrella y cruz', 'Dos piezas que se turnan: la estrella de ocho puntas y la cruz que queda entre cuatro de ellas.', 24, 15, 'estrella-y-cruz-marco.webp'],
    ['Rueda de doce', 'Doce pétalos alrededor de cada claro, con estrellas de seis en los cruces. En azul, ocre y granate.', 28, 0, 'rueda-de-doce-marco.webp'],
    ['Lazo de doce', 'Estrellas de doce puntas sobre granate, con la cinta doble.', 28, 6, 'lazo-de-doce-marco.webp'],
    ['Estrella de seis', 'La trama más sencilla del grupo: estrellas de seis puntas y hexágonos. En azul noche.', 24, 10, 'estrella-de-seis-marco.webp'],
    ['Lazo en blanco', 'Solo la línea del trazado, sin color.', 22, 20, 'lazo-en-blanco-marco.webp'],
];
foreach ($products as $product) {
    $product[1] .= "\n\nLámina de 30 × 40 cm. El marco no va incluido.";
    DB::run('INSERT INTO products (name, description, price, stock, img) VALUES (?, ?, ?, ?, ?)', $product);
}

// Contraseñas nuevas en cada instalación, para que nunca haya una conocida por todos.
echo "Tienda instalada. Apunta estas dos cuentas de prueba, no se vuelven a mostrar:\n\n";
foreach (['admin' => 'admin', 'cliente' => 'user'] as $username => $rol) {
    $password = getenv('DEMO_PASSWORD') ?: bin2hex(random_bytes(5));
    DB::run('INSERT INTO users (username, password, rol) VALUES (?, ?, ?)', [$username, password_hash($password, PASSWORD_DEFAULT), $rol]);
    echo "  usuario: $username   contraseña: $password\n";
}
echo "\nPara abrirla: php -S localhost:8000 -t public\n";
