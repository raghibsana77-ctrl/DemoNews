<div class="container message-wrap">
    <div class="message-card">
        <span class="message-icon"><?= bp_icon('mail') ?></span>
        <h1><?= e($heading) ?></h1>
        <p><?= e($message) ?></p>
        <a class="button button-primary" href="<?= e(url('/')) ?>">Back to the front page <?= bp_icon('arrow') ?></a>
    </div>
</div>
