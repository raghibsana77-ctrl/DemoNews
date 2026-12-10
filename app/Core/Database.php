<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $driver = strtolower(Config::get('DB_CONNECTION', 'sqlite'));

        if ($driver === 'sqlite') {
            $path = self::absolutePath(Config::get('DB_DATABASE', 'storage/bharatpulse.sqlite'));
            $dir = dirname($path);
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Could not create the database directory.');
            }
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        } elseif ($driver === 'mysql') {
            $host = Config::get('DB_HOST', 'localhost');
            $port = Config::get('DB_PORT', '3306');
            $name = Config::get('DB_DATABASE', 'bharatpulse');
            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
            $pdo = new PDO($dsn, Config::get('DB_USERNAME'), Config::get('DB_PASSWORD'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } else {
            throw new RuntimeException('Unsupported DB_CONNECTION. Use sqlite or mysql.');
        }

        self::$pdo = $pdo;
        return $pdo;
    }

    public static function driver(): string
    {
        return strtolower(Config::get('DB_CONNECTION', 'sqlite'));
    }

    public static function absolutePath(string $path): string
    {
        if ($path === '' || $path[0] === '/' || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            return $path;
        }
        return Config::root($path);
    }

    public static function isInstalled(): bool
    {
        try {
            $pdo = self::pdo();
            if (self::driver() === 'sqlite') {
                $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'users'");
                return (bool) $stmt->fetchColumn();
            }
            $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
            return (bool) $stmt->fetchColumn();
        } catch (PDOException) {
            return false;
        }
    }

    public static function install(): void
    {
        $file = self::driver() === 'sqlite'
            ? Config::root('database/schema.sqlite.sql')
            : Config::root('database/schema.mysql.sql');

        if (!is_file($file)) {
            throw new RuntimeException('Database schema file is missing: ' . basename($file));
        }

        $sql = (string) file_get_contents($file);
        $pdo = self::pdo();

        // Strip whole-line SQL comments first: a statement that begins with a
        // comment must still be executed, otherwise the first table is skipped.
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

        // The schema is intentionally simple (no stored procedures), so splitting on
        // line-ending semicolons is safe and keeps this compatible with both engines.
        $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            $pdo->exec($statement);
        }
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
