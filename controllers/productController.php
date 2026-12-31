<?php

/** Revisa el formulario de producto. Devuelve los datos limpios y los errores por campo. */
function readProductForm(): array
{
    $values = ['name' => postText('name'), 'description' => postText('description'), 'price' => postText('price'), 'stock' => postText('stock')];
    $errors = [];

    if ($values['name'] === '' || strlen($values['name']) > 150) {
        $errors['name'] = 'Pon un nombre de hasta 150 caracteres.';
    }
    if ($values['description'] === '' || strlen($values['description']) > 2000) {
        $errors['description'] = 'Pon una descripción de hasta 2.000 caracteres.';
    }
    // Se admite 24, 24,50 y 24.50
    $priceCents = 0;
    if (preg_match('/^(\d{1,5})(?:[.,](\d{1,2}))?$/', $values['price'], $m)) {
        $priceCents = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }
    if ($priceCents <= 0) {
        $errors['price'] = 'Pon un precio mayor que cero, por ejemplo 24,50.';
    }
    $stock = postInt('stock', 0, 100000);
    if ($stock === null) {
        $errors['stock'] = 'Pon un número entero, cero o más.';
    }

    return [$values, $priceCents, $stock ?? 0, $errors];
}

function hasUpload(): bool
{
    return is_array($_FILES['image'] ?? null) && !is_array($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;
}

if (isset($_GET['show'])) {
    $product = ProductRepository::getProductById(getId('show')) ?? notFound();
    $others = array_filter(ProductRepository::getProducts(), fn (Product $other) => $other->getId() !== $product->getId());
    // Las que siguen en el catálogo; al llegar al final, se vuelve al principio.
    usort($others, fn (Product $a, Product $b) => [$a->getId() < $product->getId(), $a->getId()] <=> [$b->getId() < $product->getId(), $b->getId()]);
    view('productView', ['product' => $product, 'others' => array_slice($others, 0, 4)], $product->getName());
}

if (isset($_GET['list'])) {
    redirect();
}

// De aquí para abajo, todo es de administración.
if (array_intersect(['new', 'add', 'panelAdmin', 'delete', 'productsAdmin', 'update', 'edit'], array_keys($_GET)) === []) {
    notFound();
}
requireAdmin();

if (isset($_GET['panelAdmin'])) {
    view('panelAdmin', ['orders' => OrderRepository::getAllOrders()], 'Pedidos');
}

if (isset($_GET['productsAdmin'])) {
    view('productsAdmin', ['products' => ProductRepository::getProducts()], 'Productos');
}

if (isset($_GET['new'])) {
    view('productForm', ['product' => null, 'values' => ['name' => '', 'description' => '', 'price' => '', 'stock' => ''], 'errors' => []], 'Nuevo producto');
}

if (isset($_GET['edit'])) {
    $product = ProductRepository::getProductById(getId('edit')) ?? notFound();
    $values = [
        'name' => $product->getName(),
        'description' => $product->getDescription(),
        'price' => number_format($product->getPriceCents() / 100, 2, ',', ''),
        'stock' => (string) $product->getStock(),
    ];
    view('productForm', ['product' => $product, 'values' => $values, 'errors' => []], 'Editar producto');
}

if (isset($_GET['add']) || isset($_GET['update'])) {
    requirePost();
    $isNew = isset($_GET['add']);
    $product = $isNew ? null : (ProductRepository::getProductById(postInt('id', 1, PHP_INT_MAX) ?? 0) ?? notFound());
    [$values, $priceCents, $stock, $errors] = readProductForm();

    if ($isNew && !hasUpload()) {
        $errors['image'] = 'Elige una imagen para el producto.';
    }
    $image = $product?->getImage() ?? '';
    if ($errors === [] && hasUpload()) {
        try {
            $image = fileHelper::uploadImage($_FILES['image']);
        } catch (InvalidArgumentException $e) {
            $errors['image'] = $e->getMessage();
        }
    }
    if ($errors !== []) {
        view('productForm', ['product' => $product, 'values' => $values, 'errors' => $errors], $isNew ? 'Nuevo producto' : 'Editar producto', 422);
    }

    if ($isNew) {
        ProductRepository::addProduct($values['name'], $values['description'], $priceCents, $stock, $image);
        flash('Producto creado.');
    } else {
        ProductRepository::updateProduct($product->getId(), $values['name'], $values['description'], $priceCents, $stock, $image);
        if ($image !== $product->getImage()) {
            fileHelper::deleteImage($product->getImage());
        }
        flash('Cambios guardados.');
    }
    redirect('c=product&productsAdmin');
}

if (isset($_GET['delete'])) {
    requirePost();
    $done = ProductRepository::retireProduct(postInt('id', 1, PHP_INT_MAX) ?? 0);
    flash($done ? 'Producto retirado de la venta.' : 'Ese producto ya no estaba a la venta.', $done ? 'ok' : 'error');
    redirect('c=product&productsAdmin');
}
