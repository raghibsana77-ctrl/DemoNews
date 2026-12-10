<div class="auth-heading">
    <span class="kicker">Secure staff access</span>
    <h1>Sign in to the newsroom</h1>
    <p>Use the administrator account created during setup.</p>
</div>

<form method="post" action="<?= e(url('admin/login')) ?>" class="stack-form auth-form">
    <?= csrf_field() ?>
    <label>Email address
        <input type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="username" autofocus>
    </label>
    <label>Password
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit" class="button button-primary button-block">Sign in <?= bp_icon('arrow') ?></button>
</form>

<div class="auth-meta">
    <span><?= bp_icon('shield') ?> Protected by rate limits, CSRF tokens and secure sessions.</span>
</div>

<p class="auth-help">Forgot your password? Ask another administrator to reset it from <strong>Team</strong> in the admin panel. If you are the only administrator, recover access through your hosting panel or the database.</p>
