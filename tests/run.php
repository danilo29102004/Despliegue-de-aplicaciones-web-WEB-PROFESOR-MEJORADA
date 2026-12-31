<?php

// Pruebas de la tienda completa, por HTTP y con una base de datos vacía. Uso: php tests/run.php
// No necesita instalar nada ni toca tus datos: usa SQLite en una carpeta temporal.
// Con MySQL: TEST_DB_NAME=una_base_vacia y las variables DB_HOST, DB_USER y DB_PASS.

const PASSWORD = 'prueba-larga-1';

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tienda-' . bin2hex(random_bytes(5));
mkdir($tmp . '/uploads', 0777, true);

$env = getenv();
unset($env['DB_NAME']);
if (getenv('TEST_DB_NAME')) {
    $settings = ['DB_DRIVER' => 'mysql', 'DB_NAME' => getenv('TEST_DB_NAME')];
} else {
    $settings = ['DB_DRIVER' => 'sqlite', 'DB_PATH' => $tmp . '/prueba.sqlite'];
}
$settings += ['UPLOAD_DIR' => $tmp . '/uploads', 'DEMO_PASSWORD' => PASSWORD];
foreach ($settings as $name => $value) {
    putenv("$name=$value");
}
$env = $settings + $env;

exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/bin/instalar.php'), $output, $code);
require $root . '/db.php';
require $root . '/models/Product.php';
require $root . '/models/ProductRepository.php';
if ((int) DB::run('SELECT COUNT(*) FROM orders')->fetchColumn() !== 0) {
    exit("La base de datos de pruebas no está vacía. No sigo.\n");
}

$socket = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$log = $tmp . '/servidor.log';
$server = proc_open(
    [PHP_BINARY, '-d', 'variables_order=EGPCS', '-S', "127.0.0.1:$port", '-t', $root . '/public'],
    [1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes,
    $root,
    $env
);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}

/** Un navegador mínimo: guarda la cookie y sabe rellenar el código secreto de los formularios. */
class Browser
{
    public int $status = 0;
    public string $body = '';
    public string $location = '';
    public string $cookie = '';

    public function __construct(private string $base)
    {
    }

    public function get(string $path): self
    {
        return $this->send('GET', $path);
    }

    public function post(string $path, array $data, bool $withToken = true, ?array $file = null): self
    {
        if ($withToken) {
            $data += ['token' => $this->token()];
        }
        if ($file === null) {
            return $this->send('POST', $path, http_build_query($data), 'application/x-www-form-urlencoded');
        }
        $limit = 'x' . bin2hex(random_bytes(8));
        $body = '';
        foreach ($data as $name => $value) {
            $body .= "--$limit\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
        }
        $body .= "--$limit\r\nContent-Disposition: form-data; name=\"image\"; filename=\"{$file[0]}\"\r\nContent-Type: image/png\r\n\r\n{$file[1]}\r\n--$limit--\r\n";

        return $this->send('POST', $path, $body, "multipart/form-data; boundary=$limit");
    }

    public function token(): string
    {
        $copy = clone $this;
        $copy->get('index.php?c=order&show');
        if ($copy->location !== '') {
            $copy->get('index.php?login');
        }
        $this->cookie = $copy->cookie;
        preg_match('/name="token" value="([a-f0-9]+)"/', $copy->body, $m);

        return $m[1] ?? '';
    }

    public function login(string $user, string $password = PASSWORD): self
    {
        return $this->post('index.php?c=user', ['login' => 1, 'username' => $user, 'password' => $password]);
    }

    private function send(string $method, string $path, string $body = '', string $type = ''): self
    {
        $headers = 'Cookie: ' . $this->cookie . "\r\nConnection: close\r\n" . ($type ? "Content-Type: $type\r\n" : '');
        $context = stream_context_create(['http' => ['method' => $method, 'header' => $headers, 'content' => $body, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20]]);
        $this->body = (string) file_get_contents($this->base . $path, false, $context);
        $this->location = '';
        foreach ($http_response_header as $line) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $line, $m)) {
                $this->status = (int) $m[1];
            } elseif (stripos($line, 'Location: ') === 0) {
                $this->location = substr($line, 10);
            } elseif (stripos($line, 'Set-Cookie: ') === 0) {
                $this->cookie = strtok(substr($line, 12), ';');
            }
        }

        return $this;
    }
}

$failures = 0;
$count = 0;
function check(string $what, bool $ok): void
{
    global $failures, $count;
    $count++;
    $failures += $ok ? 0 : 1;
    echo ($ok ? '  bien   ' : '  FALLA  ') . $what . "\n";
}
function value(string $sql, array $params = []): mixed
{
    return DB::run($sql, $params)->fetchColumn();
}
function browser(): Browser
{
    global $port;

    return new Browser("http://127.0.0.1:$port/");
}

try {
    echo "\nEntrar y registrarse\n";
    $b = browser()->post('index.php?c=user', ['login' => 1, 'username' => "' UNION SELECT 1,'admin','" . md5('x') . "','admin' -- ", 'password' => 'x']);
    check('No se puede entrar metiendo SQL en el usuario', $b->status === 422 && !str_contains($b->get('index.php')->body, 'Salir'));
    $b = browser()->post('index.php?c=user', ['register' => 1, 'username' => 'lucia', 'password' => PASSWORD, 'password2' => PASSWORD]);
    check('Una persona nueva se registra y queda dentro', $b->status === 303 && str_contains($b->get('index.php')->body, 'Salir'));
    check('La contraseña no se guarda en MD5 ni a la vista', password_verify(PASSWORD, (string) value("SELECT password FROM users WHERE username = 'lucia'")));
    $b = browser()->post('index.php?c=user', ['register' => 1, 'username' => 'lucia', 'password' => PASSWORD, 'password2' => PASSWORD]);
    check('No puede haber dos usuarios con el mismo nombre', $b->status === 422 && (int) value("SELECT COUNT(*) FROM users WHERE username = 'lucia'") === 1);
    $b = browser()->post('index.php?c=user', ['register' => 1, 'username' => 'otra', 'password' => 'corta', 'password2' => 'corta', 'rol' => 'admin']);
    check('Una contraseña corta se rechaza y se explica', $b->status === 422 && str_contains($b->body, 'al menos 8'));

    DB::run("INSERT INTO users (username, password, rol) VALUES ('antigua', ?, 'user')", [md5('clave-de-antes')]);
    check('Una cuenta antigua con MD5 rechaza una contraseña mala', browser()->login('antigua', 'mala')->status === 422);
    check('La cuenta antigua puede entrar', browser()->login('antigua', 'clave-de-antes')->status === 303);
    check('Al entrar, su contraseña pasa al sistema nuevo', password_verify('clave-de-antes', (string) value("SELECT password FROM users WHERE username = 'antigua'")));

    $b = browser()->get('index.php?login');
    $before = $b->cookie;
    $b->login('cliente');
    check('La sesión cambia al entrar', $before !== '' && $b->cookie !== $before);
    for ($i = 0; $i < 5; $i++) {
        browser()->login('antigua', 'mala');
    }
    check('Tras 5 fallos hay que esperar, aunque la contraseña sea buena', browser()->login('antigua', 'clave-de-antes')->status === 429);

    echo "\nPermisos\n";
    $client = browser();
    $client->login('cliente');
    $admin = browser();
    $admin->login('admin');
    foreach (['new', 'panelAdmin', 'productsAdmin', 'edit=1'] as $page) {
        check("Sin entrar no se ve «{$page}»", browser()->get("index.php?c=product&$page")->status === 303);
        check("Un cliente no puede ver «{$page}»", $client->get("index.php?c=product&$page")->status === 403);
        check("La administración sí ve «{$page}»", $admin->get("index.php?c=product&$page")->status === 200);
    }
    $client->post('index.php?c=product&delete', ['id' => 1]);
    check('Un cliente no puede retirar productos', $client->status === 403 && (int) value('SELECT active FROM products WHERE id = 1') === 1);
    $client->post('index.php?c=product&update', ['id' => 1, 'name' => 'x', 'description' => 'x', 'price' => '1', 'stock' => 1]);
    check('Un cliente no puede cambiar precios', $client->status === 403 && (float) value('SELECT price FROM products WHERE id = 1') === 24.0);

    echo "\nFormularios y direcciones\n";
    $client->post('index.php?c=order&add', ['id' => 1, 'quantity' => 1], false);
    check('Un formulario sin su código secreto no hace nada', $client->status === 403 && (int) value('SELECT COUNT(*) FROM order_lines') === 0);
    check('Pedir o anular con un simple enlace no funciona', $client->get('index.php?c=order&checkout=1')->status === 405 && $client->get('index.php?c=order&delete=1')->status === 405);
    check('Una sección inventada da 404', browser()->get('index.php?c=../models/User')->status === 404 && browser()->get('index.php?c[]=x')->status === 404);
    check('Un producto que no existe da 404', browser()->get('index.php?c=product&show=9999')->status === 404 && browser()->get('index.php?c=product&show=abc')->status === 404);
    $private = ['.env', 'db.php', 'var/tienda.sqlite', '..%2f.env', '../db.php', 'models/User.php'];
    $leak = array_filter($private, fn ($path) => browser()->get($path)->status === 200 && !str_contains(browser()->get($path)->body, 'class="brand"'));
    check('La configuración y la base de datos no se pueden descargar', $leak === []);

    echo "\nCarrito y pedidos\n";
    foreach (['-3', '0', '21', 'abc', '1.5', ''] as $bad) {
        $client->post('index.php?c=order&add', ['id' => 1, 'quantity' => $bad]);
    }
    check('No se aceptan cantidades negativas, a cero, enormes ni letras', (int) value('SELECT COUNT(*) FROM order_lines') === 0);
    $client->post('index.php?c=order&add', ['id' => 5, 'quantity' => 1]);
    check('No se puede añadir un producto agotado', (int) value('SELECT COUNT(*) FROM order_lines') === 0);
    $client->post('index.php?c=order&add', ['id' => 3, 'quantity' => 2]);
    $client->post('index.php?c=order&add', ['id' => 3, 'quantity' => 2]);
    check('No se puede juntar más de lo que hay (quedan 3)', (int) value('SELECT SUM(quantity) FROM order_lines') === 2);
    $client->post('index.php?c=order&add', ['id' => 3, 'quantity' => 1]);
    check('Repetir un producto suma en la misma línea', (int) value('SELECT COUNT(*) FROM order_lines') === 1 && (int) value('SELECT quantity FROM order_lines') === 3);
    $client->post('index.php?c=order&add', ['id' => 1, 'quantity' => 1]);
    $client->get('index.php?c=order&show');
    check('El total es correcto (3 × 28 + 24 = 108)', str_contains($client->body, '108,00'));

    $line = (int) value('SELECT id FROM order_lines WHERE product_id = 3');
    $lucia = browser();
    $lucia->login('lucia');
    $lucia->post('index.php?c=order&deleteLine', ['id' => $line]);
    $lucia->post('index.php?c=order&updateLine', ['id' => $line, 'quantity' => 1]);
    check('Nadie puede tocar el carrito de otra persona', (int) value('SELECT quantity FROM order_lines WHERE id = ?', [$line]) === 3);

    DB::run('UPDATE products SET price = 30 WHERE id = 3');
    $client->post('index.php?c=order&checkout', ['total' => 10800]);
    check('Si cambia un precio, se avisa antes de confirmar', $client->location === 'index.php?c=order&show' && (int) value('SELECT COUNT(*) FROM orders WHERE status = 1') === 0);
    check('Y no se descuenta nada', (int) value('SELECT stock FROM products WHERE id = 3') === 3);
    $client->post('index.php?c=order&checkout', ['total' => 11400]);
    $orderId = (int) value('SELECT id FROM orders WHERE status = 1');
    check('El pedido se confirma', $client->location === "index.php?c=order&done=$orderId" && str_contains($client->get($client->location)->body, 'confirmado'));
    check('Las existencias bajan', (int) value('SELECT stock FROM products WHERE id = 3') === 0 && (int) value('SELECT stock FROM products WHERE id = 1') === 11);
    $client->post('index.php?c=order&checkout', ['total' => 11400]);
    check('Confirmar dos veces no crea dos pedidos', (int) value('SELECT COUNT(*) FROM orders WHERE status = 1') === 1);
    check('Nadie puede ver el pedido de otra persona', $lucia->get("index.php?c=order&done=$orderId")->status === 404);
    $lucia->post('index.php?c=order&delete', ['id' => $orderId]);
    check('Nadie puede anular el pedido de otra persona', (int) value('SELECT status FROM orders WHERE id = ?', [$orderId]) === 1);
    $lucia->post('index.php?c=order&deleteAdmin', ['id' => $orderId]);
    check('Ni usando la acción de administración', $lucia->status === 403 && (int) value('SELECT status FROM orders WHERE id = ?', [$orderId]) === 1);
    $admin->post('index.php?c=order&deleteAdmin', ['id' => $orderId]);
    $admin->post('index.php?c=order&deleteAdmin', ['id' => $orderId]);
    check('La administración anula y las unidades vuelven una sola vez', (int) value('SELECT status FROM orders WHERE id = ?', [$orderId]) === 2 && (int) value('SELECT stock FROM products WHERE id = 3') === 3);

    echo "\nAdministración de productos\n";
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $data = ['name' => 'Nueva <script>alert(1)</script>', 'description' => 'Con "comillas" y \'apóstrofos\'', 'price' => '19,90', 'stock' => 4];
    $admin->post('index.php?c=product&add', $data, true, ['ataque.php', '<?php echo "dentro";']);
    check('Un archivo PHP disfrazado de imagen se rechaza', $admin->status === 422 && count(glob($tmp . '/uploads/*')) === 0);
    $admin->post('index.php?c=product&add', $data, true, ['ataque.php', $png . '<?php echo "dentro";']);
    $image = (string) value('SELECT img FROM products WHERE id = 9');
    check('Una imagen de verdad se guarda con nombre y extensión del servidor', preg_match('/^[a-f0-9]{24}\.png$/', $image) === 1);
    check('El precio con coma se entiende', (float) value('SELECT price FROM products WHERE id = 9') === 19.9);
    $home = browser()->get('index.php')->body;
    check('El código escrito en un nombre se enseña como texto', !str_contains($home, '<script>') && str_contains($home, '&lt;script&gt;'));
    $admin->post('index.php?c=product&update', ['id' => 2, 'name' => 'Hueso grande', 'description' => 'Otra', 'price' => '31.5', 'stock' => 7]);
    check('Editar un producto guarda los cambios', value('SELECT name FROM products WHERE id = 2') === 'Hueso grande' && (float) value('SELECT price FROM products WHERE id = 2') === 31.5 && value('SELECT img FROM products WHERE id = 2') === 'hueso-marco.webp');
    $admin->post('index.php?c=product&update', ['id' => 2, 'name' => '', 'description' => 'Otra', 'price' => '-5', 'stock' => -1]);
    check('Los datos malos se rechazan y no cambian nada', $admin->status === 422 && (float) value('SELECT price FROM products WHERE id = 2') === 31.5);
    $admin->post('index.php?c=product&delete', ['id' => 3]);
    check('Un producto retirado sale del catálogo pero sigue en los pedidos', !str_contains(browser()->get('index.php')->body, 'show=3"') && str_contains($client->get('index.php?c=order&historis')->body, 'Lazo de ocho'));

    $problems = preg_grep('/PHP (Warning|Notice|Deprecated|Fatal)|Exception|Uncaught/', file($log) ?: []);
    check('PHP no ha dado ningún aviso durante las pruebas', $problems === []);
    echo implode('', $problems);
} finally {
    proc_terminate($server);
    proc_close($server);
    if ($settings['DB_DRIVER'] === 'sqlite') {
        // Windows no deja borrar un archivo abierto: se suelta la conexión primero.
        (function () { self::$connection = null; })->bindTo(null, DB::class)();
    }
    array_map('unlink', array_merge(glob($tmp . '/uploads/*'), array_filter(glob($tmp . '/*'), 'is_file')));
    @rmdir($tmp . '/uploads');
    @rmdir($tmp);
}

echo "\n" . ($failures === 0 ? "Las $count comprobaciones han ido bien.\n" : "Fallan $failures de $count.\n");
exit($failures === 0 ? 0 : 1);
