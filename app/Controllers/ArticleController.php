<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;

final class ArticleController extends BaseController
{
    public function show(string $slug): void
    {
        $post = Post::findPublishedBySlug($slug);
        if (!$post) {
            $this->notFound('That story is not available.');
        }

        Post::incrementViews((int) $post['id']);
        $tags = Post::tags((int) $post['id']);
        $comments = Comment::approvedTree((int) $post['id']);
        $related = Post::related($post, 3);
        $previous = Post::previous($post);
        $next = Post::next($post);
        $canonical = url('story/' . $post['slug']);

        $meta = $post['meta_description'] ?: excerpt_text($post['excerpt'] ?: $post['content'], 160);
        $ogImage = $post['cover_path'] ? media_url($post['featured_media_id']) : '';

        $this->view('article', [
            'pageTitle' => ($post['meta_title'] ?: $post['title']) . ' — ' . site_name(),
            'metaDescription' => $meta,
            'canonical' => $canonical,
            'ogImage' => $ogImage,
            'ogType' => 'article',
            'publishedTime' => $post['published_at'],
            'bodyClass' => 'story-page',
            'post' => $post,
            'tags' => $tags,
            'comments' => $comments,
            'related' => $related,
            'previous' => $previous,
            'next' => $next,
            'readingTime' => reading_time($post['content']),
            'commentsEnabled' => setting('comments_enabled', '1') === '1' && (int) $post['allow_comments'] === 1,
        ]);
    }

    public function category(string $slug): void
    {
        $category = Category::findBySlug($slug);
        if (!$category) {
            $this->notFound('That section does not exist.');
        }
        $page = query_int('page');
        $result = Post::paginate(['category_id' => (int) $category['id']], 12, $page);

        $this->view('archive', [
            'pageTitle' => $category['name'] . ' News — ' . site_name(),
            'metaDescription' => $category['description'] ?: ('Latest ' . $category['name'] . ' news and analysis from ' . site_name() . '.'),
            'canonical' => url('category/' . $category['slug']),
            'bodyClass' => 'archive-page',
            'heading' => $category['name'],
            'kicker' => 'Section',
            'description' => $category['description'],
            'accent' => $category['color'],
            'items' => $result['items'],
            'pager' => $result['pager'],
            'query' => ['category' => $category['slug']],
        ]);
    }

    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $q = mb_substr($q, 0, 100);
        $result = Post::paginate(['q' => $q], 12, query_int('page'));

        $this->view('archive', [
            'pageTitle' => ($q !== '' ? 'Search: ' . $q : 'Search') . ' — ' . site_name(),
            'metaDescription' => 'Search news stories from ' . site_name() . '.',
            'canonical' => url('search') . ($q !== '' ? '?q=' . rawurlencode($q) : ''),
            'noindex' => true,
            'bodyClass' => 'archive-page search-page',
            'heading' => $q !== '' ? 'Search results' : 'Search the newsroom',
            'kicker' => $q !== '' ? 'Search' : 'Find a story',
            'description' => $q !== '' ? 'Results for “' . $q . '”' : 'Use the search box to find stories, videos, podcasts and e-papers.',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'query' => ['q' => $q],
            'searchTerm' => $q,
        ]);
    }

    public function tag(string $slug): void
    {
        $stmt = \App\Core\Database::pdo()->prepare('SELECT * FROM tags WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $tag = $stmt->fetch();
        if (!$tag) {
            $this->notFound('That topic does not exist.');
        }
        $result = Post::paginate(['tag' => $tag['slug']], 12, query_int('page'));
        $this->view('archive', [
            'pageTitle' => '#' . $tag['name'] . ' — ' . site_name(),
            'metaDescription' => 'Stories tagged ' . $tag['name'] . '.',
            'canonical' => url('tag/' . $tag['slug']),
            'bodyClass' => 'archive-page',
            'heading' => '#' . $tag['name'],
            'kicker' => 'Topic',
            'description' => 'Every story tagged with this topic.',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'query' => ['tag' => $tag['slug']],
        ]);
    }

    public function archive(string $type): void
    {        $allowed = [
            'videos' => ['type' => 'video', 'heading' => 'Watch', 'kicker' => 'Video reports', 'description' => 'Ground reports, explainers and interviews in video.'],
            'photos' => ['type' => 'photo', 'heading' => 'In Pictures', 'kicker' => 'Photo stories', 'description' => 'India, frame by frame.'],
            'podcasts' => ['type' => 'audio', 'heading' => 'Listen', 'kicker' => 'Podcasts & audio', 'description' => 'Conversations, daily briefings and voices from the field.'],
            'epaper' => ['type' => 'pdf', 'heading' => 'E-Paper', 'kicker' => 'Digital editions', 'description' => 'Read today’s edition and browse the archive.'],
        ];
        if (!isset($allowed[$type])) {
            $this->notFound();
        }
        $config = $allowed[$type];
        $result = Post::paginate(['type' => $config['type']], 12, query_int('page'));
        $this->view('archive', [
            'pageTitle' => $config['heading'] . ' — ' . site_name(),
            'metaDescription' => $config['description'],
            'canonical' => url($type),
            'bodyClass' => 'archive-page media-archive',
            'heading' => $config['heading'],
            'kicker' => $config['kicker'],
            'description' => $config['description'],
            'items' => $result['items'],
            'pager' => $result['pager'],
            'archiveType' => $config['type'],
            'query' => [],
        ]);
    }

    public function videos(): void
    {
        $this->archive('videos');
    }

    public function photos(): void
    {
        $this->archive('photos');
    }

    public function podcasts(): void
    {
        $this->archive('podcasts');
    }

    public function epaper(): void
    {
        $this->archive('epaper');
    }

    public function author(int $id): void
    {
        $author = User::publicProfile($id);
        if (!$author) {
            $this->notFound('That author could not be found.');
        }
        $result = Post::paginate(['author_id' => $id], 12, query_int('page'));
        $this->view('archive', [
            'pageTitle' => $author['name'] . ' — ' . site_name(),
            'metaDescription' => $author['bio'] ?: ('Stories by ' . $author['name'] . '.'),
            'canonical' => url('author/' . $id),
            'bodyClass' => 'archive-page author-page',
            'heading' => $author['name'],
            'kicker' => 'Journalist',
            'description' => $author['bio'] ?: 'Stories by ' . $author['name'] . '.',
            'items' => $result['items'],
            'pager' => $result['pager'],
            'author' => $author,
            'query' => [],
        ]);
    }

    public function page(string $slug): void
    {
        $page = Page::findPublishedBySlug($slug);
        if (!$page) {
            $this->notFound();
        }
        $this->view('page', [
            'pageTitle' => $page['title'] . ' — ' . site_name(),
            'metaDescription' => $page['meta_description'] ?: excerpt_text($page['content'], 160),
            'canonical' => url('page/' . $page['slug']),
            'bodyClass' => 'static-page',
            'page' => $page,
        ]);
    }

    public function about(): void
    {
        $this->page('about');
    }

    public function privacy(): void
    {
        $this->page('privacy');
    }

    public function terms(): void
    {
        $this->page('terms');
    }
}
