<?php
$postUrl = url('story/' . $post['slug']);
$shareText = rawurlencode($post['title']);
$shareUrl = rawurlencode($postUrl);
?>
<div class="share-row" aria-label="Share this story">
    <span>Share</span>
    <button type="button" class="share-copy" data-copy-url="<?= e($postUrl) ?>"><?= bp_icon('copy') ?><span>Copy link</span></button>
    <a href="https://wa.me/?text=<?= $shareText ?>%20<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp"><?= bp_icon('whatsapp') ?></a>
    <a href="https://twitter.com/intent/tweet?text=<?= $shareText ?>&url=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X"><?= bp_icon('x') ?></a>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><?= bp_icon('facebook') ?></a>
    <button type="button" data-share-native aria-label="More sharing options"><?= bp_icon('external') ?></button>
</div>
