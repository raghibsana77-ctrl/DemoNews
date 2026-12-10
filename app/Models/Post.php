<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Post
{
    private static function baseSelect(): string
    {
        return "SELECT p.*,
                c.name AS category_name, c.slug AS category_slug, c.color AS category_color,
                m.file_path AS cover_path, m.mime_type AS cover_mime, m.alt_text AS cover_alt,
                m.original_name AS cover_name, m.kind AS cover_kind,
                a.file_path AS attachment_path, a.mime_type AS attachment_mime, a.original_name AS attachment_name,
                u.name AS author_name, u.bio AS author_bio
                FROM posts p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN media m ON m.id = p.featured_media_id
                LEFT JOIN media a ON a.id = p.attachment_media_id
                LEFT JOIN users u ON u.id = p.author_id";
    }

    private static function liveCondition(): string
    {
        return "p.status IN ('published','scheduled') AND p.published_at IS NOT NULL AND p.published_at <= ?";
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare(self::baseSelect() . ' WHERE p.slug = ? AND ' . self::liveCondition() . ' LIMIT 1');
        $stmt->execute([$slug, now()]);
        return $stmt->fetch() ?: null;
    }

    public static function findAdmin(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::baseSelect() . ' WHERE p.id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function latest(int $limit = 6, ?string $type = null, ?int $categoryId = null): array
    {
        $limit = max(1, min(50, $limit));
        $where = [self::liveCondition()];
        $params = [now()];
        if ($type) {
            $where[] = 'p.content_type = ?';
            $params[] = $type;
        }
        if ($categoryId) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY p.published_at DESC, p.id DESC LIMIT ' . $limit
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function featured(int $limit = 4): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . self::liveCondition() . ' AND p.is_featured = 1 ORDER BY p.published_at DESC LIMIT ' . $limit
        );
        $stmt->execute([now()]);
        return $stmt->fetchAll();
    }

    public static function breaking(int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . self::liveCondition() . ' AND p.is_breaking = 1 ORDER BY p.published_at DESC LIMIT ' . $limit
        );
        $stmt->execute([now()]);
        return $stmt->fetchAll();
    }

    public static function trending(int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $since = gmdate('Y-m-d H:i:s', time() - 30 * 86400);
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . self::liveCondition() . ' AND p.published_at >= ? ORDER BY p.views DESC, p.published_at DESC LIMIT ' . $limit
        );
        $stmt->execute([now(), $since]);
        return $stmt->fetchAll();
    }

    public static function paginate(array $filters = [], int $perPage = 12, int $page = 1): array
    {
        $where = [self::liveCondition()];
        $params = [now()];

        if (!empty($filters['type']) && in_array($filters['type'], ['article', 'video', 'audio', 'pdf', 'photo'], true)) {
            $where[] = 'p.content_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['author_id'])) {
            $where[] = 'p.author_id = ?';
            $params[] = (int) $filters['author_id'];
        }
        if (!empty($filters['tag'])) {
            $where[] = 'EXISTS (SELECT 1 FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE pt.post_id = p.id AND t.slug = ?)';
            $params[] = $filters['tag'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . self::escapeLike($filters['q']) . '%';
            $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ? OR EXISTS (SELECT 1 FROM post_tags pt2 JOIN tags t2 ON t2.id = pt2.tag_id WHERE pt2.post_id = p.id AND t2.name LIKE ?))';
            array_push($params, $like, $like, $like, $like);
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::pdo();
        $count = $pdo->prepare('SELECT COUNT(*) FROM posts p' . $whereSql);
        $count->execute($params);
        $pager = pagination((int) $count->fetchColumn(), $perPage, $page);

        $stmt = $pdo->prepare(
            self::baseSelect() . $whereSql . ' ORDER BY p.published_at DESC, p.id DESC LIMIT ? OFFSET ?'
        );
        $params[] = $perPage;
        $params[] = $pager['offset'];
        $stmt->execute($params);
        return ['items' => $stmt->fetchAll(), 'pager' => $pager];
    }

    public static function adminPaginate(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'published', 'scheduled', 'archived'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['type']) && in_array($filters['type'], ['article', 'video', 'audio', 'pdf', 'photo'], true)) {
            $where[] = 'p.content_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . self::escapeLike($filters['q']) . '%';
            $where[] = '(p.title LIKE ? OR p.slug LIKE ?)';
            array_push($params, $like, $like);
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $pdo = Database::pdo();
        $count = $pdo->prepare('SELECT COUNT(*) FROM posts p' . $whereSql);
        $count->execute($params);
        $pager = pagination((int) $count->fetchColumn(), $perPage, $page);

        $sql = self::baseSelect() . $whereSql . ' ORDER BY p.updated_at DESC, p.id DESC LIMIT ? OFFSET ?';
        $stmt = $pdo->prepare($sql);
        $params[] = $perPage;
        $params[] = $pager['offset'];
        $stmt->execute($params);
        return ['items' => $stmt->fetchAll(), 'pager' => $pager];
    }

    public static function related(array $post, int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . self::liveCondition() . ' AND p.id != ?
             AND (p.category_id = ? OR p.content_type = ?)
             ORDER BY CASE WHEN p.category_id = ? THEN 0 ELSE 1 END, p.published_at DESC LIMIT ' . $limit
        );
        $stmt->execute([now(), $post['id'], $post['category_id'], $post['content_type'], $post['category_id']]);
        return $stmt->fetchAll();
    }

    public static function save(array $data, ?int $id = null): int
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new \RuntimeException('Headline is required.');
        }
        $pdo = Database::pdo();
        $slug = unique_slug('posts', slugify((string) (($data['slug'] ?? '') ?: $title)), $id);
        $status = in_array($data['status'] ?? '', ['draft', 'published', 'scheduled', 'archived'], true) ? $data['status'] : 'draft';
        $type = in_array($data['content_type'] ?? '', ['article', 'video', 'audio', 'pdf', 'photo'], true) ? $data['content_type'] : 'article';
        $publishedAt = trim((string) ($data['published_at'] ?? ''));
        if ($publishedAt === '') {
            // No explicit date: publish immediately, schedule one hour ahead, or
            // leave drafts/archives undated.
            $publishedAt = match ($status) {
                'published' => now(),
                'scheduled' => gmdate('Y-m-d H:i:s', time() + 3600),
                default => null,
            };
        } else {
            // The editor sends newsroom-local time; store UTC once. Never run a
            // generated UTC value through this conversion again.
            $converted = local_datetime_to_utc($publishedAt);
            $publishedAt = $converted !== ''
                ? $converted
                : (in_array($status, ['published', 'scheduled'], true) ? now() : null);
        }

        $values = [
            mb_substr($title, 0, 300),
            $slug,
            mb_substr(trim((string) ($data['excerpt'] ?? '')), 0, 1000),
            (string) ($data['content'] ?? ''),
            $type,
            !empty($data['category_id']) ? (int) $data['category_id'] : null,
            !empty($data['author_id']) ? (int) $data['author_id'] : null,
            !empty($data['featured_media_id']) ? (int) $data['featured_media_id'] : null,
            !empty($data['attachment_media_id']) ? (int) $data['attachment_media_id'] : null,
            $status,
            !empty($data['is_featured']) ? 1 : 0,
            !empty($data['is_breaking']) ? 1 : 0,
            !empty($data['allow_comments']) ? 1 : 0,
            in_array($data['language'] ?? 'en', ['en', 'hi'], true) ? $data['language'] : 'en',
            mb_substr(trim((string) ($data['source_name'] ?? '')), 0, 160),
            mb_substr(trim((string) ($data['meta_title'] ?? '')), 0, 300),
            mb_substr(trim((string) ($data['meta_description'] ?? '')), 0, 500),
            $publishedAt,
            now(),
        ];

        return (int) Database::transaction(function () use ($pdo, $id, $values, $data) {
            $postId = $id;
            if ($postId) {
                $stmt = $pdo->prepare(
                    'UPDATE posts SET title=?, slug=?, excerpt=?, content=?, content_type=?, category_id=?,
                     author_id=?, featured_media_id=?, attachment_media_id=?, status=?, is_featured=?, is_breaking=?,
                     allow_comments=?, language=?, source_name=?, meta_title=?, meta_description=?, published_at=?, updated_at=?
                     WHERE id=?'
                );
                $stmt->execute([...$values, $postId]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO posts
                     (title, slug, excerpt, content, content_type, category_id, author_id, featured_media_id,
                      attachment_media_id, status, is_featured, is_breaking, allow_comments, language,
                      source_name, meta_title, meta_description, published_at, updated_at, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([...$values, now()]);
                $postId = (int) $pdo->lastInsertId();
            }
            self::syncTags((int) $postId, (string) ($data['tags'] ?? ''));
            return $postId;
        });
    }

    public static function syncTags(int $postId, string $tags): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$postId]);
        $names = array_filter(array_map('trim', explode(',', $tags)), static fn ($v) => $v !== '');
        $names = array_slice(array_unique($names), 0, 12);
        foreach ($names as $name) {
            $name = mb_substr($name, 0, 60);
            $slug = slugify($name);
            $find = $pdo->prepare('SELECT id FROM tags WHERE slug = ? LIMIT 1');
            $find->execute([$slug]);
            $tagId = $find->fetchColumn();
            if (!$tagId) {
                $insert = $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)');
                $insert->execute([$name, $slug]);
                $tagId = (int) $pdo->lastInsertId();
            }
            $sqlLink = Database::driver() === 'mysql'
                ? 'INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)'
                : 'INSERT OR IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)';
            $link = $pdo->prepare($sqlLink);
            $link->execute([$postId, (int) $tagId]);
        }
    }

    public static function tags(int $postId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.* FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name'
        );
        $stmt->execute([$postId]);
        return $stmt->fetchAll();
    }

    public static function tagNames(int $postId): string
    {
        return implode(', ', array_column(self::tags($postId), 'name'));
    }

    public static function incrementViews(int $postId): void
    {
        if (empty($_SESSION['_viewed'][$postId])) {
            Database::pdo()->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([$postId]);
            $_SESSION['_viewed'][$postId] = 1;
        }
    }

    public static function delete(int $id): void
    {
        Database::transaction(function ($pdo) use ($id) {
            $pdo->prepare('DELETE FROM comments WHERE post_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        });
    }

    public static function counts(): array
    {
        $pdo = Database::pdo();
        $counts = [];
        foreach (['published', 'draft', 'scheduled', 'archived'] as $status) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE status = ?');
            $stmt->execute([$status]);
            $counts[$status] = (int) $stmt->fetchColumn();
        }
        $counts['total'] = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
        $counts['views'] = (int) $pdo->query('SELECT COALESCE(SUM(views),0) FROM posts')->fetchColumn();
        return $counts;
    }

    public static function previous(array $post): ?array
    {
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . self::liveCondition() . ' AND p.published_at < ? ORDER BY p.published_at DESC LIMIT 1'
        );
        $stmt->execute([now(), $post['published_at']]);
        return $stmt->fetch() ?: null;
    }

    public static function next(array $post): ?array
    {
        $stmt = Database::pdo()->prepare(
            self::baseSelect() . ' WHERE ' . self::liveCondition() . ' AND p.published_at > ? ORDER BY p.published_at ASC LIMIT 1'
        );
        $stmt->execute([now(), $post['published_at']]);
        return $stmt->fetch() ?: null;
    }

    public static function countByType(): array
    {
        $rows = Database::pdo()->query(
            "SELECT content_type, COUNT(*) AS total FROM posts WHERE status IN ('published','scheduled') GROUP BY content_type"
        )->fetchAll();
        $out = ['article' => 0, 'video' => 0, 'audio' => 0, 'pdf' => 0, 'photo' => 0];
        foreach ($rows as $row) {
            $out[$row['content_type']] = (int) $row['total'];
        }
        return $out;
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
