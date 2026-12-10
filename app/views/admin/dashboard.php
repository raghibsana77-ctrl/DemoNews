<?php
$maxChart = max(1, max($chart ?: [0]));
$chartMax = max($chart ?: [0]);
?>
<div class="admin-page-head">
    <div>
        <span class="kicker"><?= e(format_date(now(), 'l, d F Y')) ?></span>
        <h2>Good <?= (int) date('G') < 12 ? 'morning' : ((int) date('G') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', $adminUser['name'])[0]) ?>.</h2>
        <p>Here is what is happening in the newsroom today.</p>
    </div>
    <div class="admin-head-actions">
        <a class="admin-btn admin-btn-ghost" href="<?= e(url('admin/media')) ?>"><?= bp_icon('upload') ?> Upload media</a>
        <a class="admin-btn admin-btn-primary" href="<?= e(url('admin/posts/create')) ?>"><?= bp_icon('plus') ?> New story</a>
    </div>
</div>

<div class="stat-grid">
    <a class="stat-card" href="<?= e(url('admin/posts?status=published')) ?>">
        <span class="stat-icon icon-red"><?= bp_icon('newspaper') ?></span>
        <span class="stat-copy"><small>Published</small><strong><?= (int) $postCounts['published'] ?></strong><span><?= (int) $postCounts['total'] ?> stories total</span></span>
    </a>
    <a class="stat-card" href="<?= e(url('admin/posts?status=draft')) ?>">
        <span class="stat-icon icon-amber"><?= bp_icon('edit') ?></span>
        <span class="stat-copy"><small>In draft</small><strong><?= (int) $postCounts['draft'] ?></strong><span><?= (int) $postCounts['scheduled'] ?> scheduled</span></span>
    </a>
    <a class="stat-card" href="<?= e(url('admin/comments')) ?>">
        <span class="stat-icon icon-blue"><?= bp_icon('message') ?></span>
        <span class="stat-copy"><small>Comments</small><strong><?= (int) $commentCounts['pending'] ?></strong><span><?= (int) $commentCounts['total'] ?> in total</span></span>
    </a>
    <a class="stat-card" href="<?= e(url('admin/media')) ?>">
        <span class="stat-icon icon-green"><?= bp_icon('image') ?></span>
        <span class="stat-copy"><small>Media</small><strong><?= (int) $mediaCounts['all'] ?></strong><span><?= (int) $mediaCounts['video'] ?> videos · <?= (int) $mediaCounts['pdf'] ?> PDFs</span></span>
    </a>
    <a class="stat-card" href="<?= e(url('admin/subscribers')) ?>">
        <span class="stat-icon icon-purple"><?= bp_icon('mail') ?></span>
        <span class="stat-copy"><small>Newsletter</small><strong><?= (int) $subscriberCounts['active'] ?></strong><span><?= (int) $subscriberCounts['total'] ?> subscribers</span></span>
    </a>
    <a class="stat-card" href="<?= e(url('admin/audit')) ?>">
        <span class="stat-icon icon-slate"><?= bp_icon('eye') ?></span>
        <span class="stat-copy"><small>Total views</small><strong><?= number_format((int) $postCounts['views']) ?></strong><span>across all stories</span></span>
    </a>
</div>

<div class="dashboard-grid">
    <section class="admin-card chart-card">
        <div class="admin-card-head">
            <div><span class="kicker">Last 7 days</span><h3>Publishing rhythm</h3></div>
            <span class="admin-badge"><?= array_sum($chart) ?> published</span>
        </div>
        <div class="bar-chart" role="img" aria-label="Stories published over the last seven days">
            <?php foreach ($chart as $day => $count): ?>
                <div class="bar-item">
                    <span class="bar-value"><?= (int) $count ?></span>
                    <div class="bar-track"><span class="bar-fill" style="height:<?= $chartMax > 0 ? max(4, (int) round(($count / $chartMax) * 100)) : 4 ?>%"></span></div>
                    <span class="bar-label"><?= e(date('D', strtotime($day))) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="admin-card quick-card">
        <div class="admin-card-head"><div><span class="kicker">Shortcuts</span><h3>Quick actions</h3></div></div>
        <div class="quick-grid">
            <a href="<?= e(url('admin/posts/create?type=video')) ?>"><span class="quick-icon"><?= bp_icon('video') ?></span><span><strong>New video</strong><small>Upload and publish a report</small></span></a>
            <a href="<?= e(url('admin/posts/create?type=audio')) ?>"><span class="quick-icon"><?= bp_icon('mic') ?></span><span><strong>New podcast</strong><small>Add audio and a description</small></span></a>
            <a href="<?= e(url('admin/posts/create?type=pdf')) ?>"><span class="quick-icon"><?= bp_icon('newspaper') ?></span><span><strong>New e-paper</strong><small>Publish today’s edition</small></span></a>
            <a href="<?= e(url('admin/media')) ?>"><span class="quick-icon"><?= bp_icon('upload') ?></span><span><strong>Upload files</strong><small>Images, video, audio, PDF</small></span></a>
        </div>
    </section>
</div>

<div class="dashboard-grid dashboard-grid-wide">
    <section class="admin-card">
        <div class="admin-card-head">
            <div><span class="kicker">Recently updated</span><h3>Stories</h3></div>
            <a class="admin-text-link" href="<?= e(url('admin/posts')) ?>">All stories <?= bp_icon('arrow') ?></a>
        </div>
        <?php if ($recent): ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Story</th><th>Status</th><th>Views</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $post): ?>
                        <tr>
                            <td>
                                <a class="table-title" href="<?= e(url('admin/posts/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a>
                                <span class="table-sub"><?= e($post['category_name'] ?: 'Uncategorised') ?> · <?= e(format_date($post['updated_at'], 'd M Y')) ?></span>
                            </td>
                            <td><span class="status-pill status-<?= e($post['status']) ?>"><?= e(status_label($post['status'])) ?></span></td>
                            <td><?= number_format((int) $post['views']) ?></td>
                            <td><a class="table-action" href="<?= e(url('admin/posts/' . $post['id'] . '/edit')) ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="admin-empty">No stories yet. <a href="<?= e(url('admin/posts/create')) ?>">Write the first one</a>.</p>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <div><span class="kicker">Most read</span><h3>Top stories</h3></div>
        </div>
        <?php if ($topPosts): ?>
            <ol class="admin-rank-list">
                <?php foreach ($topPosts as $i => $post): ?>
                    <li>
                        <span class="admin-rank"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div><a href="<?= e(url('admin/posts/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a><small><?= number_format((int) $post['views']) ?> views</small></div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <p class="admin-empty">View counts appear once stories are live.</p>
        <?php endif; ?>
    </section>
</div>

<div class="dashboard-grid dashboard-grid-wide">
    <section class="admin-card">
        <div class="admin-card-head">
            <div><span class="kicker">Community</span><h3>Recent comments</h3></div>
            <a class="admin-text-link" href="<?= e(url('admin/comments')) ?>">Moderate <?= bp_icon('arrow') ?></a>
        </div>
        <?php if ($recentComments): ?>
            <div class="comment-mini-list">
                <?php foreach ($recentComments as $comment): ?>
                    <div class="comment-mini">
                        <div class="comment-mini-head">
                            <strong><?= e($comment['name']) ?></strong>
                            <span class="status-pill status-<?= e($comment['status']) ?>"><?= e(status_label($comment['status'])) ?></span>
                            <time><?= e(time_ago($comment['created_at'])) ?></time>
                        </div>
                        <p><?= e(excerpt_text($comment['body'], 130)) ?></p>
                        <small>on <?= e($comment['post_title'] ?: 'a deleted story') ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="admin-empty">No comments yet.</p>
        <?php endif; ?>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <div><span class="kicker">Security</span><h3>Recent activity</h3></div>
            <?php if (is_admin()): ?><a class="admin-text-link" href="<?= e(url('admin/audit')) ?>">Full log <?= bp_icon('arrow') ?></a><?php endif; ?>
        </div>
        <?php if ($activity): ?>
            <ul class="activity-list">
                <?php foreach ($activity as $item): ?>
                    <li>
                        <span class="activity-dot"></span>
                        <div><strong><?= e(str_replace(['.', '_'], [' ', ' '], $item['action'])) ?></strong><small><?= e(time_ago($item['created_at'])) ?> · <?= e($item['entity_type'] ?: 'system') ?><?= $item['entity_id'] ? ' #' . (int) $item['entity_id'] : '' ?></small></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="admin-empty">Activity will appear as the team works.</p>
        <?php endif; ?>
    </section>
</div>

<div class="dashboard-grid dashboard-grid-wide">
    <section class="admin-card">
        <div class="admin-card-head"><div><span class="kicker">Library</span><h3>Recent media</h3></div><a class="admin-text-link" href="<?= e(url('admin/media')) ?>">Open library <?= bp_icon('arrow') ?></a></div>
        <div class="recent-media-grid">
            <?php foreach ($recentMedia as $media): ?>
                <a class="recent-media" href="<?= e(url('admin/media?kind=' . $media['kind'])) ?>">
                    <?php if ($media['kind'] === 'image'): ?>
                        <img src="<?= e(media_url((int) $media['id'])) ?>" alt="<?= e($media['alt_text'] ?: $media['original_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="recent-media-icon"><?= bp_icon($media['kind'] === 'video' ? 'video' : ($media['kind'] === 'audio' ? 'mic' : ($media['kind'] === 'pdf' ? 'newspaper' : 'file'))) ?></span>
                    <?php endif; ?>
                    <span><?= e(excerpt_text($media['original_name'], 34)) ?><small><?= e(human_size((int) $media['size_bytes'])) ?></small></span>
                </a>
            <?php endforeach; ?>
            <?php if (!$recentMedia): ?><p class="admin-empty">No media uploaded yet.</p><?php endif; ?>
        </div>
    </section>

    <section class="admin-card admin-overview-card">
        <div class="admin-card-head"><div><span class="kicker">At a glance</span><h3>Newsroom overview</h3></div></div>
        <div class="overview-list">
            <div><span>Sections</span><strong><?= (int) $categoryCount ?></strong></div>
            <div><span>Team members</span><strong><?= (int) $userCount ?></strong></div>
            <div><span>Unread messages</span><strong><?= (int) $messageCount ?></strong></div>
            <div><span>Subscribers</span><strong><?= (int) $subscriberCounts['active'] ?></strong></div>
            <div><span>Uploaded files</span><strong><?= (int) $mediaCounts['all'] ?></strong></div>
        </div>
        <div class="overview-actions">
            <a class="admin-btn admin-btn-ghost" href="<?= e(url('admin/settings')) ?>"><?= bp_icon('settings') ?> Site settings</a>
            <a class="admin-btn admin-btn-ghost" href="<?= e(url('admin/messages')) ?>"><?= bp_icon('mail') ?> Open inbox</a>
        </div>
    </section>
</div>
