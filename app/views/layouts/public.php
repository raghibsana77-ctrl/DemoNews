<?php
$pageTitle = $pageTitle ?? site_name();
$metaDescription = $metaDescription ?? setting('description');
$canonical = $canonical ?? url(ltrim(\App\Core\Router::currentPath(), '/'));
$bodyClass = $bodyClass ?? '';
$ogImage = $ogImage ?? '';
$ogType = $ogType ?? 'website';
$noindex = $noindex ?? false;
$navCategories = $navCategories ?? [];
$footerPages = $footerPages ?? [];
$breakingTicker = $breakingTicker ?? [];
$orgJson = json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'NewsMediaOrganization',
    'name' => site_name(),
    'url' => url('/'),
    'description' => setting('description'),
    'email' => setting('contact_email'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <meta property="og:site_name" content="<?= e(site_name()) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <?php if ($ogImage): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <meta name="twitter:card" content="<?= $ogImage ? 'summary_large_image' : 'summary' ?>">
    <meta name="theme-color" content="#9e1b32">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="alternate" type="application/rss+xml" title="<?= e(site_name()) ?> RSS" href="<?= e(url('feed.xml')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
    <script type="application/ld+json" nonce="<?= e($viewNonce) ?>"><?= $orgJson ?></script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <span class="topbar-date"><?= e(format_date(now(), 'l, d F Y')) ?></span>
            <span class="topbar-sep" aria-hidden="true"></span>
            <span class="topbar-tagline"><?= e(site_tagline()) ?></span>
        </div>
        <div class="topbar-right">
            <a href="<?= e(url('epaper')) ?>">E-Paper</a>
            <a href="<?= e(url('podcasts')) ?>">Podcasts</a>
            <a href="<?= e(url('contact')) ?>">Contact</a>
            <button class="topbar-search" type="button" data-open-search aria-label="Search"><?= bp_icon('search') ?><span>Search</span></button>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container masthead">
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav" aria-label="Open menu">
            <?= bp_icon('menu') ?>
        </button>
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(site_name()) ?> home">
            <span class="brand-pulse" aria-hidden="true">
                <svg viewBox="0 0 42 42" role="img"><path d="M3 22h8l4-11 8 23 5-15 3 3h8" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="brand-name"><?= e(site_name()) ?></span>
        </a>
        <div class="masthead-side">
            <?php if (setting('ads_enabled') === '1'): ?>
                <div class="header-ad">
                    <span>Advertisement</span>
                    <strong><?= e(setting('ad_header') ?: 'Your brand here') ?></strong>
                </div>
            <?php else: ?>
                <div class="masthead-promise">
                    <span class="live-dot" aria-hidden="true"></span>
                    <div><strong>Independent. Indian. Always.</strong><small>Reporting that respects your time.</small></div>
                </div>
            <?php endif; ?>
            <button class="search-button" type="button" data-open-search aria-label="Search stories"><?= bp_icon('search') ?></button>
        </div>
    </div>

    <nav class="site-nav" id="site-nav" aria-label="Sections">
        <div class="container nav-inner">
            <a class="nav-home" href="<?= e(url('/')) ?>"><?= bp_icon('home') ?> Home</a>
            <?php foreach (array_slice($navCategories, 0, 7) as $cat): ?>
                <a href="<?= e(url('category/' . $cat['slug'])) ?>"><?= e($cat['name']) ?></a>
            <?php endforeach; ?>
            <span class="nav-spacer"></span>
            <a class="nav-media" href="<?= e(url('videos')) ?>"><?= bp_icon('play') ?> Watch</a>
            <a class="nav-media" href="<?= e(url('photos')) ?>"><?= bp_icon('image') ?> Photos</a>
            <a class="nav-media" href="<?= e(url('epaper')) ?>"><?= bp_icon('newspaper') ?> E-Paper</a>
        </div>
    </nav>

    <?php if (setting('breaking_enabled', '1') === '1' && $breakingTicker): ?>
        <div class="breaking-bar">
            <div class="container breaking-inner">
                <span class="breaking-label"><span class="live-dot" aria-hidden="true"></span> Breaking</span>
                <div class="ticker-window">
                    <div class="ticker-track">
                        <?php foreach ($breakingTicker as $b): ?>
                            <a href="<?= e(url('story/' . $b['slug'])) ?>"><span><?= e($b['category_name'] ?: 'News') ?></span><?= e($b['title']) ?></a>
                        <?php endforeach; ?>
                        <?php foreach ($breakingTicker as $b): ?>
                            <a href="<?= e(url('story/' . $b['slug'])) ?>" aria-hidden="true" tabindex="-1"><span><?= e($b['category_name'] ?: 'News') ?></span><?= e($b['title']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</header>

<div class="search-drawer" id="searchDrawer" hidden>
    <div class="search-drawer-panel" role="dialog" aria-modal="true" aria-label="Search">
        <button class="search-close" type="button" data-close-search aria-label="Close search"><?= bp_icon('close') ?></button>
        <span class="kicker">Find a story</span>
        <h2>What are you looking for?</h2>
        <form class="search-form" action="<?= e(url('search')) ?>" method="get" role="search">
            <label class="sr-only" for="drawer-search">Search</label>
            <input id="drawer-search" type="search" name="q" placeholder="Search headlines, topics, people…" autocomplete="off" required>
            <button type="submit"><?= bp_icon('search') ?> Search</button>
        </form>
        <div class="search-suggestions">
            <span>Try:</span>
            <a href="<?= e(url('search?q=India')) ?>">India</a>
            <a href="<?= e(url('search?q=Economy')) ?>">Economy</a>
            <a href="<?= e(url('search?q=Cricket')) ?>">Cricket</a>
            <a href="<?= e(url('search?q=Technology')) ?>">Technology</a>
        </div>
    </div>
</div>

<?php if ($flashes): ?>
    <div class="container flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <?= bp_icon($flash['type'] === 'error' ? 'alert' : ($flash['type'] === 'success' ? 'check' : 'info')) ?>
                <span><?= e($flash['message']) ?></span>
                <button type="button" data-dismiss aria-label="Dismiss"><?= bp_icon('close') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-top">
        <div class="footer-brand">
            <a class="brand brand-footer" href="<?= e(url('/')) ?>">
                <span class="brand-pulse" aria-hidden="true">
                    <svg viewBox="0 0 42 42" role="img"><path d="M3 22h8l4-11 8 23 5-15 3 3h8" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span class="brand-name"><?= e(site_name()) ?></span>
            </a>
            <p><?= e(setting('footer_text')) ?></p>
            <div class="footer-social">
                <?php foreach (['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'telegram' => 'Telegram'] as $key => $label): ?>
                    <?php if (setting($key)): ?>
                        <a href="<?= e(setting($key)) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>"><?= bp_icon($key === 'x' ? 'x' : $key) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="footer-links">
            <h3>Sections</h3>
            <?php foreach (array_slice($navCategories, 0, 6) as $cat): ?>
                <a href="<?= e(url('category/' . $cat['slug'])) ?>"><?= e($cat['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="footer-links">
            <h3>The Newsroom</h3>
            <?php foreach ($footerPages as $fpage): ?>
                <a href="<?= e(url('page/' . $fpage['slug'])) ?>"><?= e($fpage['title']) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('contact')) ?>">Contact</a>
            <a href="<?= e(url('feed.xml')) ?>">RSS feed</a>
        </div>
        <div class="footer-newsletter">
            <h3> Morning briefing</h3>
            <p>The stories that matter, in your inbox before the day gets loud.</p>
            <form action="<?= e(url('newsletter')) ?>" method="post" class="newsletter-form">
                <?= csrf_field() ?>
                <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                <label class="sr-only" for="footer-email">Email address</label>
                <input id="footer-email" type="email" name="email" placeholder="you@example.com" required>
                <button type="submit">Subscribe <?= bp_icon('arrow') ?></button>
            </form>
            <small>No spam. Unsubscribe anytime.</small>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© <?= e(date('Y')) ?> <?= e(site_name()) ?>. All rights reserved.</p>
        <div>
            <a href="<?= e(url('privacy')) ?>">Privacy</a>
            <a href="<?= e(url('terms')) ?>">Terms</a>
            <a href="<?= e(url('admin/login')) ?>">Staff login</a>
        </div>
    </div>
</footer>

<button class="back-to-top" type="button" data-back-to-top aria-label="Back to top"><?= bp_icon('arrow') ?></button>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
