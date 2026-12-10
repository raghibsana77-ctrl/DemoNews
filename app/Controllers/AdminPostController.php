<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Sanitizer;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;

final class AdminPostController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('content');
        $filters = [
            'status' => (string) ($_GET['status'] ?? ''),
            'type' => (string) ($_GET['type'] ?? ''),
            'category_id' => (int) ($_GET['category_id'] ?? 0),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];
        $result = Post::adminPaginate($filters, 20, query_int('page'));
        $this->adminView('admin/posts/index', [
            'pageTitle' => 'Stories',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'filters' => $filters,
            'categories' => Category::all(),
            'counts' => Post::counts(),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('content');
        $this->form(null);
    }

    public function edit(int $id): void
    {
        Auth::requirePermission('content');
        $post = Post::findAdmin($id);
        if (!$post) {
            $this->notFound('That story does not exist.');
        }
        $this->form($post);
    }

    private function form(?array $post): void
    {
        $this->adminView('admin/posts/form', [
            'pageTitle' => $post ? 'Edit story' : 'New story',
            'post' => $post,
            'categories' => Category::all(),
            'authors' => User::authors(),
            'tagNames' => $post ? Post::tagNames((int) $post['id']) : '',
            'featuredMedia' => $post && $post['featured_media_id'] ? Media::find((int) $post['featured_media_id']) : null,
            'attachmentMedia' => $post && $post['attachment_media_id'] ? Media::find((int) $post['attachment_media_id']) : null,
        ]);
    }

    public function save(): void
    {
        $user = Auth::requirePermission('content');
        Csrf::require();

        $id = (int) input('id');
        $existing = $id ? Post::findAdmin($id) : null;
        if ($id && !$existing) {
            $this->notFound('That story does not exist.');
        }

        $title = input('title');
        $content = Sanitizer::clean((string) ($_POST['content'] ?? ''));
        $excerpt = input('excerpt');
        $status = input('status', 'draft');
        $publishedLocal = input('published_at');
        $publishedUtc = $publishedLocal !== '' ? local_datetime_to_utc($publishedLocal) : '';

        $errors = [];
        if (mb_strlen($title) < 3) {
            $errors[] = 'Add a headline (at least 3 characters).';
        }
        if (!in_array($status, ['draft', 'published', 'scheduled', 'archived'], true)) {
            $status = 'draft';
        }
        if ($status === 'scheduled') {
            if ($publishedUtc === '') {
                $errors[] = 'Choose a date and time for the scheduled story.';
            } elseif (strtotime($publishedUtc . ' UTC') <= time()) {
                $errors[] = 'A scheduled story must be set in the future.';
            }
        }
        if ($excerpt === '') {
            $excerpt = excerpt_text($content, 220);
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect($id ? '/admin/posts/' . $id . '/edit' : '/admin/posts/create');
        }

        try {
            $postId = Post::save([
                'title' => $title,
                'slug' => input('slug'),
                'excerpt' => $excerpt,
                'content' => $content,
                'content_type' => input('content_type', 'article'),
                'category_id' => (int) input('category_id') ?: null,
                'author_id' => (int) input('author_id') ?: (int) $user['id'],
                'featured_media_id' => (int) input('featured_media_id') ?: null,
                'attachment_media_id' => (int) input('attachment_media_id') ?: null,
                'status' => $status,
                'is_featured' => isset($_POST['is_featured']),
                'is_breaking' => isset($_POST['is_breaking']),
                'allow_comments' => isset($_POST['allow_comments']),
                'language' => input('language', 'en'),
                'source_name' => input('source_name'),
                'meta_title' => input('meta_title'),
                'meta_description' => input('meta_description'),
                'tags' => input('tags'),
                'published_at' => $publishedLocal,
            ], $id ?: null);
        } catch (\Throwable $e) {
            flash('error', 'Could not save the story: ' . $e->getMessage());
            redirect($id ? '/admin/posts/' . $id . '/edit' : '/admin/posts/create');
        }

        Audit::log($id ? 'post.update' : 'post.create', 'post', $postId, ['title' => $title, 'status' => $status]);
        flash('success', $id ? 'Story updated.' : 'Story created.');
        redirect('/admin/posts/' . $postId . '/edit');
    }

    public function quickStatus(int $id): void
    {
        Auth::requirePermission('content');
        Csrf::require();
        $post = Post::findAdmin($id);
        if (!$post) {
            $this->notFound();
        }
        $status = input('status');
        if (!in_array($status, ['draft', 'published', 'archived'], true)) {
            flash('error', 'Unknown status.');
            redirect('/admin/posts');
        }
        $updates = ['status = ?', 'updated_at = ?'];
        $params = [$status, now()];
        if ($status === 'published' && empty($post['published_at'])) {
            $updates[] = 'published_at = ?';
            $params[] = now();
        }
        $params[] = $id;
        \App\Core\Database::pdo()->prepare('UPDATE posts SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
        Audit::log('post.status', 'post', $id, ['status' => $status]);
        flash('success', 'Story marked as ' . $status . '.');
        back('/admin/posts');
    }

    public function delete(int $id): void
    {
        Auth::requirePermission('content');
        Csrf::require();
        $post = Post::findAdmin($id);
        if (!$post) {
            $this->notFound();
        }
        Post::delete($id);
        Audit::log('post.delete', 'post', $id, ['title' => $post['title']]);
        flash('success', 'Story deleted.');
        redirect('/admin/posts');
    }
}
