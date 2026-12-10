<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Contact;
use App\Models\Media;
use App\Models\Post;
use App\Models\Subscriber;
use App\Models\User;

final class AdminDashboardController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('dashboard');
        $postCounts = Post::counts();
        $commentCounts = Comment::counts();
        $mediaCounts = Media::counts();
        $subscriberCounts = Subscriber::counts();
        $recent = Post::adminPaginate([], 6, 1);

        $topPosts = Database::pdo()->query(
            "SELECT id, title, slug, views, published_at FROM posts WHERE status IN ('published','scheduled') ORDER BY views DESC LIMIT 5"
        )->fetchAll();

        $activity = Database::pdo()->query(
            "SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 8"
        )->fetchAll();

        $publishedRows = Database::pdo()->query(
            "SELECT published_at FROM posts WHERE published_at IS NOT NULL AND published_at >= " .
            Database::pdo()->quote(gmdate('Y-m-d H:i:s', time() - 6 * 86400)) . " ORDER BY published_at"
        )->fetchAll();
        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $key = gmdate('Y-m-d', time() - $i * 86400);
            $chart[$key] = 0;
        }
        foreach ($publishedRows as $row) {
            $key = substr((string) $row['published_at'], 0, 10);
            if (isset($chart[$key])) {
                $chart[$key]++;
            }
        }

        $this->adminView('admin/dashboard', [
            'pageTitle' => 'Dashboard',
            'postCounts' => $postCounts,
            'commentCounts' => $commentCounts,
            'mediaCounts' => $mediaCounts,
            'subscriberCounts' => $subscriberCounts,
            'messageCount' => Contact::newCount(),
            'categoryCount' => Category::count(),
            'userCount' => (int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'recent' => $recent['items'],
            'recentComments' => Comment::recent(5),
            'recentMedia' => Media::recent(6),
            'topPosts' => $topPosts,
            'activity' => $activity,
            'chart' => $chart,
        ]);
    }

    public function audit(): void
    {
        Auth::requirePermission('audit');
        $page = query_int('page');
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = '';
        $params = [];
        if ($q !== '') {
            $where = ' WHERE a.action LIKE ? OR u.name LIKE ? OR a.entity_type LIKE ?';
            $like = '%' . $q . '%';
            $params = [$like, $like, $like];
        }
        $pdo = Database::pdo();
        $count = $pdo->prepare('SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id' . $where);
        $count->execute($params);
        $pager = pagination((int) $count->fetchColumn(), 30, $page);
        $stmt = $pdo->prepare(
            'SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id'
            . $where . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?'
        );
        $params[] = 30;
        $params[] = $pager['offset'];
        $stmt->execute($params);

        $this->adminView('admin/audit', [
            'pageTitle' => 'Audit log',
            'items' => $stmt->fetchAll(),
            'pager' => $pager,
            'q' => $q,
        ]);
    }
}
