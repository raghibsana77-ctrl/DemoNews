<?php
/** @var array $post */
$coverClass = $coverClass ?? '';
$coverEager = $coverEager ?? false;
$coverSize = $coverSize ?? 'card';
$catSlug = $post['category_slug'] ?? 'default';
$hasImage = !empty($post['cover_path']) && ($post['cover_kind'] ?? '') === 'image';
$isVideo = ($post['content_type'] ?? '') === 'video';
$isAudio = ($post['content_type'] ?? '') === 'audio';
$isPdf = ($post['content_type'] ?? '') === 'pdf';
?>
<div class="post-cover cover-<?= e($coverSize) ?> <?= e($coverClass) ?>">
    <?php if ($hasImage): ?>
        <img src="<?= e(media_url((int) $post['featured_media_id'])) ?>"
             alt="<?= e($post['cover_alt'] ?: $post['title']) ?>"
             loading="<?= $coverEager ? 'eager' : 'lazy' ?>"
             decoding="async"
             <?= $coverEager ? 'fetchpriority="high"' : '' ?>>
    <?php else: ?>
        <div class="cover-fallback ph-<?= e(category_placeholder_class($catSlug)) ?>" style="--cat:<?= e($post['category_color'] ?: '#9e1b32') ?>">
            <span class="cover-category"><?= e($post['category_name'] ?: 'News') ?></span>
            <span class="cover-line" aria-hidden="true"></span>
            <span class="cover-word"><?= e($post['category_name'] ?: 'India') ?></span>
            <span class="cover-date"><?= e(format_date($post['published_at'], 'd M Y')) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($isVideo): ?>
        <span class="cover-play" aria-hidden="true"><?= bp_icon('play') ?></span>
        <span class="media-chip"><?= bp_icon('play') ?> Video</span>
    <?php elseif ($isAudio): ?>
        <span class="cover-play audio" aria-hidden="true"><?= bp_icon('mic') ?></span>
        <span class="media-chip"><?= bp_icon('mic') ?> Podcast</span>
    <?php elseif ($isPdf): ?>
        <span class="media-chip"><?= bp_icon('newspaper') ?> E-Paper</span>
    <?php elseif (($post['content_type'] ?? '') === 'photo'): ?>
        <span class="media-chip"><?= bp_icon('image') ?> Photo story</span>
    <?php endif; ?>
</div>
