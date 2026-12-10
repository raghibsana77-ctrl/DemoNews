<?php
$sectionTitle = $title ?? 'Latest';
$sectionLink = $link ?? '';
$sectionLabel = $label ?? 'The latest';
?>
<div class="section-heading">
    <div>
        <span class="kicker"><?= e($sectionLabel) ?></span>
        <h2><?= e($sectionTitle) ?></h2>
    </div>
    <?php if ($sectionLink): ?>
        <a class="section-more" href="<?= e($sectionLink) ?>">View all <?= bp_icon('arrow') ?></a>
    <?php endif; ?>
</div>
