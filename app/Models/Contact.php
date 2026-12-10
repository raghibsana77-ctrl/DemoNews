<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;

final class Contact
{
    public static function create(string $name, string $email, string $subject, string $message): int
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Enter a valid email address.');
        }
        $stmt = Database::pdo()->prepare(
            "INSERT INTO contact_messages (name, email, subject, message, status, ip_hash, created_at)
             VALUES (?, ?, ?, ?, 'new', ?, ?)"
        );
        $stmt->execute([
            mb_substr(trim($name), 0, 120),
            mb_substr(mb_strtolower(trim($email)), 0, 190),
            mb_substr(trim($subject), 0, 200),
            mb_substr(trim($message), 0, 5000),
            Security::hashIp(),
            now(),
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function paginate(int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::pdo();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
        $pager = pagination($total, $perPage, $page);
        $stmt = $pdo->prepare('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $stmt->execute([$perPage, $pager['offset']]);
        return ['items' => $stmt->fetchAll(), 'pager' => $pager];
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['new', 'read', 'archived'], true)) {
            return;
        }
        Database::pdo()->prepare('UPDATE contact_messages SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
    }

    public static function newCount(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
    }
}
