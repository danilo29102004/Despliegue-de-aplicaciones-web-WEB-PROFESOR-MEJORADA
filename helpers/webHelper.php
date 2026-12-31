<?php

/** Escapa un texto para imprimirlo en HTML. */
function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 2450 -> 24,50 € */
function euros(int $cents): string
{
    return number_format($cents / 100, 2, ',', '.') . "\u{00A0}€";
}

/**
 * Imagen de un producto. Las del catálogo («-marco.webp») son láminas enmarcadas con fondo transparente
 * y tienen una copia pequeña para el móvil; las que se suben desde el panel se enseñan tal cual.
 */
function productImage(Product $product, string $sizes, string $alt = '', bool $lazy = true): string
{
    $name = $product->getImage();
    if ($name === '') {
        return '<span class="no-image"></span>';
    }
    $framed = str_ends_with($name, '-marco.webp');
    $src = 'uploads/' . rawurlencode($name);
    $small = 'uploads/' . rawurlencode(str_replace('.webp', '-600.webp', $name));

    return '<img class="' . ($framed ? 'framed' : 'flat') . '" src="' . e($src) . '"'
        . ($framed ? ' srcset="' . e($small) . ' 600w, ' . e($src) . ' 1200w" sizes="' . e($sizes) . '"' : '')
        . ' alt="' . e($alt) . '" width="1200" height="1500"' . ($lazy ? ' loading="lazy"' : '') . '>';
}

/** Color de pared de cada producto; son ocho y se repiten. */
function wall(Product $product): string
{
    return 'wall-' . (($product->getId() - 1) % 8 + 1);
}

function view(string $name, array $data = [], string $title = 'Láminas', int $status = 200): never
{
    http_response_code($status);
    $user = currentUser();
    $cartCount = $user ? OrderLineRepository::countCartUnits($user->getId()) : 0;
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    extract($data, EXTR_SKIP);

    require __DIR__ . '/../views/layout/top.phtml';
    require __DIR__ . '/../views/' . $name . '.phtml';
    require __DIR__ . '/../views/layout/bottom.phtml';
    exit;
}

function redirect(string $query = ''): never
{
    header('Location: index.php' . ($query === '' ? '' : '?' . $query), true, 303);
    exit;
}

/** Mensaje que se enseña una sola vez en la página siguiente. */
function flash(string $text, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}

function notFound(): never
{
    view('mensaje', ['heading' => 'Esta página no existe', 'message' => 'Puede que el enlace sea antiguo o que la lámina ya no esté a la venta.'], 'No encontrada', 404);
}

/* ---------- Usuario y permisos ---------- */

/** Se lee de la base de datos en cada petición: si alguien deja de ser admin, lo nota al momento. */
function currentUser(): ?User
{
    static $loaded = false, $user = null;
    if (!$loaded) {
        $loaded = true;
        $user = isset($_SESSION['user_id']) ? UserRepository::getUserById((int) $_SESSION['user_id']) : null;
    }

    return $user;
}

function requireUser(): User
{
    $user = currentUser();
    if ($user === null) {
        flash('Entra en tu cuenta para continuar.', 'aviso');
        redirect('login');
    }

    return $user;
}

function requireAdmin(): User
{
    $user = requireUser();
    if ($user->getRol() !== 'admin') {
        view('mensaje', ['heading' => 'No tienes permiso', 'message' => 'Esta parte es solo para la administración de la tienda.'], 'Sin permiso', 403);
    }

    return $user;
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        view('mensaje', ['heading' => 'Esa acción no se puede abrir como enlace', 'message' => 'Vuelve atrás y usa el botón de la página.'], 'Acción no válida', 405);
    }
}

/* ---------- Código secreto de los formularios (CSRF) ---------- */

function token(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(32));
}

function tokenField(): string
{
    return '<input type="hidden" name="token" value="' . e(token()) . '">';
}

function checkToken(): void
{
    $sent = $_POST['token'] ?? '';
    if (!is_string($sent) || !hash_equals(token(), $sent)) {
        view('mensaje', ['heading' => 'El formulario ha caducado', 'message' => 'No se ha cambiado nada. Vuelve a la página anterior, recárgala e inténtalo otra vez. Si estabas subiendo una imagen, comprueba que no sea demasiado grande.'], 'Formulario caducado', 403);
    }
}

/* ---------- Lectura de formularios ---------- */

function postText(string $name): string
{
    $value = $_POST[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

function postInt(string $name, int $min, int $max): ?int
{
    $value = filter_var(postText($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);

    return $value === false ? null : $value;
}

function getId(string $name = 'id'): int
{
    return (int) filter_var($_GET[$name] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);
}
