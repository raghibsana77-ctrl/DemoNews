<div class="admin-page-head">
    <div>
        <span class="kicker">Community</span>
        <h2>Inbox</h2>
        <p>News tips, corrections and reader feedback.</p>
    </div>
</div>

<section class="admin-card">
    <?php if ($items): ?>
        <div class="inbox-list">
            <?php foreach ($items as $message): ?>
                <article class="inbox-item <?= $message['status'] === 'new' ? 'unread' : '' ?>">
                    <div class="inbox-head">
                        <div>
                            <strong><?= e($message['subject']) ?></strong>
                            <span>From <?= e($message['name']) ?> &lt;<?= e($message['email']) ?>&gt;</span>
                        </div>
                        <div class="inbox-meta">
                            <span class="status-pill status-<?= e($message['status']) ?>"><?= e(status_label($message['status'])) ?></span>
                            <time><?= e(format_date($message['created_at'], 'd M Y, h:i A')) ?></time>
                        </div>
                    </div>
                    <p><?= nl2br(e($message['message'])) ?></p>
                    <div class="inbox-actions">
                        <a class="admin-btn admin-btn-small admin-btn-ghost" href="mailto:<?= e($message['email']) ?>?subject=Re: <?= e(rawurlencode($message['subject'])) ?>"><?= bp_icon('mail') ?> Reply by email</a>
                        <?php if ($message['status'] !== 'read'): ?>
                            <form method="post" action="<?= e(url('admin/messages/' . $message['id'] . '/status')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="status" value="read">
                                <button class="admin-btn admin-btn-small" type="submit"><?= bp_icon('check') ?> Mark read</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('admin/messages/' . $message['id'] . '/status')) ?>">
                            <?= csrf_field() ?><input type="hidden" name="status" value="archived">
                            <button class="admin-btn admin-btn-small admin-btn-ghost" type="submit">Archive</button>
                        </form>
                        <form method="post" action="<?= e(url('admin/messages/' . $message['id'] . '/delete')) ?>">
                            <?= csrf_field() ?>
                            <button class="admin-btn admin-btn-small admin-btn-danger" type="submit" data-confirm="Delete this message permanently?"><?= bp_icon('trash') ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => []]); ?>
    <?php else: ?>
        <div class="admin-empty-state">
            <?= bp_icon('mail') ?>
            <h3>Inbox zero</h3>
            <p>Messages sent through the contact form will land here.</p>
        </div>
    <?php endif; ?>
</section>
