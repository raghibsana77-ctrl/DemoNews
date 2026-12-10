<div class="auth-heading setup-heading">
    <span class="kicker">First-run setup</span>
    <h1>Build your newsroom</h1>
    <p>Create the administrator account and choose how your front page starts. You can change everything later.</p>
</div>

<form method="post" action="<?= e(url('setup')) ?>" class="stack-form setup-form" id="setupForm">
    <?= csrf_field() ?>
    <div class="setup-step">
        <span class="step-number">01</span>
        <div class="setup-fields">
            <h2>Newsroom identity</h2>
            <div class="form-row two">
                <label>Website name<input type="text" name="site_name" value="<?= e(old('site_name', 'BharatPulse')) ?>" maxlength="80" required></label>
                <label>Tagline<input type="text" name="tagline" value="<?= e(old('tagline', 'India. In focus.')) ?>" maxlength="120"></label>
            </div>
        </div>
    </div>
    <div class="setup-step">
        <span class="step-number">02</span>
        <div class="setup-fields">
            <h2>Administrator</h2>
            <div class="form-row two">
                <label>Your name<input type="text" name="name" value="<?= e(old('name')) ?>" maxlength="120" required autocomplete="name"></label>
                <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" maxlength="190" required autocomplete="email"></label>
            </div>
            <div class="form-row two">
                <label>Password<input type="password" name="password" minlength="10" required autocomplete="new-password" data-password-strength></label>
                <label>Confirm password<input type="password" name="password_confirm" minlength="10" required autocomplete="new-password"></label>
            </div>
            <div class="password-meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            <small class="field-help">At least 10 characters, including a letter and a number. Use a password manager if you can.</small>
        </div>
    </div>
    <div class="setup-step">
        <span class="step-number">03</span>
        <div class="setup-fields">
            <h2>Starting point</h2>
            <label class="check-row">
                <input type="checkbox" name="demo" value="1" checked>
                <span><strong>Install demo content</strong><small>Adds example stories, sections and an e-paper you can replace. Recommended for a quick look.</small></span>
            </label>
            <p class="setup-security"><?= bp_icon('shield') ?> Uploads are stored outside the public web root. HTML is sanitized, sessions are hardened, and every admin action requires a CSRF token.</p>
        </div>
    </div>
    <button type="submit" class="button button-primary button-block">Create my newsroom <?= bp_icon('arrow') ?></button>
</form>
