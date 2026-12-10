<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;

final class FeedController extends BaseController
{
    public function feed(): void
    {
        $posts = \App\Models\Post::latest(30);
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        ?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title><?= e(site_name()) ?></title>
    <link><?= e(url('/')) ?></link>
    <description><?= e(setting('description')) ?></description>
    <language>en-in</language>
    <lastBuildDate><?= e(gmdate(DATE_RSS)) ?></lastBuildDate>
    <atom:link href="<?= e(url('feed.xml')) ?>" rel="self" type="application/rss+xml" />
<?php foreach ($posts as $post): ?>
    <item>
        <title><?= e($post['title']) ?></title>
        <link><?= e(url('story/' . $post['slug'])) ?></link>
        <guid isPermaLink="true"><?= e(url('story/' . $post['slug'])) ?></guid>
        <description><?= e($post['excerpt'] ?: excerpt_text($post['content'], 300)) ?></description>
        <pubDate><?= e(gmdate(DATE_RSS, strtotime($post['published_at'] . ' UTC'))) ?></pubDate>
        <category><?= e($post['category_name'] ?? 'News') ?></category>
    </item>
<?php endforeach; ?>
</channel>
</rss>
        <?php
    }

    public function sitemap(): void
    {
        $pdo = Database::pdo();
        $posts = $pdo->query(
            "SELECT slug, updated_at FROM posts WHERE status IN ('published','scheduled') AND published_at <= " . $pdo->quote(now()) . " ORDER BY updated_at DESC LIMIT 5000"
        )->fetchAll();
        $categories = $pdo->query('SELECT slug FROM categories ORDER BY name')->fetchAll();
        $pages = $pdo->query("SELECT slug, updated_at FROM pages WHERE status = 'published' ORDER BY title")->fetchAll();

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc><?= e(url('/')) ?></loc><changefreq>hourly</changefreq><priority>1.0</priority></url>
<?php foreach ($categories as $category): ?>
    <url><loc><?= e(url('category/' . $category['slug'])) ?></loc><changefreq>daily</changefreq><priority>0.8</priority></url>
<?php endforeach; ?>
<?php foreach ($posts as $post): ?>
    <url>
        <loc><?= e(url('story/' . $post['slug'])) ?></loc>
        <lastmod><?= e(date('c', strtotime($post['updated_at'] . ' UTC'))) ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($pages as $page): ?>
    <url>
        <loc><?= e(url('page/' . $page['slug'])) ?></loc>
        <lastmod><?= e(date('c', strtotime($page['updated_at'] . ' UTC'))) ?></lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.4</priority>
    </url>
<?php endforeach; ?>
</urlset>
        <?php
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /setup\n";
        echo "Disallow: /search\n";
        echo "\nSitemap: " . url('sitemap.xml') . "\n";
    }
}
