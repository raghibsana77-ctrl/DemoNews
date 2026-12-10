<?php
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
foreach ($items as $item) {
    if ((int) $item['id'] === $editId) {
        $editing = $item;
        break;
    }
}
?>
<div class="admin-page-head">
    <div>
        <span class="kicker">Structure</span>
        <h2>Sections</h2>
        <p>Sections power the navigation, category pages and homepage blocks.</p>
    </div>
</div>

<div class="admin-two-col">
    <section class="admin-card">
        <div class="admin-card-head"><div><span class="kicker">All sections</span><h3><?= count($items) ?> sections</h3></div></div>
        <div class="category-admin-list">
            <?php foreach ($items as $category): ?>
                <div class="category-admin-row">
                    <span class="category-swatch" style="background:<?= e($category['color']) ?>"></span>
                    <div>
                        <strong><?= e($category['name']) ?></strong>
                        <span><?= (int) ($category['post_count'] ?? 0) ?> stories · /<?= e($category['slug']) ?></span>
                        <?php if ($category['description']): ?><small><?= e(excerpt_text($category['description'], 100)) ?></small><?php endif; ?>
                    </div>
                    <div class="category-row-actions">
                        <a class="table-action" href="<?= e(url('admin/categories?edit=' . $category['id'])) ?>" title="Edit"><?= bp_icon('edit') ?></a>
                        <form method="post" action="<?= e(url('admin/categories/' . $category['id'] . '/delete')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="table-action danger" type="submit" title="Delete" data-confirm="Delete this section? Sections with stories cannot be deleted."><?= bp_icon('trash') ?></button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$items): ?><p class="admin-empty">No sections yet. Create one on the right.</p><?php endif; ?>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-head">
            <div><span class="kicker"><?= $editing ? 'Editing' : 'Create' ?></span><h3><?= $editing ? e($editing['name']) : 'New section' ?></h3></div>
            <?php if ($editing): ?><a class="admin-text-link" href="<?= e(url('admin/categories')) ?>">Cancel</a><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('admin/categories/save')) ?>" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <label class="admin-field">Name
                <input type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" maxlength="100" required placeholder="e.g. Science">
            </label>
            <label class="admin-field">Slug <small>Leave blank to generate</small>
                <input type="text" name="slug" value="<?= e($editing['slug'] ?? '') ?>" maxlength="120" placeholder="science">
            </label>
            <label class="admin-field">Description
                <textarea name="description" rows="3" maxlength="500" placeholder="A short line used on the section page"><?= e($editing['description'] ?? '') ?></textarea>
            </label>
            <div class="form-grid">
                <label class="admin-field">Accent colour
                    <input type="color" name="color" value="<?= e($editing['color'] ?? '#9e1b32') ?>">
                </label>
                <label class="admin-field">Order
                    <input type="number" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>" min="0" max="999">
                </label>
            </div>
            <button class="admin-btn admin-btn-primary" type="submit"><?= bp_icon('check') ?> <?= $editing ? 'Save changes' : 'Create section' ?></button>
        </form>
    </section>
</div>
