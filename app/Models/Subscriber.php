<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;

final class Subscriber
{
    public static function subscribe(string $email, string $name = ''): array
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Enter a valid email address.');
        }
        $pdo = Database::pdo();
        $find = $pdo->prepare('SELECT * FROM subscribers WHERE email = ? LIMIT 1');
        $find->execute([$email]);
        $existing = $find->fetch();
        if ($existing) {
            if ($existing['status'] !== 'active') {
                $pdo->prepare("UPDATE subscribers SET status = 'active' WHERE id = ?")->execute([$existing['id']]);
            }
            return ['status' => 'active', 'token' => $existing['token']];
        }
        $token = Security::randomToken(32);
        $stmt = $pdo->prepare(
            "INSERT INTO subscribers (email, name, status, token, created_at) VALUES (?, ?, 'active', ?, ?)"
        );
        $stmt->execute([$email, mb_substr(trim($name), 0, 120), $token, now()]);
        return ['status' => 'active', 'token' => $token];
    }

    public static function unsubscribe(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        $stmt = Database::pdo()->prepare("UPDATE subscribers SET status = 'unsubscribed' WHERE token = ?");
        $stmt->execute([$token]);
        return $stmt->rowCount() > 0;
    }

    public static function paginate(int $page = 1, int $perPage = 30): array
    {
        $pdo = Database::pdo();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM subscribers')->fetchColumn();
        $pager = pagination($total, $perPage, $page);
        $stmt = $pdo->prepare('SELECT * FROM subscribers ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $stmt->execute([$perPage, $pager['offset']]);
        return ['items' => $stmt->fetchAll(), 'pager' => $pager];
    }

    public static function allForExport(): array
    {
        return Database::pdo()->query('SELECT email, name, status, created_at FROM subscribers ORDER BY created_at DESC')->fetchAll();
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM subscribers WHERE id = ?')->execute([$id]);
    }

    public static function counts(): array
    {
        $pdo = Database::pdo();
        return [
            'total' => (int) $pdo->query('SELECT COUNT(*) FROM subscribers')->fetchColumn(),
            'active' => (int) $pdo->query("SELECT COUNT(*) FROM subscribers WHERE status = 'active'")->fetchColumn(),
        ];
    }
}
