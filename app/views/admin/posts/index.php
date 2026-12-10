<?php
$queryBase = array_filter([
    'status' => $filters['status'] ?: null,
    'type' => $filters['type'] ?: null,
    'category_id' => $filters['category_id'] ?: null,
    'q' => $filters['q'] ?: null,
], static fn ($v) => $v !== null);
?>
<div class="admin-page-head">
    <div>
        <span class="kicker">Content</span>
        <h2>Stories</h2>
        <p>Everything published, scheduled or waiting in draft.</p>
    </div>
    <div class="admin-head-actions">
        <a class="admin-btn admin-btn-primary" href="<?= e(url('admin/posts/create')) ?>"><?= bp_icon('plus') ?> New story</a>
    </div>
</div>

<div class="admin-status-tabs">
    <a class="<?= $filters['status'] === '' ? 'active' : '' ?>" href="<?= e(url('admin/posts')) ?>">All <span><?= (int) $counts['total'] ?></span></a>
    <a class="<?= $filters['status'] === 'published' ? 'active' : '' ?>" href="<?= e(url('admin/posts?status=published')) ?>">Published <span><?= (int) $counts['published'] ?></span></a>
    <a class="<?= $filters['status'] === 'draft' ? 'active' : '' ?>" href="<?= e(url('admin/posts?status=draft')) ?>">Drafts <span><?= (int) $counts['draft'] ?></span></a>
    <a class="<?= $filters['status'] === 'scheduled' ? 'active' : '' ?>" href="<?= e(url('admin/posts?status=scheduled')) ?>">Scheduled <span><?= (int) $counts['scheduled'] ?></span></a>
    <a class="<?= $filters['status'] === 'archived' ? 'active' : '' ?>" href="<?= e(url('admin/posts?status=archived')) ?>">Archived <span><?= (int) $counts['archived'] ?></span></a>
</div>

<section class="admin-card">
    <form class="admin-filter-bar" method="get" action="<?= e(url('admin/posts')) ?>">
        <?php if ($filters['status']): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
        <label class="admin-search-field"><?= bp_icon('search') ?><input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search headline or slug…"></label>
        <select name="type" aria-label="Story type">
            <option value="">All types</option>
            <?php foreach (['article' => 'News', 'video' => 'Video', 'audio' => 'Podcast', 'pdf' => 'E-Paper', 'photo' => 'Photo story'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= selected($filters['type'], $value) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category_id" aria-label="Section">
            <option value="">All sections</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= selected($filters['category_id'], $category['id']) ?>><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="admin-btn" type="submit">Filter</button>
        <?php if ($queryBase): ?><a class="admin-text-link" href="<?= e(url('admin/posts')) ?>">Clear</a><?php endif; ?>
    </form>

    <?php if ($items): ?>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table-stories">
                <thead><tr><th>Story</th><th>Section</th><th>Status</th><th>Author</th><th>Updated</th><th>Views</th><th class="th-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $post): ?>
                    <tr>
                        <td>
                            <div class="story-cell">
                                <span class="story-type-icon type-<?= e($post['content_type']) ?>"><?= bp_icon($post['content_type'] === 'video' ? 'video' : ($post['content_type'] === 'audio' ? 'mic' : ($post['content_type'] === 'pdf' ? 'newspaper' : ($post['content_type'] === 'photo' ? 'image' : 'file')))) ?></span>
                                <div>
                                    <a class="table-title" href="<?= e(url('admin/posts/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a>
                                    <span class="table-sub"><?= e($post['slug']) ?><?= $post['is_breaking'] ? ' · Breaking' : '' ?><?= $post['is_featured'] ? ' · Featured' : '' ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= e($post['category_name'] ?: '—') ?></td>
                        <td><span class="status-pill status-<?= e($post['status']) ?>"><?= e(status_label($post['status'])) ?></span></td>
                        <td><?= e($post['author_name'] ?: '—') ?></td>
                        <td><span title="<?= e(format_date($post['updated_at'], 'd M Y, h:i A')) ?>"><?= e(time_ago($post['updated_at'])) ?></span></td>
                        <td><?= number_format((int) $post['views']) ?></td>
                        <td class="td-actions">
                            <a class="table-action" href="<?= e(url('admin/posts/' . $post['id'] . '/edit')) ?>" title="Edit"><?= bp_icon('edit') ?></a>
                            <?php if ($post['status'] === 'published'): ?>
                                <a class="table-action" href="<?= e(url('story/' . $post['slug'])) ?>" target="_blank" rel="noopener" title="View"><?= bp_icon('external') ?></a>
                            <?php endif; ?>
                            <?php if ($post['status'] !== 'published'): ?>
                                <form method="post" action="<?= e(url('admin/posts/' . $post['id'] . '/status')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="published">
                                    <button class="table-action success" type="submit" title="Publish" data-confirm="Publish this story now?"><?= bp_icon('check') ?></button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('admin/posts/' . $post['id'] . '/status')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="draft">
                                    <button class="table-action" type="submit" title="Unpublish" data-confirm="Move this story back to drafts?"><?= bp_icon('back') ?></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('admin/posts/' . $post['id'] . '/delete')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button class="table-action danger" type="submit" title="Delete" data-confirm="Delete this story permanently? This cannot be undone."><?= bp_icon('trash') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => $queryBase]); ?>
    <?php else: ?>
        <div class="admin-empty-state">
            <?= bp_icon('newspaper') ?>
            <h3>No stories found</h3>
            <p><?= $queryBase ? 'Try changing the filters, or start something new.' : 'The newsroom is waiting for its first story.' ?></p>
            <a class="admin-btn admin-btn-primary" href="<?= e(url('admin/posts/create')) ?>"><?= bp_icon('plus') ?> Write a story</a>
        </div>
    <?php endif; ?>
</section>
