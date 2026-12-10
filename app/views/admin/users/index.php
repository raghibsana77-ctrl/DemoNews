<div class="admin-page-head">
    <div>
        <span class="kicker">Access control</span>
        <h2>Team & roles</h2>
        <p>Administrators manage settings, users and the audit log. Editors run the newsroom content.</p>
    </div>
</div>

<div class="admin-two-col users-layout">
    <section class="admin-card">
        <div class="admin-card-head"><div><span class="kicker">People</span><h3><?= count($items) ?> team members</h3></div></div>
        <div class="user-list">
            <?php foreach ($items as $user): ?>
                <article class="user-row">
                    <div class="user-avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
                    <div class="user-main">
                        <div>
                            <strong><?= e($user['name']) ?><?= (int) $user['id'] === (int) $adminUser['id'] ? ' (you)' : '' ?></strong>
                            <span><?= e($user['email']) ?></span>
                            <small><?= e(\App\Core\Auth::roleLabel($user['role'])) ?><?= $user['last_login_at'] ? ' · last seen ' . e(time_ago($user['last_login_at'])) : ' · never signed in' ?></small>
                        </div>
                        <span class="status-pill status-<?= $user['is_active'] ? 'active' : 'archived' ?>"><?= $user['is_active'] ? 'Active' : 'Disabled' ?></span>
                    </div>
                    <div class="user-actions">
                        <details class="inline-details">
                            <summary><?= bp_icon('edit') ?> Edit</summary>
                            <form method="post" action="<?= e(url('admin/users/save')) ?>" class="stack-form compact-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <div class="form-row two">
                                    <label>Name<input type="text" name="name" value="<?= e($user['name']) ?>" required></label>
                                    <label>Email<input type="email" name="email" value="<?= e($user['email']) ?>" required></label>
                                </div>
                                <label>Role
                                    <select name="role">
                                        <option value="editor" <?= selected($user['role'], 'editor') ?>>Editor</option>
                                        <option value="admin" <?= selected($user['role'], 'admin') ?>>Administrator</option>
                                    </select>
                                </label>
                                <label>Bio<textarea name="bio" rows="2" maxlength="1000"><?= e($user['bio']) ?></textarea></label>
                                <label class="check-row compact"><input type="checkbox" name="is_active" value="1" <?= checked($user['is_active']) ?>><span><strong>Account active</strong></span></label>
                                <button class="admin-btn admin-btn-small" type="submit">Save changes</button>
                            </form>
                            <details class="nested-details">
                                <summary><?= bp_icon('shield') ?> Reset password</summary>
                                <form method="post" action="<?= e(url('admin/users/' . $user['id'] . '/password')) ?>" class="stack-form compact-form">
                                    <?= csrf_field() ?>
                                    <div class="form-row two">
                                        <label>New password<input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
                                        <label>Confirm<input type="password" name="password_confirm" minlength="10" required autocomplete="new-password"></label>
                                    </div>
                                    <button class="admin-btn admin-btn-small" type="submit">Set new password</button>
                                </form>
                            </details>
                        </details>
                        <?php if ((int) $user['id'] !== (int) $adminUser['id']): ?>
                            <form method="post" action="<?= e(url('admin/users/' . $user['id'] . '/delete')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button class="table-action danger" type="submit" title="Remove user" data-confirm="Remove this team member? Their stories will remain but become unassigned."><?= bp_icon('trash') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-head"><div><span class="kicker">Invite</span><h3>Add a team member</h3></div></div>
        <form method="post" action="<?= e(url('admin/users/save')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="0">
            <label class="admin-field">Name<input type="text" name="name" required maxlength="120"></label>
            <label class="admin-field">Email<input type="email" name="email" required maxlength="190"></label>
            <label class="admin-field">Temporary password<input type="password" name="password" minlength="10" required autocomplete="new-password"><small>At least 10 characters, with a letter and a number.</small></label>
            <label class="admin-field">Role
                <select name="role"><option value="editor">Editor</option><option value="admin">Administrator</option></select>
            </label>
            <label class="admin-field">Bio<textarea name="bio" rows="3" maxlength="1000" placeholder="A short author biography"></textarea></label>
            <label class="check-row compact"><input type="checkbox" name="is_active" value="1" checked><span><strong>Account active</strong><small>They can sign in immediately.</small></span></label>
            <button class="admin-btn admin-btn-primary" type="submit"><?= bp_icon('plus') ?> Add team member</button>
        </form>
        <p class="field-help">Share the temporary password over a secure channel and ask them to change it from My profile.</p>
    </section>
</div>
