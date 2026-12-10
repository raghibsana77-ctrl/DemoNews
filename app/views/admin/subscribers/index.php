<div class="admin-page-head">
    <div>
        <span class="kicker">Audience</span>
        <h2>Newsletter</h2>
        <p><?= (int) $counts['active'] ?> active subscribers out of <?= (int) $counts['total'] ?>.</p>
    </div>
    <div class="admin-head-actions">
        <a class="admin-btn admin-btn-ghost" href="<?= e(url('admin/subscribers/export')) ?>"><?= bp_icon('download') ?> Export CSV</a>
    </div>
</div>

<section class="admin-card">
    <div class="admin-card-head"><div><span class="kicker">Audience</span><h3>Subscribers</h3></div></div>
    <?php if ($items): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Email</th><th>Name</th><th>Status</th><th>Subscribed</th><th class="th-actions">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $subscriber): ?>
                    <tr>
                        <td><strong><?= e($subscriber['email']) ?></strong></td>
                        <td><?= e($subscriber['name'] ?: '—') ?></td>
                        <td><span class="status-pill status-<?= e($subscriber['status']) ?>"><?= e(status_label($subscriber['status'])) ?></span></td>
                        <td><?= e(format_date($subscriber['created_at'], 'd M Y')) ?></td>
                        <td class="td-actions">
                            <form method="post" action="<?= e(url('admin/subscribers/' . $subscriber['id'] . '/toggle')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button class="table-action" type="submit" title="<?= $subscriber['status'] === 'active' ? 'Unsubscribe' : 'Reactivate' ?>"><?= bp_icon($subscriber['status'] === 'active' ? 'back' : 'check') ?></button>
                            </form>
                            <form method="post" action="<?= e(url('admin/subscribers/' . $subscriber['id'] . '/delete')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button class="table-action danger" type="submit" title="Delete" data-confirm="Remove this subscriber permanently?"><?= bp_icon('trash') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => []]); ?>
    <?php else: ?>
        <div class="admin-empty-state">
            <?= bp_icon('mail') ?>
            <h3>No subscribers yet</h3>
            <p>The signup forms are on the homepage, footer and story pages.</p>
        </div>
    <?php endif; ?>
</section>
