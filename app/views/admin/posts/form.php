<?php
$postId = (int) ($post['id'] ?? 0);
$defaultType = $_GET['type'] ?? 'article';
if (!in_array($defaultType, ['article', 'video', 'audio', 'pdf', 'photo'], true)) {
    $defaultType = 'article';
}
$type = $post['content_type'] ?? $defaultType;
$status = $post['status'] ?? 'draft';
$publishedLocal = $post ? datetime_local($post['published_at']) : '';
$categoryId = (int) ($post['category_id'] ?? ($categories[0]['id'] ?? 0));
$authorId = (int) ($post['author_id'] ?? ($adminUser['id'] ?? 0));
$allowComments = $post ? (bool) $post['allow_comments'] : true;
$content = $post['content'] ?? '';
$featuredUrl = $featuredMedia ? media_url((int) $featuredMedia['id']) : '';
$attachmentUrl = $attachmentMedia ? media_url((int) $attachmentMedia['id']) : '';
?>
<form method="post" action="<?= e(url('admin/posts/save')) ?>" class="post-form" id="postForm">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $postId ?>">

    <div class="admin-page-head post-page-head">
        <div>
            <a class="admin-back-link" href="<?= e(url('admin/posts')) ?>"><?= bp_icon('back') ?> All stories</a>
            <h2><?= $post ? 'Edit story' : 'New story' ?></h2>
            <p><?= $post ? 'Last updated ' . e(format_date($post['updated_at'], 'd M Y, h:i A')) : 'Write it, add the media, publish when ready.' ?></p>
        </div>
        <div class="admin-head-actions">
            <?php if ($post && $post['status'] === 'published'): ?>
                <a class="admin-btn admin-btn-ghost" href="<?= e(url('story/' . $post['slug'])) ?>" target="_blank" rel="noopener"><?= bp_icon('external') ?> Preview</a>
            <?php endif; ?>
            <button class="admin-btn admin-btn-primary" type="submit" form="postForm"><?= bp_icon('check') ?> Save story</button>
        </div>
    </div>

    <div class="post-editor-layout">
        <div class="post-main">
            <section class="admin-card editor-card">
                <label class="headline-field">
                    <span class="sr-only">Headline</span>
                    <textarea name="title" rows="2" maxlength="300" placeholder="Headline" required data-headline><?= e($post['title'] ?? '') ?></textarea>
                </label>
                <div class="slug-row">
                    <span><?= e(rtrim(url('/'), '/')) ?>/story/</span>
                    <input type="text" name="slug" value="<?= e($post['slug'] ?? '') ?>" placeholder="auto-generated-from-headline" maxlength="180" data-slug>
                </div>
                <label class="excerpt-field">
                    <span class="sr-only">Summary</span>
                    <textarea name="excerpt" rows="3" maxlength="1000" placeholder="A short summary for cards, search and social sharing…" data-excerpt><?= e($post['excerpt'] ?? '') ?></textarea>
                </label>

                <div class="editor-shell">
                    <div class="editor-toolbar" id="editorToolbar" hidden>
                        <button type="button" data-editor-cmd="bold" title="Bold"><strong>B</strong></button>
                        <button type="button" data-editor-cmd="italic" title="Italic"><em>I</em></button>
                        <button type="button" data-editor-cmd="underline" title="Underline"><u>U</u></button>
                        <span class="toolbar-sep"></span>
                        <button type="button" data-editor-block="h2" title="Heading">H2</button>
                        <button type="button" data-editor-block="h3" title="Subheading">H3</button>
                        <button type="button" data-editor-block="blockquote" title="Quote">“ ”</button>
                        <span class="toolbar-sep"></span>
                        <button type="button" data-editor-list="insertUnorderedList" title="Bullet list">• List</button>
                        <button type="button" data-editor-list="insertOrderedList" title="Numbered list">1. List</button>
                        <button type="button" data-editor-link title="Add link"><?= bp_icon('link') ?></button>
                        <button type="button" data-insert-media title="Insert image"><?= bp_icon('image') ?></button>
                        <span class="toolbar-sep"></span>
                        <button type="button" data-editor-cmd="undo" title="Undo">↶</button>
                        <button type="button" data-editor-cmd="redo" title="Redo">↷</button>
                        <span class="editor-status" id="editorStatus">Rich text</span>
                    </div>
                    <textarea name="content" id="contentSource" class="editor-source" rows="20" placeholder="Write the story here. Basic HTML is allowed."><?= e($content) ?></textarea>
                    <div id="richEditor" class="rich-editor" contenteditable="true" spellcheck="true" hidden></div>
                </div>
                <p class="editor-help"><?= bp_icon('shield') ?> Content is sanitized before saving. Paste from Word or Google Docs, then check formatting. Images are inserted from the media library.</p>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Discovery</span><h3>Tags & source</h3></div></div>
                <div class="form-grid">
                    <label class="admin-field span-2">Topics <small>Comma-separated, up to 12</small>
                        <input type="text" name="tags" value="<?= e($tagNames) ?>" placeholder="India, Economy, Cricket">
                    </label>
                    <label class="admin-field">Source / inputs
                        <input type="text" name="source_name" value="<?= e($post['source_name'] ?? '') ?>" placeholder="Agency or collaborator (optional)">
                    </label>
                    <label class="admin-field">Language
                        <select name="language">
                            <option value="en" <?= selected($post['language'] ?? 'en', 'en') ?>>English</option>
                            <option value="hi" <?= selected($post['language'] ?? 'en', 'hi') ?>>Hindi</option>
                        </select>
                    </label>
                </div>
            </section>

            <section class="admin-card">
                <details class="admin-details" <?= $post && ($post['meta_title'] || $post['meta_description']) ? 'open' : '' ?>>
                    <summary><span><span class="kicker">Search & social</span><strong>SEO details</strong></span><?= bp_icon('search') ?></summary>
                    <div class="form-grid">
                        <label class="admin-field span-2">Meta title
                            <input type="text" name="meta_title" value="<?= e($post['meta_title'] ?? '') ?>" maxlength="300" placeholder="Defaults to the headline">
                        </label>
                        <label class="admin-field span-2">Meta description
                            <textarea name="meta_description" rows="3" maxlength="500" placeholder="Defaults to the summary"><?= e($post['meta_description'] ?? '') ?></textarea>
                        </label>
                    </div>
                </details>
            </section>
        </div>

        <aside class="post-sidebar">
            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Publishing</span><h3>Status</h3></div></div>
                <label class="admin-field">Visibility
                    <select name="status" id="postStatus">
                        <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled', 'archived' => 'Archived'] as $value => $label): ?>
                            <option value="<?= $value ?>" <?= selected($status, $value) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="admin-field">Publish date <small>Newsroom time (<?= e(setting('timezone_label', 'IST')) ?>)</small>
                    <input type="datetime-local" name="published_at" value="<?= e($publishedLocal) ?>" id="publishedAt">
                </label>
                <p class="field-help">Leave the date blank to publish immediately. Scheduled stories go live automatically at the chosen time.</p>
                <label class="check-row compact">
                    <input type="checkbox" name="is_featured" value="1" <?= checked($post['is_featured'] ?? false) ?>>
                    <span><strong>Feature on homepage</strong><small>Appears in the hero pool.</small></span>
                </label>
                <label class="check-row compact">
                    <input type="checkbox" name="is_breaking" value="1" <?= checked($post['is_breaking'] ?? false) ?>>
                    <span><strong>Breaking news</strong><small>Adds the story to the ticker.</small></span>
                </label>
                <label class="check-row compact">
                    <input type="checkbox" name="allow_comments" value="1" <?= checked($allowComments) ?>>
                    <span><strong>Allow comments</strong><small>Moderated before appearing.</small></span>
                </label>
                <button class="admin-btn admin-btn-primary button-block" type="submit"><?= bp_icon('check') ?> Save story</button>
                <?php if ($post): ?>
                    <p class="save-note">Created <?= e(format_date($post['created_at'], 'd M Y')) ?> · <?= number_format((int) $post['views']) ?> views</p>
                <?php endif; ?>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><div><span class="kicker">Format</span><h3>Story type</h3></div></div>
                <label class="admin-field">Type
                    <select name="content_type" id="contentType">
                        <?php foreach (['article' => 'News article', 'video' => 'Video report', 'audio' => 'Podcast / audio', 'pdf' => 'E-Paper / PDF', 'photo' => 'Photo story'] as $value => $label): ?>
                            <option value="<?= $value ?>" <?= selected($type, $value) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="admin-field">Section
                    <select name="category_id">
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= selected($categoryId, $category['id']) ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="admin-field">Author
                    <select name="author_id">
                        <?php foreach ($authors as $author): ?>
                            <option value="<?= (int) $author['id'] ?>" <?= selected($authorId, $author['id']) ?>><?= e($author['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </section>

            <section class="admin-card media-field-card">
                <div class="admin-card-head"><div><span class="kicker">Visual</span><h3>Featured media</h3></div></div>
                <input type="hidden" name="featured_media_id" id="featuredMediaId" value="<?= (int) ($post['featured_media_id'] ?? 0) ?: '' ?>">
                <div class="media-preview" data-preview="featured" data-kind="<?= e($featuredMedia['kind'] ?? '') ?>">
                    <?php if ($featuredMedia): ?>
                        <?php if ($featuredMedia['kind'] === 'image'): ?>
                            <img src="<?= e($featuredUrl) ?>" alt="<?= e($featuredMedia['alt_text'] ?: 'Featured media preview') ?>">
                        <?php else: ?>
                            <span class="media-preview-file"><?= bp_icon($featuredMedia['kind'] === 'video' ? 'video' : ($featuredMedia['kind'] === 'audio' ? 'mic' : 'file')) ?><span><?= e($featuredMedia['original_name']) ?></span></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="media-preview-empty"><?= bp_icon('image') ?><span>No featured media selected</span></span>
                    <?php endif; ?>
                </div>
                <div class="media-preview-actions">
                    <button class="admin-btn admin-btn-ghost admin-btn-small" type="button" data-open-picker="featured"><?= bp_icon('image') ?> Choose</button>
                    <button class="admin-btn admin-btn-ghost admin-btn-small" type="button" data-remove-media="featured" <?= $featuredMedia ? '' : 'hidden' ?>>Remove</button>
                </div>
                <p class="field-help">Images become the card and hero image. Video and audio files become the inline player.</p>
            </section>

            <section class="admin-card media-field-card">
                <div class="admin-card-head"><div><span class="kicker">Attachment</span><h3>Video, audio or PDF</h3></div></div>
                <input type="hidden" name="attachment_media_id" id="attachmentMediaId" value="<?= (int) ($post['attachment_media_id'] ?? 0) ?: '' ?>">
                <div class="media-preview small" data-preview="attachment" data-kind="<?= e($attachmentMedia['kind'] ?? '') ?>">
                    <?php if ($attachmentMedia): ?>
                        <span class="media-preview-file"><?= bp_icon($attachmentMedia['kind'] === 'video' ? 'video' : ($attachmentMedia['kind'] === 'audio' ? 'mic' : ($attachmentMedia['kind'] === 'pdf' ? 'newspaper' : 'file'))) ?><span><?= e($attachmentMedia['original_name']) ?><small><?= e(human_size((int) $attachmentMedia['size_bytes'])) ?></small></span></span>
                    <?php else: ?>
                        <span class="media-preview-empty"><?= bp_icon('upload') ?><span>No attachment selected</span></span>
                    <?php endif; ?>
                </div>
                <div class="media-preview-actions">
                    <button class="admin-btn admin-btn-ghost admin-btn-small" type="button" data-open-picker="attachment"><?= bp_icon('upload') ?> Choose file</button>
                    <button class="admin-btn admin-btn-ghost admin-btn-small" type="button" data-remove-media="attachment" <?= $attachmentMedia ? '' : 'hidden' ?>>Remove</button>
                </div>
                <p class="field-help">PDF attachments open in the e-paper viewer on the story page.</p>
            </section>

            <?php if ($post): ?>
                <section class="admin-card danger-card">
                    <div class="admin-card-head"><div><span class="kicker">Danger zone</span><h3>Delete story</h3></div></div>
                    <p class="field-help">This permanently removes the story and its comments. Media files stay in the library.</p>
                    <button class="admin-btn admin-btn-danger button-block" type="button" data-submit-delete="deletePostForm"><?= bp_icon('trash') ?> Delete story</button>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</form>

<?php if ($post): ?>
    <form method="post" action="<?= e(url('admin/posts/' . $postId . '/delete')) ?>" id="deletePostForm" hidden>
        <?= csrf_field() ?>
    </form>
<?php endif; ?>

<div class="media-picker" id="mediaPicker" hidden>
    <div class="media-picker-backdrop" data-close-picker></div>
    <div class="media-picker-dialog" role="dialog" aria-modal="true" aria-labelledby="mediaPickerTitle">
        <div class="media-picker-head">
            <div><span class="kicker">Library</span><h2 id="mediaPickerTitle">Choose media</h2></div>
            <button type="button" class="media-picker-close" data-close-picker aria-label="Close"><?= bp_icon('close') ?></button>
        </div>
        <div class="media-picker-tabs" id="mediaPickerTabs">
            <button type="button" class="active" data-picker-kind="all">All</button>
            <button type="button" data-picker-kind="image">Images</button>
            <button type="button" data-picker-kind="video">Video</button>
            <button type="button" data-picker-kind="audio">Audio</button>
            <button type="button" data-picker-kind="pdf">PDF</button>
            <button type="button" data-picker-kind="document">Docs</button>
        </div>
        <div class="media-picker-body" id="mediaPickerGrid">
            <p class="media-picker-loading">Loading media…</p>
        </div>
        <div class="media-picker-foot">
            <span>Need to upload something new?</span>
            <a class="admin-btn admin-btn-ghost admin-btn-small" href="<?= e(url('admin/media')) ?>"><?= bp_icon('upload') ?> Open media library</a>
        </div>
    </div>
</div>
