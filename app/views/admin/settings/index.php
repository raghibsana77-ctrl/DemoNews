<div class="admin-page-head">
    <div>
        <span class="kicker">Configuration</span>
        <h2>Site settings</h2>
        <p>Brand, contact details, social links and publishing switches.</p>
    </div>
</div>

<form method="post" action="<?= e(url('admin/settings/save')) ?>" class="settings-form">
    <?= csrf_field() ?>
    <div class="settings-layout">
        <div class="settings-main">
            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Identity</span><h3>Newsroom identity</h3></div></div>
                <div class="form-grid">
                    <label class="admin-field">Website name<input type="text" name="site_name" value="<?= e($settings['site_name']) ?>" maxlength="80" required></label>
                    <label class="admin-field">Tagline<input type="text" name="tagline" value="<?= e($settings['tagline']) ?>" maxlength="120"></label>
                    <label class="admin-field span-2">Short description<textarea name="description" rows="3" maxlength="500"><?= e($settings['description']) ?></textarea><small>Used for search engines and social sharing.</small></label>
                    <label class="admin-field span-2">Footer text<textarea name="footer_text" rows="3" maxlength="1000"><?= e($settings['footer_text']) ?></textarea></label>
                    <label class="admin-field">Timezone label<input type="text" name="timezone_label" value="<?= e($settings['timezone_label']) ?>" maxlength="12" placeholder="IST"><small>Shown next to publish times.</small></label>
                    <label class="admin-field">Homepage note<input type="text" name="homepage_note" value="<?= e($settings['homepage_note']) ?>" maxlength="300" placeholder="Optional line above the hero"><small>Leave blank to hide.</small></label>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Contact</span><h3>Newsroom contact & social</h3></div></div>
                <div class="form-grid">
                    <label class="admin-field">Contact email<input type="email" name="contact_email" value="<?= e($settings['contact_email']) ?>" required></label>
                    <label class="admin-field">Phone<input type="text" name="contact_phone" value="<?= e($settings['contact_phone']) ?>" maxlength="60"></label>
                    <label class="admin-field span-2">Address<input type="text" name="address" value="<?= e($settings['address']) ?>" maxlength="300"></label>
                    <label class="admin-field">Facebook<input type="url" name="facebook" value="<?= e($settings['facebook']) ?>" placeholder="https://facebook.com/…"></label>
                    <label class="admin-field">X / Twitter<input type="url" name="twitter" value="<?= e($settings['twitter']) ?>" placeholder="https://x.com/…"></label>
                    <label class="admin-field">Instagram<input type="url" name="instagram" value="<?= e($settings['instagram']) ?>" placeholder="https://instagram.com/…"></label>
                    <label class="admin-field">YouTube<input type="url" name="youtube" value="<?= e($settings['youtube']) ?>" placeholder="https://youtube.com/…"></label>
                    <label class="admin-field">Telegram<input type="url" name="telegram" value="<?= e($settings['telegram']) ?>" placeholder="https://t.me/…"></label>
                    <label class="admin-field">WhatsApp<input type="url" name="whatsapp" value="<?= e($settings['whatsapp']) ?>" placeholder="https://wa.me/…"></label>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Publishing</span><h3>Front page & features</h3></div></div>
                <div class="setting-switches">
                    <label class="check-row"><input type="checkbox" name="comments_enabled" value="1" <?= checked($settings['comments_enabled'] === '1') ?>><span><strong>Reader comments</strong><small>Allow comments across the site (individual stories can still disable them).</small></span></label>
                    <label class="check-row"><input type="checkbox" name="newsletter_enabled" value="1" <?= checked($settings['newsletter_enabled'] === '1') ?>><span><strong>Newsletter signup</strong><small>Show audience signup forms.</small></span></label>
                    <label class="check-row"><input type="checkbox" name="breaking_enabled" value="1" <?= checked($settings['breaking_enabled'] === '1') ?>><span><strong>Breaking news ticker</strong><small>Show breaking stories in the header.</small></span></label>
                    <label class="check-row"><input type="checkbox" name="ads_enabled" value="1" <?= checked($settings['ads_enabled'] === '1') ?>><span><strong>House ad slots</strong><small>Show the simple text ad placements.</small></span></label>
                </div>
                <label class="admin-field">Ad slot text<input type="text" name="ad_header" value="<?= e($settings['ad_header']) ?>" maxlength="160" placeholder="Your brand here"></label>
                <p class="field-help">This is a plain house-ad slot — no third-party scripts are loaded. You can add your ad server later.</p>
            </section>
        </div>

        <aside class="settings-aside">
            <div class="admin-card sticky-card">
                <div class="admin-card-head"><div><span class="kicker">Apply</span><h3>Save changes</h3></div></div>
                <p class="field-help">Settings apply across the public site immediately.</p>
                <button class="admin-btn admin-btn-primary button-block" type="submit"><?= bp_icon('check') ?> Save settings</button>
                <a class="admin-text-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= bp_icon('external') ?> Open website</a>
            </div>
            <div class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">System</span><h3>Runtime</h3></div></div>
                <ul class="runtime-list">
                    <li><span>PHP</span><strong><?= e(PHP_VERSION) ?></strong></li>
                    <li><span>Database</span><strong><?= e(strtoupper(\App\Core\Database::driver())) ?></strong></li>
                    <li><span>Upload limit</span><strong><?= e(\App\Core\Uploader::humanMax()) ?></strong></li>
                    <li><span>Debug mode</span><strong><?= \App\Core\Config::bool('APP_DEBUG') ? 'On' : 'Off' ?></strong></li>
                    <li><span>HTTPS</span><strong><?= \App\Core\Security::isHttps() ? 'Active' : 'Not detected' ?></strong></li>
                </ul>
            </div>
        </aside>
    </div>
</form>
