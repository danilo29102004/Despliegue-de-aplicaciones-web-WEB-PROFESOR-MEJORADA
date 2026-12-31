<?php

/** Tras 5 fallos seguidos con el mismo usuario y desde el mismo sitio, hay que esperar 15 minutos. */
class LoginAttemptRepository
{
    private const MAX = 5;
    private const MINUTES = 15;

    public static function isBlocked(string $username, string $ip): bool
    {
        $since = time() - self::MINUTES * 60;
        DB::run('DELETE FROM login_attempts WHERE attempted_at < ?', [$since]);
        $count = DB::run('SELECT COUNT(*) FROM login_attempts WHERE attempt_key = ?', [self::key($username, $ip)])->fetchColumn();

        return (int) $count >= self::MAX;
    }

    public static function addFailure(string $username, string $ip): void
    {
        DB::run('INSERT INTO login_attempts (attempt_key, attempted_at) VALUES (?, ?)', [self::key($username, $ip), time()]);
    }

    public static function clear(string $username, string $ip): void
    {
        DB::run('DELETE FROM login_attempts WHERE attempt_key = ?', [self::key($username, $ip)]);
    }

    private static function key(string $username, string $ip): string
    {
        return hash('sha256', strtolower($username) . '|' . $ip);
    }
}
