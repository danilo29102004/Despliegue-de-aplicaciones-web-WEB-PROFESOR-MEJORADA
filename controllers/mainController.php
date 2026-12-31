<?php

// Lista cerrada: el nombre que llega en la dirección nunca se usa como ruta de archivo.
$controllers = ['product' => 'productController', 'order' => 'orderController', 'user' => 'userController'];

if (isset($_GET['c'])) {
    $name = is_string($_GET['c']) ? $_GET['c'] : '';
    if (!isset($controllers[$name])) {
        notFound();
    }
    require __DIR__ . '/' . $controllers[$name] . '.php';
    notFound(); // El controlador no reconoció la acción.
}

if (isset($_GET['login'])) {
    currentUser() ? redirect() : view('login', ['username' => '', 'error' => null], 'Entrar');
}

if (isset($_GET['register'])) {
    currentUser() ? redirect() : view('register', ['username' => '', 'errors' => []], 'Crear cuenta');
}

view('mainView', ['products' => ProductRepository::getProducts()], 'Láminas de geometría nazarí');
