<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Page
{
    public static function all(): array
    {
        return Database::pdo()->query('SELECT * FROM pages ORDER BY title')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM pages WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM pages WHERE slug = ? AND status = 'published' LIMIT 1");
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function save(array $data, ?int $id = null): int
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new \RuntimeException('Page title is required.');
        }
        $slug = unique_slug('pages', slugify((string) (($data['slug'] ?? '') ?: $title)), $id);
        $status = ($data['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE pages SET title = ?, slug = ?, content = ?, status = ?, meta_description = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->execute([
                mb_substr($title, 0, 200), $slug, (string) ($data['content'] ?? ''), $status,
                mb_substr(trim((string) ($data['meta_description'] ?? '')), 0, 500), now(), $id,
            ]);
            return $id;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO pages (title, slug, content, status, meta_description, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            mb_substr($title, 0, 200), $slug, (string) ($data['content'] ?? ''), $status,
            mb_substr(trim((string) ($data['meta_description'] ?? '')), 0, 500), now(), now(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
    }

    public static function footerPages(): array
    {
        return Database::pdo()->query(
            "SELECT title, slug FROM pages WHERE status = 'published' ORDER BY title LIMIT 8"
        )->fetchAll();
    }
}
