<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    public static function all(bool $withCounts = false): array
    {
        $sql = 'SELECT c.* FROM categories c ORDER BY c.sort_order ASC, c.name ASC';
        if ($withCounts) {
            $sql = "SELECT c.*,
                    (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.status IN ('published','scheduled') AND p.published_at <= ?) AS post_count
                    FROM categories c
                    ORDER BY c.sort_order ASC, c.name ASC";
            $stmt = Database::pdo()->prepare($sql);
            $stmt->execute([now()]);
            return $stmt->fetchAll();
        }
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function menu(): array
    {
        return self::all(true);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function save(array $data, ?int $id = null): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \RuntimeException('Category name is required.');
        }
        $slug = unique_slug('categories', slugify((string) ($data['slug'] ?: $name)), $id);
        $color = (string) ($data['color'] ?? '#9e1b32');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#9e1b32';
        }
        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, description = ?, color = ?, sort_order = ? WHERE id = ?');
            $stmt->execute([
                mb_substr($name, 0, 100), $slug, mb_substr(trim((string) ($data['description'] ?? '')), 0, 500),
                $color, (int) ($data['sort_order'] ?? 0), $id,
            ]);
            return $id;
        }
        $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description, color, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            mb_substr($name, 0, 100), $slug, mb_substr(trim((string) ($data['description'] ?? '')), 0, 500),
            $color, (int) ($data['sort_order'] ?? 0), now(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $pdo = Database::pdo();
        // Works on MySQL too, where the schema intentionally has no FK constraints.
        $pdo->prepare('UPDATE posts SET category_id = NULL WHERE category_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    }

    public static function count(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    }
}
