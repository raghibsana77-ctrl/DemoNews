<div class="admin-page-head">
    <div>
        <span class="kicker">Website</span>
        <h2>Pages</h2>
        <p>Static pages such as About, standards, privacy and terms.</p>
    </div>
    <div class="admin-head-actions">
        <a class="admin-btn admin-btn-primary" href="<?= e(url('admin/pages/create')) ?>"><?= bp_icon('plus') ?> New page</a>
    </div>
</div>

<section class="admin-card">
    <?php if ($items): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Page</th><th>Slug</th><th>Status</th><th>Updated</th><th class="th-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $page): ?>
                    <tr>
                        <td><a class="table-title" href="<?= e(url('admin/pages/' . $page['id'] . '/edit')) ?>"><?= e($page['title']) ?></a></td>
                        <td><code>/page/<?= e($page['slug']) ?></code></td>
                        <td><span class="status-pill status-<?= e($page['status']) ?>"><?= e(status_label($page['status'])) ?></span></td>
                        <td><?= e(format_date($page['updated_at'], 'd M Y')) ?></td>
                        <td class="td-actions">
                            <a class="table-action" href="<?= e(url('admin/pages/' . $page['id'] . '/edit')) ?>" title="Edit"><?= bp_icon('edit') ?></a>
                            <?php if ($page['status'] === 'published'): ?>
                                <a class="table-action" href="<?= e(url('page/' . $page['slug'])) ?>" target="_blank" rel="noopener" title="View"><?= bp_icon('external') ?></a>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('admin/pages/' . $page['id'] . '/delete')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button class="table-action danger" type="submit" title="Delete" data-confirm="Delete this page permanently?"><?= bp_icon('trash') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="admin-empty-state"><?= bp_icon('file') ?><h3>No pages yet</h3><p>Create an About page so readers know who you are.</p></div>
    <?php endif; ?>
</section>
