<div class="container error-wrap">
    <div class="error-card">
        <span class="error-code"><?= (int) $code ?></span>
        <h1><?= e($title) ?></h1>
        <p><?= e($message) ?></p>
        <div class="error-actions">
            <a class="button button-primary" href="<?= e(url('/')) ?>">Back to the front page</a>
            <a class="button button-ghost" href="<?= e(url('contact')) ?>">Contact the newsroom</a>
        </div>
    </div>
</div>
