<?php
/** @var array $post */
$postUrl = url('story/' . $post['slug']);
$catColor = $post['category_color'] ?: '#9e1b32';
$isVideo = $post['content_type'] === 'video';
$isAudio = $post['content_type'] === 'audio';
$isPdf = $post['content_type'] === 'pdf';
$featuredUrl = $post['featured_media_id'] ? media_url((int) $post['featured_media_id']) : '';
$attachmentUrl = $post['attachment_media_id'] ? media_url((int) $post['attachment_media_id']) : '';
$articleJson = json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $post['title'],
    'description' => $metaDescription,
    'datePublished' => date('c', strtotime($post['published_at'] . ' UTC')),
    'dateModified' => date('c', strtotime($post['updated_at'] . ' UTC')),
    'mainEntityOfPage' => $postUrl,
    'author' => ['@type' => 'Person', 'name' => $post['author_name'] ?: 'Newsroom'],
    'publisher' => ['@type' => 'Organization', 'name' => site_name()],
    'articleSection' => $post['category_name'] ?: 'News',
    'inLanguage' => $post['language'] === 'hi' ? 'hi-IN' : 'en-IN',
    'image' => $featuredUrl ?: null,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div class="story-wrap container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?= e(url('/')) ?>">Home</a>
        <?= bp_icon('arrow') ?>
        <?php if ($post['category_slug']): ?>
            <a href="<?= e(url('category/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
            <?= bp_icon('arrow') ?>
        <?php endif; ?>
        <span><?= e(excerpt_text($post['title'], 52)) ?></span>
    </nav>

    <div class="story-layout">
        <article class="story-article">
            <header class="story-header" style="--cat:<?= e($catColor) ?>">
                <div class="story-kicker">
                    <a class="category-tag" href="<?= e(url('category/' . ($post['category_slug'] ?? ''))) ?>"><?= e($post['category_name'] ?: 'News') ?></a>
                    <span class="story-type"><?= e(content_type_label($post['content_type'])) ?></span>
                    <?php if ((int) $post['is_breaking'] === 1): ?><span class="breaking-pill">Breaking</span><?php endif; ?>
                </div>
                <h1><?= e($post['title']) ?></h1>
                <?php if ($post['excerpt']): ?><p class="story-standfirst"><?= e($post['excerpt']) ?></p><?php endif; ?>
                <div class="story-byline">
                    <div class="byline-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($post['author_name'] ?: 'N', 0, 1))) ?></div>
                    <div>
                        <span>By <a href="<?= e(url('author/' . ($post['author_id'] ?? 0))) ?>"><?= e($post['author_name'] ?: 'Newsroom') ?></a></span>
                        <small>
                            <time datetime="<?= e($post['published_at']) ?>"><?= e(format_date($post['published_at'], 'd M Y, h:i A')) ?> <?= e(setting('timezone_label', 'IST')) ?></time>
                            <span class="dot-sep" aria-hidden="true"></span> <?= (int) $readingTime ?> min read
                        </small>
                    </div>
                </div>
                <?php if (setting('ads_enabled') === '1'): ?>
                    <div class="story-ad"><span>Advertisement</span><strong><?= e(setting('ad_header') ?: 'Your brand here') ?></strong></div>
                <?php endif; ?>
            </header>

            <?php if ($isVideo && $featuredUrl && ($post['cover_kind'] ?? '') === 'video'): ?>
                <figure class="story-video">
                    <video controls preload="metadata" playsinline src="<?= e($featuredUrl) ?>">
                        Your browser does not support HTML video. <a href="<?= e($featuredUrl) ?>">Download the video</a>.
                    </video>
                    <?php if ($post['cover_alt'] || $post['cover_name']): ?><figcaption><?= e($post['cover_alt'] ?: $post['cover_name']) ?></figcaption><?php endif; ?>
                </figure>
            <?php elseif ($featuredUrl && ($post['cover_kind'] ?? '') === 'image'): ?>
                <figure class="story-hero-image">
                    <img src="<?= e($featuredUrl) ?>" alt="<?= e($post['cover_alt'] ?: $post['title']) ?>" fetchpriority="high" decoding="async">
                    <?php if ($post['cover_alt'] || $post['cover_name']): ?><figcaption><?= e($post['cover_alt'] ?: $post['cover_name']) ?></figcaption><?php endif; ?>
                </figure>
            <?php elseif ($featuredUrl && ($post['cover_kind'] ?? '') === 'video'): ?>
                <figure class="story-hero-image">
                    <video controls preload="metadata" playsinline src="<?= e($featuredUrl) ?>"></video>
                </figure>
            <?php endif; ?>

            <?php if ($isAudio && $featuredUrl && ($post['cover_kind'] ?? '') === 'audio'): ?>
                <div class="audio-player">
                    <span class="audio-player-icon"><?= bp_icon('mic') ?></span>
                    <div>
                        <span class="kicker">Listen to this story</span>
                        <audio controls preload="metadata" src="<?= e($featuredUrl) ?>"></audio>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isPdf && $attachmentUrl): ?>
                <div class="epaper-viewer">
                    <div class="epaper-toolbar">
                        <span><?= bp_icon('newspaper') ?> Digital edition</span>
                        <a href="<?= e($attachmentUrl) ?>" target="_blank" rel="noopener"><?= bp_icon('download') ?> Open / download PDF</a>
                    </div>
                    <iframe src="<?= e($attachmentUrl) ?>" title="E-paper PDF" loading="lazy"></iframe>
                </div>
            <?php endif; ?>

            <?php \App\Core\View::partial('share', ['post' => $post]); ?>

            <div class="article-body">
                <?= $post['content'] ?>
                <?php if ($isVideo && !($featuredUrl && ($post['cover_kind'] ?? '') === 'video')): ?>
                    <div class="inline-note"><?= bp_icon('video') ?><span>This is a video story. Attach an MP4 or WebM file from the story editor to show the player here.</span></div>
                <?php endif; ?>
                <?php if ($isAudio && !($featuredUrl && ($post['cover_kind'] ?? '') === 'audio')): ?>
                    <div class="inline-note"><?= bp_icon('mic') ?><span>Attach an MP3 or WAV file from the story editor to enable the audio player.</span></div>
                <?php endif; ?>
                <?php if ($isPdf && !$attachmentUrl): ?>
                    <div class="inline-note"><?= bp_icon('newspaper') ?><span>Attach a PDF edition from the story editor to open the e-paper viewer.</span></div>
                <?php endif; ?>
            </div>

            <?php if ($post['source_name']): ?>
                <p class="story-source">With inputs from <?= e($post['source_name']) ?>.</p>
            <?php endif; ?>

            <?php if ($tags): ?>
                <div class="story-tags">
                    <span>Topics</span>
                    <?php foreach ($tags as $tag): ?>
                        <a href="<?= e(url('tag/' . $tag['slug'])) ?>">#<?= e($tag['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="author-card">
                <div class="author-avatar"><?= e(mb_strtoupper(mb_substr($post['author_name'] ?: 'N', 0, 1))) ?></div>
                <div>
                    <span class="kicker">Reported by</span>
                    <h3><a href="<?= e(url('author/' . ($post['author_id'] ?? 0))) ?>"><?= e($post['author_name'] ?: 'The newsroom') ?></a></h3>
                    <p><?= e($post['author_bio'] ?: 'Journalist at ' . site_name() . '.') ?></p>
                </div>
            </div>

            <nav class="story-nav" aria-label="More stories">
                <?php if ($previous): ?>
                    <a href="<?= e(url('story/' . $previous['slug'])) ?>"><span><?= bp_icon('back') ?> Previous</span><strong><?= e($previous['title']) ?></strong></a>
                <?php endif; ?>
                <?php if ($next): ?>
                    <a class="next" href="<?= e(url('story/' . $next['slug'])) ?>"><span>Next <?= bp_icon('arrow') ?></span><strong><?= e($next['title']) ?></strong></a>
                <?php endif; ?>
            </nav>

            <section class="comments-section" id="comments">
                <div class="comments-head">
                    <div>
                        <span class="kicker">The conversation</span>
                        <h2>Comments <span class="count-badge"><?= count($comments) ?></span></h2>
                    </div>
                </div>

                <?php if ($commentsEnabled): ?>
                    <form class="comment-form" method="post" action="<?= e(url('comments')) ?>" id="commentForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                        <input type="hidden" name="parent_id" id="commentParent" value="">
                        <div class="reply-indicator" id="replyIndicator" hidden>
                            Replying to <strong id="replyName"></strong>
                            <button type="button" data-cancel-reply>Cancel</button>
                        </div>
                        <div class="form-row two">
                            <label>Your name<input type="text" name="name" maxlength="120" required autocomplete="name"></label>
                            <label>Email <small>(never published)</small><input type="email" name="email" maxlength="190" required autocomplete="email"></label>
                        </div>
                        <label>Comment<textarea name="body" maxlength="3000" rows="4" required placeholder="Add to the conversation…"></textarea></label>
                        <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                        <div class="form-foot">
                            <small><?= bp_icon('shield') ?> Comments are moderated. Be thoughtful.</small>
                            <button class="button button-primary" type="submit">Post comment <?= bp_icon('arrow') ?></button>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="empty-note">Comments are closed for this story.</p>
                <?php endif; ?>

                <div class="comment-list">
                    <?php if ($comments): ?>
                        <?php foreach ($comments as $comment): ?>
                            <?php \App\Core\View::partial('comment', ['comment' => $comment]); ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-note">No comments yet. Start the conversation.</p>
                    <?php endif; ?>
                </div>
            </section>
        </article>

        <aside class="story-sidebar">
            <div class="sidebar-block sidebar-brief">
                <span class="kicker">Morning brief</span>
                <h3>One email. The whole day.</h3>
                <p>Get the stories that matter, before the noise.</p>
                <form action="<?= e(url('newsletter')) ?>" method="post" class="newsletter-form compact">
                    <?= csrf_field() ?>
                    <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <label class="sr-only" for="side-email">Email</label>
                    <input id="side-email" type="email" name="email" placeholder="you@example.com" required>
                    <button type="submit">Join <?= bp_icon('arrow') ?></button>
                </form>
            </div>

            <div class="sidebar-block">
                <div class="sidebar-head"><span class="kicker">Trending</span><h3>Most read</h3></div>
                <ol class="sidebar-list">
                    <?php foreach (\App\Models\Post::trending(5) as $i => $trend): ?>
                        <li>
                            <span class="rank"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <a href="<?= e(url('story/' . $trend['slug'])) ?>"><strong><?= e($trend['title']) ?></strong><small><?= e($trend['category_name'] ?: 'News') ?></small></a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <div class="sidebar-block sidebar-epaper">
                <span class="kicker">The daily</span>
                <h3>Read the e-paper</h3>
                <div class="epaper-mini" aria-hidden="true"><span></span><span></span></div>
                <a class="button button-dark button-block" href="<?= e(url('epaper')) ?>"><?= bp_icon('newspaper') ?> Browse editions</a>
            </div>
        </aside>
    </div>

    <?php if ($related): ?>
        <section class="section related-section">
            <?php \App\Core\View::partial('section-heading', ['title' => 'Read next', 'label' => 'More from the newsroom']); ?>
            <div class="story-grid three">
                <?php foreach ($related as $item): ?>
                    <?php \App\Core\View::partial('post-card', ['post' => $item]); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
<script type="application/ld+json" nonce="<?= e($viewNonce) ?>"><?= $articleJson ?></script>
