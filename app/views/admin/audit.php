<div class="admin-page-head">
    <div>
        <span class="kicker">Security</span>
        <h2>Audit log</h2>
        <p>A record of sign-ins and changes made in the newsroom.</p>
    </div>
</div>

<section class="admin-card">
    <form class="admin-filter-bar" method="get" action="<?= e(url('admin/audit')) ?>">
        <label class="admin-search-field"><?= bp_icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search action, user or entity…"></label>
        <button class="admin-btn" type="submit">Search</button>
        <?php if ($q): ?><a class="admin-text-link" href="<?= e(url('admin/audit')) ?>">Clear</a><?php endif; ?>
    </form>
    <?php if ($items): ?>
        <div class="admin-table-wrap">
            <table class="admin-table audit-table">
                <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
                <tbody>
                <?php foreach ($items as $log): ?>
                    <tr>
                        <td><span title="<?= e(format_date($log['created_at'], 'd M Y, h:i:s A')) ?>"><?= e(time_ago($log['created_at'])) ?></span></td>
                        <td><?= e($log['user_name'] ?: 'System') ?></td>
                        <td><code><?= e($log['action']) ?></code></td>
                        <td><?= e($log['entity_type'] ?: '—') ?><?= $log['entity_id'] ? ' #' . (int) $log['entity_id'] : '' ?></td>
                        <td class="audit-meta"><?= $log['meta'] ? e(excerpt_text($log['meta'], 80)) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => $q ? ['q' => $q] : []]); ?>
    <?php else: ?>
        <div class="admin-empty-state"><?= bp_icon('activity') ?><h3>No activity found</h3><p>Sign-ins and content changes will appear here.</p></div>
    <?php endif; ?>
</section>
