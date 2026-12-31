<?php

class UserRepository
{
    public static function getUserById(int $id): ?User
    {
        $row = DB::run('SELECT id, username, rol FROM users WHERE id = ?', [$id])->fetch();

        return $row ? new User((int) $row['id'], $row['username'], $row['rol']) : null;
    }

    /** Devuelve el usuario si la contraseña es correcta; si no, null. */
    public static function login(string $username, string $password): ?User
    {
        $row = DB::run('SELECT id, username, password, rol FROM users WHERE username = ?', [$username])->fetch();
        if (!$row) {
            // Se tarda lo mismo que con un usuario real, para no revelar qué nombres existen.
            password_hash($password, PASSWORD_DEFAULT);

            return null;
        }

        // Las cuentas antiguas tenían la contraseña en MD5: se aceptan una última vez y se cambian solas.
        $isOldMd5 = preg_match('/^[a-f0-9]{32}$/i', $row['password']) === 1;
        $valid = $isOldMd5
            ? hash_equals(strtolower($row['password']), md5($password))
            : password_verify($password, $row['password']);
        if (!$valid) {
            return null;
        }
        if ($isOldMd5 || password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
            DB::run('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        }

        return new User((int) $row['id'], $row['username'], $row['rol']);
    }

    /** Devuelve null si el nombre ya está cogido. */
    public static function register(string $username, string $password): ?User
    {
        if (DB::run('SELECT 1 FROM users WHERE username = ?', [$username])->fetch()) {
            return null;
        }
        try {
            DB::run("INSERT INTO users (username, password, rol) VALUES (?, ?, 'user')", [$username, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // Dos personas pidieron el mismo nombre a la vez.
                return null;
            }
            throw $e;
        }

        return self::getUserById((int) DB::connect()->lastInsertId());
    }
}
