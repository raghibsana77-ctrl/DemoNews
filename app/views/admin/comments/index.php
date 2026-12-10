<?php $counts = $counts ?? ['pending' => 0, 'approved' => 0, 'spam' => 0, 'total' => 0]; ?>
<div class="admin-page-head">
    <div>
        <span class="kicker">Community</span>
        <h2>Comments</h2>
        <p>Approve thoughtful comments, remove spam and keep the conversation civil.</p>
    </div>
</div>

<div class="admin-status-tabs">
    <a class="<?= $status === 'all' ? 'active' : '' ?>" href="<?= e(url('admin/comments')) ?>">All <span><?= (int) $counts['total'] ?></span></a>
    <a class="<?= $status === 'pending' ? 'active' : '' ?>" href="<?= e(url('admin/comments?status=pending')) ?>">Pending <span><?= (int) $counts['pending'] ?></span></a>
    <a class="<?= $status === 'approved' ? 'active' : '' ?>" href="<?= e(url('admin/comments?status=approved')) ?>">Approved <span><?= (int) $counts['approved'] ?></span></a>
    <a class="<?= $status === 'spam' ? 'active' : '' ?>" href="<?= e(url('admin/comments?status=spam')) ?>">Spam <span><?= (int) $counts['spam'] ?></span></a>
</div>

<section class="admin-card">
    <?php if ($items): ?>
        <div class="moderation-list">
            <?php foreach ($items as $comment): ?>
                <article class="moderation-item">
                    <div class="moderation-avatar"><?= e(mb_strtoupper(mb_substr($comment['name'], 0, 1))) ?></div>
                    <div class="moderation-main">
                        <div class="moderation-head">
                            <strong><?= e($comment['name']) ?></strong>
                            <a href="mailto:<?= e($comment['email']) ?>"><?= e($comment['email']) ?></a>
                            <span class="status-pill status-<?= e($comment['status']) ?>"><?= e(status_label($comment['status'])) ?></span>
                            <time><?= e(format_date($comment['created_at'], 'd M Y, h:i A')) ?></time>
                        </div>
                        <p><?= nl2br(e($comment['body'])) ?></p>
                        <small class="moderation-context">On <a href="<?= e(url('story/' . ($comment['post_slug'] ?? ''))) ?>" target="_blank" rel="noopener"><?= e($comment['post_title'] ?: 'deleted story') ?></a><?= $comment['parent_id'] ? ' · reply' : '' ?></small>
                    </div>
                    <div class="moderation-actions">
                        <?php if ($comment['status'] !== 'approved'): ?>
                            <form method="post" action="<?= e(url('admin/comments/' . $comment['id'] . '/status')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="status" value="approved">
                                <button class="admin-btn admin-btn-small admin-btn-success" type="submit"><?= bp_icon('check') ?> Approve</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($comment['status'] !== 'spam'): ?>
                            <form method="post" action="<?= e(url('admin/comments/' . $comment['id'] . '/status')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="status" value="spam">
                                <button class="admin-btn admin-btn-small admin-btn-ghost" type="submit"><?= bp_icon('alert') ?> Spam</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('admin/comments/' . $comment['id'] . '/delete')) ?>">
                            <?= csrf_field() ?>
                            <button class="admin-btn admin-btn-small admin-btn-danger" type="submit" data-confirm="Delete this comment permanently?"><?= bp_icon('trash') ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => $status !== 'all' ? ['status' => $status] : []]); ?>
    <?php else: ?>
        <div class="admin-empty-state">
            <?= bp_icon('message') ?>
            <h3>No comments here</h3>
            <p>When readers join the conversation, their comments will appear here for moderation.</p>
        </div>
    <?php endif; ?>
</section>
