<?php $pageId = (int) ($item['id'] ?? 0); ?>
<form method="post" action="<?= e(url('admin/pages/save')) ?>" class="page-edit-form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $pageId ?>">
    <div class="admin-page-head">
        <div>
            <a class="admin-back-link" href="<?= e(url('admin/pages')) ?>"><?= bp_icon('back') ?> All pages</a>
            <h2><?= $item ? 'Edit page' : 'New page' ?></h2>
            <p><?= $item ? 'Last updated ' . e(format_date($item['updated_at'], 'd M Y, h:i A')) : 'A standalone page for information readers need.' ?></p>
        </div>
        <div class="admin-head-actions">
            <?php if ($item && $item['status'] === 'published'): ?>
                <a class="admin-btn admin-btn-ghost" href="<?= e(url('page/' . $item['slug'])) ?>" target="_blank" rel="noopener"><?= bp_icon('external') ?> View page</a>
            <?php endif; ?>
            <button class="admin-btn admin-btn-primary" type="submit"><?= bp_icon('check') ?> Save page</button>
        </div>
    </div>

    <div class="admin-two-col page-edit-layout">
        <section class="admin-card">
            <label class="headline-field smaller">
                <span class="sr-only">Page title</span>
                <textarea name="title" rows="2" maxlength="200" placeholder="Page title" required><?= e($item['title'] ?? '') ?></textarea>
            </label>
            <div class="slug-row">
                <span><?= e(rtrim(url('/'), '/')) ?>/page/</span>
                <input type="text" name="slug" value="<?= e($item['slug'] ?? '') ?>" placeholder="auto-generated" maxlength="220">
            </div>
            <div class="editor-shell">
                <div class="editor-toolbar" hidden>
                    <button type="button" data-editor-cmd="bold"><strong>B</strong></button>
                    <button type="button" data-editor-cmd="italic"><em>I</em></button>
                    <button type="button" data-editor-block="h2">H2</button>
                    <button type="button" data-editor-block="h3">H3</button>
                    <button type="button" data-editor-block="blockquote">“ ”</button>
                    <button type="button" data-editor-list="insertUnorderedList">• List</button>
                    <button type="button" data-editor-list="insertOrderedList">1. List</button>
                    <button type="button" data-editor-link><?= bp_icon('link') ?></button>
                    <span class="editor-status">Rich text</span>
                </div>
                <textarea name="content" class="editor-source" rows="22" placeholder="Write the page. Basic HTML is allowed."><?= e($item['content'] ?? '') ?></textarea>
                <div class="rich-editor" contenteditable="true" spellcheck="true" hidden></div>
            </div>
            <p class="editor-help"><?= bp_icon('shield') ?> HTML is sanitized on save.</p>
        </section>
        <aside class="post-sidebar">
            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Publishing</span><h3>Visibility</h3></div></div>
                <label class="admin-field">Status
                    <select name="status">
                        <option value="published" <?= selected($item['status'] ?? 'published', 'published') ?>>Published</option>
                        <option value="draft" <?= selected($item['status'] ?? 'published', 'draft') ?>>Draft</option>
                    </select>
                </label>
                <label class="admin-field">Meta description
                    <textarea name="meta_description" rows="4" maxlength="500" placeholder="A short description for search engines"><?= e($item['meta_description'] ?? '') ?></textarea>
                </label>
                <button class="admin-btn admin-btn-primary button-block" type="submit"><?= bp_icon('check') ?> Save page</button>
            </section>
        </aside>
    </div>
</form>
