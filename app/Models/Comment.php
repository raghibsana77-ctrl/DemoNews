<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Comment
{
    public static function approvedTree(int $postId): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at ASC, id ASC"
        );
        $stmt->execute([$postId]);
        $rows = $stmt->fetchAll();
        $byParent = [];
        foreach ($rows as $row) {
            $byParent[(int) ($row['parent_id'] ?? 0)][] = $row;
        }
        $build = static function (int $parentId, int $depth) use (&$build, $byParent): array {
            if ($depth > 1 || !isset($byParent[$parentId])) {
                return [];
            }
            $out = [];
            foreach ($byParent[$parentId] as $comment) {
                $comment['replies'] = $build((int) $comment['id'], $depth + 1);
                $out[] = $comment;
            }
            return $out;
        };
        return $build(0, 0);
    }

    public static function create(int $postId, ?int $parentId, string $name, string $email, string $body): int
    {
        $pdo = Database::pdo();
        if ($parentId) {
            $check = $pdo->prepare(
                "SELECT COUNT(*) FROM comments WHERE id = ? AND post_id = ? AND status = 'approved'"
            );
            $check->execute([$parentId, $postId]);
            if ((int) $check->fetchColumn() === 0) {
                $parentId = null;
            }
        }
        $stmt = $pdo->prepare(
            "INSERT INTO comments (post_id, parent_id, name, email, body, status, ip_hash, created_at)
             VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)"
        );
        $stmt->execute([
            $postId,
            $parentId,
            mb_substr(trim($name), 0, 120),
            mb_substr(mb_strtolower(trim($email)), 0, 190),
            mb_substr(trim($body), 0, 3000),
            \App\Core\Security::hashIp(),
            now(),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function adminPaginate(string $status = 'all', int $page = 1, int $perPage = 25): array
    {
        $where = [];
        $params = [];
        if (in_array($status, ['pending', 'approved', 'spam'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $pdo = Database::pdo();
        $count = $pdo->prepare('SELECT COUNT(*) FROM comments c' . $whereSql);
        $count->execute($params);
        $pager = pagination((int) $count->fetchColumn(), $perPage, $page);

        $stmt = $pdo->prepare(
            'SELECT c.*, p.title AS post_title, p.slug AS post_slug
             FROM comments c LEFT JOIN posts p ON p.id = c.post_id'
             . $whereSql . ' ORDER BY c.created_at DESC LIMIT ? OFFSET ?'
        );
        $params[] = $perPage;
        $params[] = $pager['offset'];
        $stmt->execute($params);
        return ['items' => $stmt->fetchAll(), 'pager' => $pager];
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['pending', 'approved', 'spam'], true)) {
            return;
        }
        Database::pdo()->prepare('UPDATE comments SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
    }

    public static function counts(): array
    {
        $pdo = Database::pdo();
        $out = ['pending' => 0, 'approved' => 0, 'spam' => 0, 'total' => 0];
        foreach (['pending', 'approved', 'spam'] as $status) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE status = ?');
            $stmt->execute([$status]);
            $out[$status] = (int) $stmt->fetchColumn();
            $out['total'] += $out[$status];
        }
        return $out;
    }

    public static function recent(int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        return Database::pdo()->query(
            "SELECT c.*, p.title AS post_title FROM comments c LEFT JOIN posts p ON p.id = c.post_id
             ORDER BY c.created_at DESC LIMIT " . $limit
        )->fetchAll();
    }
}
