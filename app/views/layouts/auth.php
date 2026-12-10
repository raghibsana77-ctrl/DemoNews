<?php
$pageTitle = $pageTitle ?? site_name();
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#14181f">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
</head>
<body class="auth-body <?= e($bodyClass) ?>">
<div class="auth-shell">
    <aside class="auth-brand-panel">
        <a class="brand brand-auth" href="<?= e(url('/')) ?>">
            <span class="brand-pulse" aria-hidden="true">
                <svg viewBox="0 0 42 42" role="img"><path d="M3 22h8l4-11 8 23 5-15 3 3h8" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="brand-name"><?= e(site_name()) ?></span>
        </a>
        <div class="auth-brand-copy">
            <span class="kicker">The newsroom</span>
            <h1>Journalism deserves a quiet, powerful tool.</h1>
            <p>Publish stories, video, audio and editions from one secure dashboard. Built for Indian newsrooms.</p>
        </div>
        <div class="auth-brand-foot">
            <span class="live-dot"></span>
            <span>Independent. Indian. Always.</span>
        </div>
    </aside>
    <main class="auth-form-panel">
        <div class="auth-form-wrap">
            <?php if ($flashes): ?>
                <div class="flash-stack">
                    <?php foreach ($flashes as $flash): ?>
                        <div class="flash flash-<?= e($flash['type']) ?>">
                            <?= bp_icon($flash['type'] === 'error' ? 'alert' : 'info') ?>
                            <span><?= e($flash['message']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?= $content ?>
            <p class="auth-back"><a href="<?= e(url('/')) ?>"><?= bp_icon('back') ?> Back to the website</a></p>
        </div>
    </main>
</div>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
