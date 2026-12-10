<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AdminCategoryController;
use App\Controllers\AdminCommentController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminMediaController;
use App\Controllers\AdminMessageController;
use App\Controllers\AdminPageController;
use App\Controllers\AdminPostController;
use App\Controllers\AdminProfileController;
use App\Controllers\AdminSettingController;
use App\Controllers\AdminSubscriberController;
use App\Controllers\AdminUserController;
use App\Controllers\ArticleController;
use App\Controllers\AuthController;
use App\Controllers\CommentController;
use App\Controllers\FeedController;
use App\Controllers\FormController;
use App\Controllers\HomeController;
use App\Controllers\SetupController;
use App\Core\Database;
use App\Core\MediaStreamer;
use App\Core\Router;

$router = new Router();
$path = Router::currentPath();

// First-run setup. Until an administrator exists, every HTML route points here.
$installed = Database::isInstalled();
$hasUsers = false;
if ($installed) {
    try {
        $hasUsers = (int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (Throwable) {
        $hasUsers = false;
    }
}
if (!$installed || !$hasUsers) {
    if ($path !== '/setup') {
        redirect('/setup');
    }
    $router->get('/setup', [SetupController::class, 'form']);
    $router->post('/setup', [SetupController::class, 'install']);
    $router->dispatch($path);
    exit;
}

// ── Public site ────────────────────────────────────────────────────────────
$router->get('/', [HomeController::class, 'index']);
$router->get('/story/{slug}', [ArticleController::class, 'show']);
$router->get('/category/{slug}', [ArticleController::class, 'category']);
$router->get('/tag/{slug}', [ArticleController::class, 'tag']);
$router->get('/author/{id}', [ArticleController::class, 'author']);
$router->get('/search', [ArticleController::class, 'search']);
$router->get('/videos', [ArticleController::class, 'videos']);
$router->get('/photos', [ArticleController::class, 'photos']);
$router->get('/podcasts', [ArticleController::class, 'podcasts']);
$router->get('/epaper', [ArticleController::class, 'epaper']);
$router->get('/page/{slug}', [ArticleController::class, 'page']);
$router->get('/about', [ArticleController::class, 'about']);
$router->get('/privacy', [ArticleController::class, 'privacy']);
$router->get('/terms', [ArticleController::class, 'terms']);
$router->get('/contact', [FormController::class, 'contact']);
$router->post('/contact', [FormController::class, 'sendContact']);
$router->post('/comments', [CommentController::class, 'store']);
$router->post('/newsletter', [FormController::class, 'subscribe']);
$router->get('/unsubscribe', [FormController::class, 'unsubscribe']);
$router->get('/media/{id}', [MediaStreamer::class, 'serve']);
$router->get('/media/{id}/{slug}', [MediaStreamer::class, 'serve']);
$router->get('/feed.xml', [FeedController::class, 'feed']);
$router->get('/sitemap.xml', [FeedController::class, 'sitemap']);
$router->get('/robots.txt', [FeedController::class, 'robots']);

// ── Authentication ─────────────────────────────────────────────────────────
// Registered even after install: the controller redirects visitors who arrive
// late instead of showing a confusing 404.
$router->get('/setup', [SetupController::class, 'form']);
$router->post('/setup', [SetupController::class, 'install']);
$router->get('/admin/login', [AuthController::class, 'loginForm']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);

// ── Admin panel ────────────────────────────────────────────────────────────
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/audit', [AdminDashboardController::class, 'audit']);

$router->get('/admin/posts', [AdminPostController::class, 'index']);
$router->get('/admin/posts/create', [AdminPostController::class, 'create']);
$router->get('/admin/posts/{id}/edit', [AdminPostController::class, 'edit']);
$router->post('/admin/posts/save', [AdminPostController::class, 'save']);
$router->post('/admin/posts/{id}/status', [AdminPostController::class, 'quickStatus']);
$router->post('/admin/posts/{id}/delete', [AdminPostController::class, 'delete']);

$router->get('/admin/media', [AdminMediaController::class, 'index']);
$router->get('/admin/media/picker', [AdminMediaController::class, 'picker']);
$router->post('/admin/media/upload', [AdminMediaController::class, 'upload']);
$router->post('/admin/media/chunk/init', [AdminMediaController::class, 'chunkInit']);
$router->post('/admin/media/chunk', [AdminMediaController::class, 'chunk']);
$router->post('/admin/media/chunk/complete', [AdminMediaController::class, 'chunkComplete']);
$router->post('/admin/media/{id}/update', [AdminMediaController::class, 'update']);
$router->post('/admin/media/{id}/delete', [AdminMediaController::class, 'delete']);

$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->post('/admin/categories/save', [AdminCategoryController::class, 'save']);
$router->post('/admin/categories/{id}/delete', [AdminCategoryController::class, 'delete']);

$router->get('/admin/comments', [AdminCommentController::class, 'index']);
$router->post('/admin/comments/{id}/status', [AdminCommentController::class, 'status']);
$router->post('/admin/comments/{id}/delete', [AdminCommentController::class, 'delete']);

$router->get('/admin/subscribers', [AdminSubscriberController::class, 'index']);
$router->get('/admin/subscribers/export', [AdminSubscriberController::class, 'export']);
$router->post('/admin/subscribers/{id}/toggle', [AdminSubscriberController::class, 'toggle']);
$router->post('/admin/subscribers/{id}/delete', [AdminSubscriberController::class, 'delete']);

$router->get('/admin/messages', [AdminMessageController::class, 'index']);
$router->post('/admin/messages/{id}/status', [AdminMessageController::class, 'status']);
$router->post('/admin/messages/{id}/delete', [AdminMessageController::class, 'delete']);

$router->get('/admin/users', [AdminUserController::class, 'index']);
$router->post('/admin/users/save', [AdminUserController::class, 'save']);
$router->post('/admin/users/{id}/password', [AdminUserController::class, 'password']);
$router->post('/admin/users/{id}/delete', [AdminUserController::class, 'delete']);

$router->get('/admin/pages', [AdminPageController::class, 'index']);
$router->get('/admin/pages/create', [AdminPageController::class, 'create']);
$router->get('/admin/pages/{id}/edit', [AdminPageController::class, 'edit']);
$router->post('/admin/pages/save', [AdminPageController::class, 'save']);
$router->post('/admin/pages/{id}/delete', [AdminPageController::class, 'delete']);

$router->get('/admin/settings', [AdminSettingController::class, 'index']);
$router->post('/admin/settings/save', [AdminSettingController::class, 'save']);

$router->get('/admin/profile', [AdminProfileController::class, 'index']);
$router->post('/admin/profile', [AdminProfileController::class, 'update']);
$router->post('/admin/profile/password', [AdminProfileController::class, 'password']);

$router->dispatch($path);
