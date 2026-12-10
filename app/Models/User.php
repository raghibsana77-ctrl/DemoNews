<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;

final class User
{
    public static function all(): array
    {
        return Database::pdo()->query(
            'SELECT u.*, (SELECT COUNT(*) FROM posts p WHERE p.author_id = u.id) AS post_count
             FROM users u ORDER BY u.role ASC, u.name ASC'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $role = ($data['role'] ?? 'editor') === 'admin' ? 'admin' : 'editor';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('A name and valid email are required.');
        }
        $check = Security::validatePassword($password);
        if (!$check['ok']) {
            throw new \RuntimeException($check['error']);
        }
        if (self::findByEmail($email)) {
            throw new \RuntimeException('That email is already registered.');
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, bio, is_active, password_changed_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            mb_substr($name, 0, 120),
            $email,
            Security::hashPassword($password),
            $role,
            mb_substr(trim((string) ($data['bio'] ?? '')), 0, 1000),
            isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            now(),
            now(),
            now(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $name = trim((string) ($data['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $role = ($data['role'] ?? 'editor') === 'admin' ? 'admin' : 'editor';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('A name and valid email are required.');
        }
        $existing = self::find($id);
        if (!$existing) {
            throw new \RuntimeException('User not found.');
        }
        $other = self::findByEmail($email);
        if ($other && (int) $other['id'] !== $id) {
            throw new \RuntimeException('That email is already registered.');
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'UPDATE users SET name = ?, email = ?, role = ?, bio = ?, is_active = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([
            mb_substr($name, 0, 120), $email, $role,
            mb_substr(trim((string) ($data['bio'] ?? '')), 0, 1000),
            isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            now(), $id,
        ]);
    }

    public static function setPassword(int $id, string $password): void
    {
        $check = Security::validatePassword($password);
        if (!$check['ok']) {
            throw new \RuntimeException($check['error']);
        }
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET password_hash = ?, password_changed_at = ?, updated_at = ? WHERE id = ?'
        );
        $stmt->execute([Security::hashPassword($password), now(), now(), $id]);
    }

    public static function delete(int $id, int $currentUserId): void
    {
        if ($id === $currentUserId) {
            throw new \RuntimeException('You cannot delete your own account.');
        }
        $user = self::find($id);
        if (!$user) {
            return;
        }
        if ($user['role'] === 'admin') {
            $admins = (int) Database::pdo()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
            if ($admins <= 1) {
                throw new \RuntimeException('The last administrator cannot be deleted.');
            }
        }
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE posts SET author_id = NULL WHERE author_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public static function authors(): array
    {
        return Database::pdo()->query(
            "SELECT id, name, role, bio FROM users WHERE is_active = 1 ORDER BY name"
        )->fetchAll();
    }

    public static function publicProfile(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT id, name, role, bio, created_at FROM users WHERE id = ? AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
