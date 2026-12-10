<div class="container contact-wrap">
    <div class="contact-intro">
        <span class="kicker">The newsroom</span>
        <h1>Tell us what we should be covering.</h1>
        <p>News tips, corrections, story ideas or feedback — we read every message. If your tip is sensitive, say so and we will handle it carefully.</p>
        <div class="contact-details">
            <a href="mailto:<?= e(setting('contact_email')) ?>"><span><?= bp_icon('mail') ?></span><div><small>Email</small><strong><?= e(setting('contact_email')) ?></strong></div></a>
            <?php if (setting('contact_phone')): ?>
                <div><span><?= bp_icon('message') ?></span><div><small>Phone</small><strong><?= e(setting('contact_phone')) ?></strong></div></div>
            <?php endif; ?>
            <div><span><?= bp_icon('home') ?></span><div><small>Newsroom</small><strong><?= e(setting('address')) ?></strong></div></div>
        </div>
    </div>
    <div class="contact-form-card">
        <?php if (isset($_GET['sent'])): ?>
            <div class="form-success"><?= bp_icon('check') ?><div><strong>Message received.</strong><span>Thank you — the newsroom will get back to you if a response is needed.</span></div></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('contact')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <div class="form-row two">
                <label>Your name<input type="text" name="name" value="<?= e(old('name')) ?>" maxlength="120" required autocomplete="name"></label>
                <label>Email<input type="email" name="email" value="<?= e(old('email')) ?>" maxlength="190" required autocomplete="email"></label>
            </div>
            <label>Subject<input type="text" name="subject" value="<?= e(old('subject')) ?>" maxlength="200" required></label>
            <label>Message<textarea name="message" rows="7" maxlength="5000" required placeholder="What should we know?"><?= e(old('message')) ?></textarea></label>
            <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div class="form-foot">
                <small><?= bp_icon('shield') ?> Your email is never published.</small>
                <button type="submit" class="button button-primary">Send to the newsroom <?= bp_icon('arrow') ?></button>
            </div>
        </form>
    </div>
</div>
