<?php

$user = requireUser();

if (isset($_GET['add'])) {
    requirePost();
    $productId = postInt('id', 1, PHP_INT_MAX);
    $quantity = postInt('quantity', 1, OrderLineRepository::MAX_UNITS);
    if ($productId === null || $quantity === null) {
        flash('Elige una cantidad entre 1 y ' . OrderLineRepository::MAX_UNITS . '.', 'error');
        redirect($productId === null ? '' : 'c=product&show=' . $productId);
    }
    try {
        OrderLineRepository::addProductToCart($user->getId(), $productId, $quantity);
        flash('Añadido al carrito.');
        redirect('c=order&show');
    } catch (DomainException $e) {
        flash($e->getMessage(), 'error');
        redirect('c=product&show=' . $productId);
    }
}

if (isset($_GET['updateLine'])) {
    requirePost();
    $lineId = postInt('id', 1, PHP_INT_MAX);
    $quantity = postInt('quantity', 1, OrderLineRepository::MAX_UNITS);
    if ($lineId === null || $quantity === null) {
        flash('Elige una cantidad entre 1 y ' . OrderLineRepository::MAX_UNITS . '.', 'error');
    } else {
        try {
            OrderLineRepository::updateCartLine($user->getId(), $lineId, $quantity);
            flash('Cantidad actualizada.');
        } catch (DomainException $e) {
            flash($e->getMessage(), 'error');
        }
    }
    redirect('c=order&show');
}

if (isset($_GET['deleteLine'])) {
    requirePost();
    OrderLineRepository::deleteCartLine($user->getId(), postInt('id', 1, PHP_INT_MAX) ?? 0);
    flash('Lámina quitada del carrito.');
    redirect('c=order&show');
}

if (isset($_GET['checkout'])) {
    requirePost();
    try {
        $orderId = OrderRepository::checkout($user->getId(), postInt('total', 0, PHP_INT_MAX) ?? -1);
        redirect('c=order&done=' . $orderId);
    } catch (DomainException $e) {
        flash($e->getMessage(), 'error');
        redirect('c=order&show');
    }
}

if (isset($_GET['done'])) {
    $order = OrderRepository::getOrderForUser(getId('done'), $user->getId()) ?? notFound();
    view('pedidoFinalizado', ['order' => $order], 'Pedido confirmado');
}

if (isset($_GET['historis'])) {
    view('historialPedidos', ['orders' => OrderRepository::getOrdersByUserId($user->getId())], 'Mis pedidos');
}

if (isset($_GET['show'])) {
    view('showOrderView', ['order' => OrderRepository::getCarritoByUserId($user->getId())], 'Carrito');
}

// Anular un pedido desde el panel de administración.
if (isset($_GET['deleteAdmin'])) {
    requireAdmin();
    requirePost();
    $done = OrderRepository::cancelOrder(postInt('id', 1, PHP_INT_MAX) ?? 0);
    flash($done ? 'Pedido anulado. Sus unidades vuelven a estar a la venta.' : 'Ese pedido no existe o ya estaba anulado.', $done ? 'ok' : 'error');
    redirect('c=product&panelAdmin');
}

// Anular un pedido propio desde el historial.
if (isset($_GET['delete'])) {
    requirePost();
    $done = OrderRepository::cancelOrder(postInt('id', 1, PHP_INT_MAX) ?? 0, $user->getId());
    flash($done ? 'Pedido anulado.' : 'Ese pedido no existe o ya estaba anulado.', $done ? 'ok' : 'error');
    redirect('c=order&historis');
}
