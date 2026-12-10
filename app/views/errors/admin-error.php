<div class="admin-error-card">
    <span class="error-code"><?= (int) $code ?></span>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <a class="button button-primary" href="<?= e(url('admin')) ?>">Back to dashboard</a>
</div>
