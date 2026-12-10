<?php
$accent = $accent ?? '#9e1b32';
$archiveType = $archiveType ?? null;
$searchTerm = $searchTerm ?? '';
$description = $description ?? '';
$kicker = $kicker ?? 'The newsroom';
$author = $author ?? null;
?>
<div class="archive-head" style="--cat:<?= e($accent) ?>">
    <div class="container archive-head-inner">
        <div>
            <span class="kicker"><?= e($kicker) ?></span>
            <h1><?= e($heading) ?></h1>
            <?php if ($description): ?><p><?= e($description) ?></p><?php endif; ?>
        </div>
        <?php if ($author): ?>
            <div class="archive-author">
                <div class="author-avatar large"><?= e(mb_strtoupper(mb_substr($author['name'], 0, 1))) ?></div>
                <span><?= e(\App\Core\Auth::roleLabel($author['role'])) ?> · <?= (int) $pager['total'] ?> stories</span>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="container archive-wrap">
    <?php if ($archiveType): ?>
        <nav class="media-tabs" aria-label="Media types">
            <?php foreach (['videos' => 'Videos', 'photos' => 'Photos', 'podcasts' => 'Podcasts', 'epaper' => 'E-Paper'] as $slug => $label): ?>
                <a href="<?= e(url($slug)) ?>" class="<?= $archiveType === ['videos' => 'video', 'photos' => 'photo', 'podcasts' => 'audio', 'epaper' => 'pdf'][$slug] ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if (str_contains(\App\Core\Router::currentPath(), 'search')): ?>
        <form class="archive-search" action="<?= e(url('search')) ?>" method="get">
            <label class="sr-only" for="archive-q">Search</label>
            <input id="archive-q" type="search" name="q" value="<?= e($searchTerm) ?>" placeholder="Search the newsroom…" required>
            <button type="submit"><?= bp_icon('search') ?> Search</button>
        </form>
    <?php endif; ?>

    <div class="archive-grid-layout">
        <div class="archive-main">
            <?php if ($items): ?>
                <div class="story-grid archive-grid">
                    <?php foreach ($items as $post): ?>
                        <?php \App\Core\View::partial('post-card', ['post' => $post, 'variant' => 'archive']); ?>
                    <?php endforeach; ?>
                </div>
                <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => $query ?? []]); ?>
            <?php else: ?>
                <div class="empty-state">
                    <?= bp_icon('search') ?>
                    <h2>Nothing here yet</h2>
                    <?php if ($searchTerm): ?>
                        <p>No stories matched “<?= e($searchTerm) ?>”. Try a shorter phrase or a different spelling.</p>
                        <a class="button button-primary" href="<?= e(url('search')) ?>">Try another search</a>
                    <?php else: ?>
                        <p>Stories will appear here once they are published. The newsroom is probably working on something good.</p>
                        <a class="button button-primary" href="<?= e(url('/')) ?>">Back to the front page</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <aside class="archive-sidebar">
            <div class="sidebar-block">
                <div class="sidebar-head"><span class="kicker">Most read</span><h3>Trending now</h3></div>
                <ol class="sidebar-list">
                    <?php foreach (\App\Models\Post::trending(5) as $i => $trend): ?>
                        <li>
                            <span class="rank"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <a href="<?= e(url('story/' . $trend['slug'])) ?>"><strong><?= e($trend['title']) ?></strong><small><?= e($trend['category_name'] ?: 'News') ?></small></a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <div class="sidebar-block sidebar-brief">
                <span class="kicker">Newsletter</span>
                <h3>The morning brief</h3>
                <p>A calm summary of a busy country, every weekday.</p>
                <form action="<?= e(url('newsletter')) ?>" method="post" class="newsletter-form compact">
                    <?= csrf_field() ?>
                    <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <label class="sr-only" for="archive-email">Email</label>
                    <input id="archive-email" type="email" name="email" placeholder="you@example.com" required>
                    <button type="submit">Join <?= bp_icon('arrow') ?></button>
                </form>
            </div>
        </aside>
    </div>
</div>
