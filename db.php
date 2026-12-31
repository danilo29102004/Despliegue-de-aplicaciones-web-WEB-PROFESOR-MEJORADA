<?php

class DB
{
    private static ?PDO $connection = null;

    /** Una sola conexión por petición. */
    public static function connect(): PDO
    {
        if (self::$connection === null) {
            self::$connection = self::open();
        }

        return self::$connection;
    }

    public static function driver(): string
    {
        return self::setting('DB_DRIVER', 'sqlite');
    }

    /** Ejecuta una consulta preparada. Los datos nunca se pegan dentro del SQL. */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $statement = self::connect()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /** Todo lo que hace $work se guarda entero o no se guarda nada. */
    public static function transaction(callable $work): mixed
    {
        $db = self::connect();
        $db->beginTransaction();
        try {
            $result = $work();
            $db->commit();

            return $result;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private static function open(): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (self::driver() === 'sqlite') {
            $db = new PDO('sqlite:' . self::setting('DB_PATH', __DIR__ . '/var/tienda.sqlite'), null, null, $options);
            $db->exec('PRAGMA foreign_keys = ON');
            $db->exec('PRAGMA busy_timeout = 5000');

            return $db;
        }

        // Que un UPDATE cuente las filas encontradas, igual que hace SQLite.
        $foundRows = class_exists('Pdo\Mysql') ? constant('Pdo\Mysql::ATTR_FOUND_ROWS') : PDO::MYSQL_ATTR_FOUND_ROWS;
        $options[$foundRows] = true;

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            self::setting('DB_HOST', '127.0.0.1'),
            (int) self::setting('DB_PORT', '3306'),
            self::setting('DB_NAME', '')
        );

        return new PDO($dsn, self::setting('DB_USER', ''), self::setting('DB_PASS', ''), $options);
    }

    private static function setting(string $name, string $default): string
    {
        static $file = null;
        if ($file === null) {
            $file = is_file(__DIR__ . '/.env') ? (parse_ini_file(__DIR__ . '/.env') ?: []) : [];
        }
        $value = getenv($name);

        return $value !== false && $value !== '' ? $value : (string) ($file[$name] ?? $default);
    }
}
