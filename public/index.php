<?php

// Única puerta de entrada. El resto del código queda fuera de la carpeta pública.

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Madrid');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    require __DIR__ . '/../views/error500.phtml';
});

header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$root = dirname(__DIR__);
require_once $root . '/db.php';
require_once $root . '/helpers/webHelper.php';
require_once $root . '/helpers/fileHelper.php';
foreach (['User', 'Product', 'Order', 'OrderLine', 'UserRepository', 'ProductRepository', 'OrderRepository', 'OrderLineRepository', 'LoginAttemptRepository'] as $class) {
    require_once $root . '/models/' . $class . '.php';
}

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true,
]);

// Toda petición que cambia algo llega por POST y con el código secreto del formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkToken();
}

require $root . '/controllers/mainController.php';
