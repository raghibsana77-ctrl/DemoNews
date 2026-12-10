<div class="admin-page-head">
    <div>
        <span class="kicker">Account</span>
        <h2>My profile</h2>
        <p>Your byline, contact details and sign-in password.</p>
    </div>
</div>

<div class="admin-two-col profile-layout">
    <section class="admin-card">
        <div class="profile-head">
            <div class="profile-avatar"><?= e(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></div>
            <div>
                <h3><?= e($profile['name']) ?></h3>
                <span><?= e(\App\Core\Auth::roleLabel($profile['role'])) ?> · <?= number_format($postCount) ?> stories</span>
            </div>
        </div>
        <form method="post" action="<?= e(url('admin/profile')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <div class="form-row two">
                <label class="admin-field">Name<input type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="120" required></label>
                <label class="admin-field">Email<input type="email" name="email" value="<?= e($profile['email']) ?>" maxlength="190" required></label>
            </div>
            <label class="admin-field">Author bio<textarea name="bio" rows="5" maxlength="1000" placeholder="This appears at the bottom of your stories"><?= e($profile['bio']) ?></textarea></label>
            <button class="admin-btn admin-btn-primary" type="submit"><?= bp_icon('check') ?> Save profile</button>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-head"><div><span class="kicker">Security</span><h3>Change password</h3></div></div>
        <form method="post" action="<?= e(url('admin/profile/password')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <label class="admin-field">Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
            <label class="admin-field">New password<input type="password" name="password" minlength="10" required autocomplete="new-password"><small>At least 10 characters, with a letter and a number.</small></label>
            <label class="admin-field">Confirm new password<input type="password" name="password_confirm" minlength="10" required autocomplete="new-password"></label>
            <button class="admin-btn admin-btn-primary" type="submit"><?= bp_icon('shield') ?> Update password</button>
        </form>
        <div class="security-note">
            <?= bp_icon('shield') ?>
            <div><strong>Session security</strong><p>You are signed in with a hardened session. Sessions expire after inactivity and are rotated automatically.</p></div>
        </div>
    </section>
</div>
