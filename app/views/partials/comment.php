<?php /** @var array $comment */ ?>
<div class="comment" id="comment-<?= (int) $comment['id'] ?>">
    <div class="comment-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($comment['name'], 0, 1))) ?></div>
    <div class="comment-main">
        <div class="comment-head">
            <strong><?= e($comment['name']) ?></strong>
            <time datetime="<?= e($comment['created_at']) ?>"><?= e(time_ago($comment['created_at'])) ?></time>
            <button class="comment-reply" type="button" data-reply-to="<?= (int) $comment['id'] ?>" data-reply-name="<?= e($comment['name']) ?>">Reply</button>
        </div>
        <p><?= nl2br(e($comment['body'])) ?></p>
        <?php foreach (($comment['replies'] ?? []) as $reply): ?>
            <?php \App\Core\View::partial('comment', ['comment' => $reply]); ?>
        <?php endforeach; ?>
    </div>
</div>
