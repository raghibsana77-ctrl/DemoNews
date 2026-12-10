<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Media
{
    public static function create(array $data): array
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO media
             (file_path, original_name, mime_type, extension, kind, size_bytes, width, height,
              duration_seconds, alt_text, caption, checksum, uploaded_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['file_path'],
            $data['original_name'],
            $data['mime_type'],
            $data['extension'],
            $data['kind'],
            $data['size_bytes'],
            $data['width'],
            $data['height'],
            $data['duration_seconds'],
            $data['alt_text'] ?? '',
            $data['caption'] ?? '',
            $data['checksum'] ?? '',
            $data['uploaded_by'],
            $data['created_at'] ?? now(),
        ]);
        return self::find((int) Database::pdo()->lastInsertId()) ?? [];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM media WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function paginate(string $kind = 'all', string $search = '', int $page = 1, int $perPage = 30): array
    {
        $where = [];
        $params = [];
        if (in_array($kind, ['image', 'video', 'audio', 'pdf', 'document'], true)) {
            $where[] = 'kind = ?';
            $params[] = $kind;
        }
        if ($search !== '') {
            $where[] = '(original_name LIKE ? OR alt_text LIKE ? OR caption LIKE ?)';
            $like = '%' . self::escapeLike($search) . '%';
            array_push($params, $like, $like, $like);
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $pdo = Database::pdo();
        $count = $pdo->prepare('SELECT COUNT(*) FROM media' . $whereSql);
        $count->execute($params);
        $pager = pagination((int) $count->fetchColumn(), $perPage, $page);

        $stmt = $pdo->prepare(
            'SELECT m.*, u.name AS uploader_name
             FROM media m LEFT JOIN users u ON u.id = m.uploaded_by'
             . $whereSql . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ? OFFSET ?'
        );
        $params[] = $perPage;
        $params[] = $pager['offset'];
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        return ['items' => $items, 'pager' => $pager];
    }

    public static function recent(int $limit = 8, string $kind = 'all'): array
    {
        $limit = max(1, min(100, $limit));
        if ($kind !== 'all') {
            $stmt = Database::pdo()->prepare('SELECT * FROM media WHERE kind = ? ORDER BY created_at DESC LIMIT ' . $limit);
            $stmt->execute([$kind]);
            return $stmt->fetchAll();
        }
        return Database::pdo()->query('SELECT * FROM media ORDER BY created_at DESC LIMIT ' . $limit)->fetchAll();
    }

    public static function update(int $id, string $alt, string $caption): void
    {
        $stmt = Database::pdo()->prepare('UPDATE media SET alt_text = ?, caption = ? WHERE id = ?');
        $stmt->execute([mb_substr($alt, 0, 400), mb_substr($caption, 0, 800), $id]);
    }

    public static function delete(int $id): bool
    {
        $media = self::find($id);
        if (!$media) {
            return false;
        }
        $path = self::absolutePath($media);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
        $stmt = Database::pdo()->prepare('DELETE FROM media WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function absolutePath(array $media): ?string
    {
        $root = realpath(\App\Core\Config::root('storage/uploads'));
        if ($root === false) {
            return null;
        }
        $candidate = realpath($root . DIRECTORY_SEPARATOR . str_replace('\\', '/', $media['file_path']));
        if ($candidate === false || !str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $candidate;
    }

    public static function counts(): array
    {
        $rows = Database::pdo()->query('SELECT kind, COUNT(*) AS total FROM media GROUP BY kind')->fetchAll();
        $counts = ['image' => 0, 'video' => 0, 'audio' => 0, 'pdf' => 0, 'document' => 0, 'all' => 0];
        foreach ($rows as $row) {
            $counts[$row['kind']] = (int) $row['total'];
            $counts['all'] += (int) $row['total'];
        }
        return $counts;
    }

    public static function picker(string $kind = 'all', int $limit = 120): array
    {
        $limit = max(1, min(300, $limit));
        if ($kind !== 'all') {
            $stmt = Database::pdo()->prepare('SELECT * FROM media WHERE kind = ? ORDER BY created_at DESC LIMIT ' . $limit);
            $stmt->execute([$kind]);
            return $stmt->fetchAll();
        }
        return Database::pdo()->query('SELECT * FROM media ORDER BY created_at DESC LIMIT ' . $limit)->fetchAll();
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
