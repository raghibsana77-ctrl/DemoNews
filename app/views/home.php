<?php
/** @var array $hero */
$lead = $hero[0] ?? null;
$side = array_slice($hero, 1, 2);
$leadColor = $lead['category_color'] ?? '#9e1b32';
?>
<div class="container home-wrap">
    <?php if (setting('homepage_note')): ?>
        <div class="editor-note"><?= bp_icon('info') ?><span><?= e(setting('homepage_note')) ?></span></div>
    <?php endif; ?>

    <?php if (!$lead && !$topStories && !$videos && !$audio && !$photos): ?>
        <section class="section empty-state">
            <?= bp_icon('newspaper') ?>
            <h2>Your newsroom is ready.</h2>
            <p>Publish the first story from the admin panel and it will appear here, with sections, media and breaking news as you add them.</p>
            <a class="button button-primary" href="<?= e(url('admin/login')) ?>">Open the admin panel <?= bp_icon('arrow') ?></a>
        </section>
    <?php endif; ?>

    <?php if ($lead): ?>
        <section class="hero" aria-label="Top stories">
            <div class="hero-primary">
                <article class="hero-lead" style="--cat:<?= e($leadColor) ?>">
                    <a class="hero-lead-cover" href="<?= e(url('story/' . $lead['slug'])) ?>">
                        <?php \App\Core\View::partial('cover', ['post' => $lead, 'coverSize' => 'hero', 'coverEager' => true]); ?>
                    </a>
                    <div class="hero-lead-body">
                        <div class="card-kicker">
                            <span class="category-tag" style="--cat:<?= e($leadColor) ?>"><?= e($lead['category_name'] ?: 'Top story') ?></span>
                            <?php if ((int) $lead['is_breaking'] === 1): ?><span class="breaking-pill">Breaking</span><?php endif; ?>
                        </div>
                        <h1><a href="<?= e(url('story/' . $lead['slug'])) ?>"><?= e($lead['title']) ?></a></h1>
                        <?php if ($lead['excerpt']): ?><p><?= e(excerpt_text($lead['excerpt'], 190)) ?></p><?php endif; ?>
                        <div class="hero-meta">
                            <span><?= e($lead['author_name'] ?: 'Newsroom') ?></span>
                            <span class="dot-sep" aria-hidden="true"></span>
                            <time datetime="<?= e($lead['published_at']) ?>"><?= e(time_ago($lead['published_at'])) ?></time>
                            <span class="dot-sep" aria-hidden="true"></span>
                            <span><?= reading_time($lead['content']) ?> min read</span>
                        </div>
                    </div>
                </article>
            </div>

            <div class="hero-side">
                <?php foreach ($side as $post): ?>
                    <?php \App\Core\View::partial('post-card', ['post' => $post, 'variant' => 'side', 'showExcerpt' => false, 'titleTag' => 'h2']); ?>
                <?php endforeach; ?>
            </div>

            <aside class="hero-rail" aria-label="Latest updates">
                <div class="rail-head">
                    <span class="kicker">Live desk</span>
                    <h2>Latest updates</h2>
                </div>
                <ol class="rail-list">
                    <?php foreach ($rail as $post): ?>
                        <li>
                            <a href="<?= e(url('story/' . $post['slug'])) ?>">
                                <span class="rail-cat" style="--cat:<?= e($post['category_color'] ?: '#9e1b32') ?>"><?= e($post['category_name'] ?: 'News') ?></span>
                                <strong><?= e($post['title']) ?></strong>
                                <time datetime="<?= e($post['published_at']) ?>"><?= e(time_ago($post['published_at'])) ?></time>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <a class="rail-more" href="<?= e(url('search?q=India')) ?>">Explore the news desk <?= bp_icon('arrow') ?></a>
            </aside>
        </section>
    <?php endif; ?>

    <?php if ($topStories): ?>
        <section class="section top-stories">
            <?php \App\Core\View::partial('section-heading', ['title' => 'Top stories', 'label' => 'The newsroom picks', 'link' => url('category/india')]); ?>
            <div class="story-grid">
                <?php foreach ($topStories as $i => $post): ?>
                    <?php \App\Core\View::partial('post-card', ['post' => $post, 'variant' => $i === 0 ? 'feature' : 'default']); ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="section split-section">
        <div class="split-main">
            <?php \App\Core\View::partial('section-heading', ['title' => 'Watch', 'label' => 'Video reports', 'link' => url('videos')]); ?>
            <div class="video-grid">
                <?php if ($videos): ?>
                    <?php foreach ($videos as $post): ?>
                        <a class="video-card" href="<?= e(url('story/' . $post['slug'])) ?>">
                            <span class="video-cover">
                                <?php \App\Core\View::partial('cover', ['post' => $post, 'coverSize' => 'video']); ?>
                                <span class="play-large" aria-hidden="true"><?= bp_icon('play') ?></span>
                            </span>
                            <span class="video-info">
                                <span class="kicker"><?= e($post['category_name'] ?: 'Video') ?></span>
                                <strong><?= e($post['title']) ?></strong>
                                <small><?= e(time_ago($post['published_at'])) ?> · <?= reading_time($post['content']) ?> min watch</small>
                            </span>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-note">Video stories will appear here once you publish them from the admin panel.</p>
                <?php endif; ?>
            </div>
        </div>
        <aside class="split-aside">
            <div class="most-read">
                <span class="kicker">Most read</span>
                <h2>What India is reading</h2>
                <ol>
                    <?php foreach ($trending as $i => $post): ?>
                        <li>
                            <span class="rank"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <a href="<?= e(url('story/' . $post['slug'])) ?>">
                                <strong><?= e($post['title']) ?></strong>
                                <small><?= e($post['category_name'] ?: 'News') ?> · <?= e(time_ago($post['published_at'])) ?></small>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </aside>
    </section>

    <?php foreach ($categoryBlocks as $block): ?>
        <section class="section category-block">
            <?php \App\Core\View::partial('section-heading', [
                'title' => $block['category']['name'],
                'label' => $block['category']['description'] ?: 'From the section',
                'link' => url('category/' . $block['category']['slug']),
            ]); ?>
            <div class="category-layout">
                <?php $first = array_shift($block['posts']); ?>
                <?php if ($first): ?>
                    <?php \App\Core\View::partial('post-card', ['post' => $first, 'variant' => 'category-lead']); ?>
                <?php endif; ?>
                <div class="category-list">
                    <?php foreach ($block['posts'] as $post): ?>
                        <?php \App\Core\View::partial('post-card', ['post' => $post, 'variant' => 'compact', 'showCover' => false]); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endforeach; ?>

    <section class="section media-split">
        <div class="media-column">
            <?php \App\Core\View::partial('section-heading', ['title' => 'Listen', 'label' => 'Podcasts & audio', 'link' => url('podcasts')]); ?>
            <?php if ($audio): ?>
                <div class="audio-stack">
                    <?php foreach ($audio as $post): ?>
                        <a class="audio-card" href="<?= e(url('story/' . $post['slug'])) ?>">
                            <span class="audio-icon"><?= bp_icon('mic') ?></span>
                            <span>
                                <span class="kicker"><?= e($post['category_name'] ?: 'Podcast') ?></span>
                                <strong><?= e($post['title']) ?></strong>
                                <small><?= e(time_ago($post['published_at'])) ?></small>
                            </span>
                            <?= bp_icon('arrow') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Podcasts you publish will be collected here.</p>
            <?php endif; ?>
        </div>
        <div class="media-column epaper-promo">
            <span class="kicker">The daily</span>
            <h2>Read the e-paper</h2>
            <div class="epaper-stack" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
            <p>The full edition, page by page, on any screen. Download it for the commute or read it in the browser.</p>
            <?php if ($epaper): ?>
                <a class="button button-dark" href="<?= e(url('story/' . $epaper[0]['slug'])) ?>"><?= bp_icon('newspaper') ?> Open latest edition</a>
            <?php else: ?>
                <a class="button button-dark" href="<?= e(url('epaper')) ?>"><?= bp_icon('newspaper') ?> Browse e-papers</a>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($photos): ?>
        <section class="section photo-strip">
            <?php \App\Core\View::partial('section-heading', ['title' => 'In pictures', 'label' => 'Photo stories', 'link' => url('photos')]); ?>
            <div class="photo-grid">
                <?php foreach ($photos as $post): ?>
                    <a class="photo-card" href="<?= e(url('story/' . $post['slug'])) ?>">
                        <?php \App\Core\View::partial('cover', ['post' => $post, 'coverSize' => 'photo']); ?>
                        <span><span class="kicker"><?= e($post['category_name'] ?: 'Photo story') ?></span><strong><?= e($post['title']) ?></strong></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="newsletter-band">
        <div class="newsletter-copy">
            <span class="kicker">The morning brief</span>
            <h2>A calmer start to a noisy day.</h2>
            <p>Six stories, one email, every weekday morning. Reported by people who live here.</p>
        </div>
        <form action="<?= e(url('newsletter')) ?>" method="post" class="newsletter-form newsletter-form-large">
            <?= csrf_field() ?>
            <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
            <label class="sr-only" for="home-email">Email address</label>
            <input id="home-email" type="email" name="email" placeholder="Your email address" required>
            <button type="submit">Join the list <?= bp_icon('arrow') ?></button>
        </form>
        <span class="newsletter-note"><?= bp_icon('shield') ?> No spam. Unsubscribe in one click.</span>
    </section>

    <section class="section category-tiles">
        <span class="kicker">Explore</span>
        <h2>Across India</h2>
        <div class="tile-grid">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(url('category/' . $cat['slug'])) ?>" style="--cat:<?= e($cat['color']) ?>">
                    <span><?= e($cat['name']) ?></span>
                    <small><?= (int) ($cat['post_count'] ?? 0) ?> stories</small>
                    <?= bp_icon('arrow') ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>
