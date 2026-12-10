<?php
$adminUser = $adminUser ?? \App\Core\Auth::user();
$adminPath = $adminPath ?? \App\Core\Router::currentPath();
$pendingCommentCount = $pendingCommentCount ?? 0;
$newMessageCount = $newMessageCount ?? 0;
$pageTitle = $pageTitle ?? 'Admin';
$active = static fn (string $prefix): string => str_starts_with($adminPath, $prefix) ? 'active' : '';
$role = $adminUser['role'] ?? 'editor';
?>
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e(site_name()) ?> Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#14181f">
    <link rel="icon" href="<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="admin-brand" href="<?= e(url('admin')) ?>">
            <span class="brand-pulse" aria-hidden="true">
                <svg viewBox="0 0 42 42" role="img"><path d="M3 22h8l4-11 8 23 5-15 3 3h8" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span><strong><?= e(site_name()) ?></strong><small>Newsroom OS</small></span>
        </a>

        <nav class="admin-nav" aria-label="Admin navigation">
            <span class="nav-label">Newsroom</span>
            <a class="<?= $adminPath === '/admin' ? 'active' : '' ?>" href="<?= e(url('admin')) ?>"><?= bp_icon('grid') ?> Dashboard</a>
            <a class="<?= $active('/admin/posts') ?>" href="<?= e(url('admin/posts')) ?>"><?= bp_icon('newspaper') ?> Stories</a>
            <a class="nav-create" href="<?= e(url('admin/posts/create')) ?>"><?= bp_icon('plus') ?> New story</a>
            <a class="<?= $active('/admin/categories') ?>" href="<?= e(url('admin/categories')) ?>"><?= bp_icon('folder') ?> Sections</a>
            <a class="<?= $active('/admin/media') ?>" href="<?= e(url('admin/media')) ?>"><?= bp_icon('image') ?> Media library</a>

            <span class="nav-label">Community</span>
            <a class="<?= $active('/admin/comments') ?>" href="<?= e(url('admin/comments')) ?>"><?= bp_icon('message') ?> Comments <?php if ($pendingCommentCount): ?><span class="nav-badge"><?= (int) $pendingCommentCount ?></span><?php endif; ?></a>
            <a class="<?= $active('/admin/messages') ?>" href="<?= e(url('admin/messages')) ?>"><?= bp_icon('mail') ?> Inbox <?php if ($newMessageCount): ?><span class="nav-badge"><?= (int) $newMessageCount ?></span><?php endif; ?></a>
            <a class="<?= $active('/admin/subscribers') ?>" href="<?= e(url('admin/subscribers')) ?>"><?= bp_icon('users') ?> Newsletter</a>

            <span class="nav-label">Website</span>
            <a class="<?= $active('/admin/pages') ?>" href="<?= e(url('admin/pages')) ?>"><?= bp_icon('file') ?> Pages</a>
            <?php if ($role === 'admin'): ?>
                <a class="<?= $active('/admin/settings') ?>" href="<?= e(url('admin/settings')) ?>"><?= bp_icon('settings') ?> Settings</a>
                <a class="<?= $active('/admin/users') ?>" href="<?= e(url('admin/users')) ?>"><?= bp_icon('shield') ?> Team & roles</a>
                <a class="<?= $active('/admin/audit') ?>" href="<?= e(url('admin/audit')) ?>"><?= bp_icon('activity') ?> Audit log</a>
            <?php endif; ?>
        </nav>

        <div class="admin-sidebar-foot">
            <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= bp_icon('external') ?> View website</a>
            <a class="<?= $active('/admin/profile') ?>" href="<?= e(url('admin/profile')) ?>"><?= bp_icon('users') ?> My profile</a>
            <form method="post" action="<?= e(url('admin/logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= bp_icon('logout') ?> Sign out</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-menu-btn" type="button" data-admin-menu aria-label="Toggle menu"><?= bp_icon('menu') ?></button>
            <div class="admin-topbar-title">
                <span class="kicker">Newsroom</span>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="admin-topbar-actions">
                <a class="admin-site-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= bp_icon('external') ?> <span>View site</span></a>
                <a class="admin-user" href="<?= e(url('admin/profile')) ?>">
                    <span class="admin-avatar"><?= e(mb_strtoupper(mb_substr($adminUser['name'] ?? 'A', 0, 1))) ?></span>
                    <span><strong><?= e($adminUser['name'] ?? 'Administrator') ?></strong><small><?= e(\App\Core\Auth::roleLabel($role)) ?></small></span>
                </a>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($flashes): ?>
                <div class="admin-flash-stack">
                    <?php foreach ($flashes as $flash): ?>
                        <div class="admin-flash flash-<?= e($flash['type']) ?>">
                            <?= bp_icon($flash['type'] === 'error' ? 'alert' : ($flash['type'] === 'success' ? 'check' : 'info')) ?>
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" data-dismiss aria-label="Dismiss"><?= bp_icon('close') ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<div class="admin-sidebar-backdrop" data-admin-backdrop hidden></div>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
