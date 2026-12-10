<?php
/** @var array $post */
$variant = $variant ?? 'default';
$showExcerpt = $showExcerpt ?? true;
$showCover = $showCover ?? true;
$titleTag = $titleTag ?? 'h3';
$coverSize = $variant === 'lead' ? 'lead' : ($variant === 'compact' ? 'compact' : 'card');
$catColor = $post['category_color'] ?? '#9e1b32';
?>
<article class="post-card card-<?= e($variant) ?>" style="--cat:<?= e($catColor) ?>">
    <?php if ($showCover): ?>
        <a class="card-cover-link" href="<?= e(url('story/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
            <?php \App\Core\View::partial('cover', ['post' => $post, 'coverSize' => $coverSize, 'coverEager' => $variant === 'lead']); ?>
        </a>
    <?php endif; ?>
    <div class="card-body">
        <div class="card-kicker">
            <a class="category-tag" href="<?= e(url('category/' . ($post['category_slug'] ?? ''))) ?>" style="--cat:<?= e($catColor) ?>"><?= e($post['category_name'] ?: 'News') ?></a>
            <span class="dot-sep" aria-hidden="true"></span>
            <time datetime="<?= e($post['published_at']) ?>"><?= e(time_ago($post['published_at'])) ?></time>
        </div>
        <<?= $titleTag ?> class="card-title">
            <a href="<?= e(url('story/' . $post['slug'])) ?>"><?= e($post['title']) ?></a>
        </<?= $titleTag ?>>
        <?php if ($showExcerpt && !empty($post['excerpt'])): ?>
            <p class="card-excerpt"><?= e(excerpt_text($post['excerpt'], $variant === 'lead' ? 210 : 135)) ?></p>
        <?php endif; ?>
        <div class="card-foot">
            <span><?= e($post['author_name'] ?: 'Newsroom') ?></span>
            <span class="dot-sep" aria-hidden="true"></span>
            <span><?= reading_time($post['content'] ?? '') ?> min read</span>
        </div>
    </div>
</article>
