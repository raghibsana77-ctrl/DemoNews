<?php $queryBase = array_filter(['kind' => $kind !== 'all' ? $kind : null, 'q' => $q ?: null], static fn ($v) => $v !== null); ?>
<div class="admin-page-head">
    <div>
        <span class="kicker">Library</span>
        <h2>Media</h2>
        <p><?= (int) $counts['all'] ?> files · <?= e($uploadMax) ?> upload limit</p>
    </div>
</div>

<section class="admin-card upload-card">
    <div class="upload-zone" data-upload-zone>
        <input type="file" id="mediaFile" name="file" multiple hidden data-upload-input accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/ogg,video/quicktime,audio/mpeg,audio/mp4,audio/wav,audio/ogg,audio/webm,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip">
        <span class="upload-icon"><?= bp_icon('upload') ?></span>
        <h3>Drop files here, or <button type="button" data-browse-media>browse</button></h3>
        <p>Images, video, audio, PDFs and documents. Large files are uploaded in secure chunks.</p>
        <div class="upload-meta">
            <span>Max <?= e($uploadMax) ?></span>
            <span>Allowed: JPG · PNG · WebP · MP4 · WebM · MP3 · WAV · PDF · DOCX · ZIP</span>
        </div>
    </div>
    <div class="upload-progress" id="uploadProgress" hidden>
        <div class="upload-progress-head"><span id="uploadStatus">Uploading…</span><strong id="uploadPercent">0%</strong></div>
        <div class="upload-bar"><span id="uploadBar"></span></div>
        <small id="uploadDetail"></small>
    </div>
</section>

<div class="admin-status-tabs media-tabs">
    <a class="<?= $kind === 'all' ? 'active' : '' ?>" href="<?= e(url('admin/media')) ?>">All <span><?= (int) $counts['all'] ?></span></a>
    <a class="<?= $kind === 'image' ? 'active' : '' ?>" href="<?= e(url('admin/media?kind=image')) ?>">Images <span><?= (int) $counts['image'] ?></span></a>
    <a class="<?= $kind === 'video' ? 'active' : '' ?>" href="<?= e(url('admin/media?kind=video')) ?>">Video <span><?= (int) $counts['video'] ?></span></a>
    <a class="<?= $kind === 'audio' ? 'active' : '' ?>" href="<?= e(url('admin/media?kind=audio')) ?>">Audio <span><?= (int) $counts['audio'] ?></span></a>
    <a class="<?= $kind === 'pdf' ? 'active' : '' ?>" href="<?= e(url('admin/media?kind=pdf')) ?>">PDF <span><?= (int) $counts['pdf'] ?></span></a>
    <a class="<?= $kind === 'document' ? 'active' : '' ?>" href="<?= e(url('admin/media?kind=document')) ?>">Docs <span><?= (int) $counts['document'] ?></span></a>
</div>

<section class="admin-card">
    <form class="admin-filter-bar" method="get" action="<?= e(url('admin/media')) ?>">
        <?php if ($kind !== 'all'): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>
        <label class="admin-search-field"><?= bp_icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search file name, alt text or caption…"></label>
        <button class="admin-btn" type="submit">Search</button>
        <?php if ($queryBase): ?><a class="admin-text-link" href="<?= e(url('admin/media')) ?>">Clear</a><?php endif; ?>
    </form>

    <?php if ($items): ?>
        <div class="media-library-grid">
            <?php foreach ($items as $media): ?>
                <article class="media-item">
                    <div class="media-thumb">
                        <?php if ($media['kind'] === 'image'): ?>
                            <img src="<?= e(media_url((int) $media['id'])) ?>" alt="<?= e($media['alt_text'] ?: $media['original_name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="media-big-icon"><?= bp_icon($media['kind'] === 'video' ? 'video' : ($media['kind'] === 'audio' ? 'mic' : ($media['kind'] === 'pdf' ? 'newspaper' : 'file'))) ?></span>
                        <?php endif; ?>
                        <span class="media-kind"><?= e(ucfirst($media['kind'])) ?></span>
                    </div>
                    <div class="media-item-body">
                        <strong title="<?= e($media['original_name']) ?>"><?= e(excerpt_text($media['original_name'], 38)) ?></strong>
                        <span class="media-meta"><?= e(human_size((int) $media['size_bytes'])) ?><?= $media['width'] ? ' · ' . (int) $media['width'] . '×' . (int) $media['height'] : '' ?> · <?= e(format_date($media['created_at'], 'd M Y')) ?></span>
                        <?php if ($media['alt_text']): ?><p><?= e(excerpt_text($media['alt_text'], 80)) ?></p><?php endif; ?>
                        <div class="media-actions">
                            <button type="button" class="admin-btn admin-btn-ghost admin-btn-small" data-copy-text="<?= e(url('media/' . $media['id'])) ?>"><?= bp_icon('copy') ?> Copy URL</button>
                            <a class="admin-btn admin-btn-ghost admin-btn-small" href="<?= e(media_url((int) $media['id'])) ?>" target="_blank" rel="noopener"><?= bp_icon('external') ?> Open</a>
                        </div>
                        <details class="media-edit">
                            <summary><?= bp_icon('edit') ?> Edit details</summary>
                            <form method="post" action="<?= e(url('admin/media/' . $media['id'] . '/update')) ?>" class="stack-form compact-form">
                                <?= csrf_field() ?>
                                <label>Alt text<input type="text" name="alt_text" value="<?= e($media['alt_text']) ?>" maxlength="400" placeholder="Describe the image for accessibility"></label>
                                <label>Caption<input type="text" name="caption" value="<?= e($media['caption']) ?>" maxlength="800"></label>
                                <button class="admin-btn admin-btn-small" type="submit">Save details</button>
                            </form>
                            <form method="post" action="<?= e(url('admin/media/' . $media['id'] . '/delete')) ?>" class="delete-media-form">
                                <?= csrf_field() ?>
                                <button class="admin-btn admin-btn-danger admin-btn-small" type="submit" data-confirm="Delete this file? Any story using it will lose the media."><?= bp_icon('trash') ?> Delete file</button>
                            </form>
                        </details>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php \App\Core\View::partial('pagination', ['pager' => $pager, 'query' => $queryBase]); ?>
    <?php else: ?>
        <div class="admin-empty-state">
            <?= bp_icon('image') ?>
            <h3>No media found</h3>
            <p>Upload an image, video, podcast or PDF to get started.</p>
        </div>
    <?php endif; ?>
</section>

<div class="upload-config" data-upload-config data-chunk-size="<?= (int) $chunkSize ?>" data-max-bytes="<?= (int) \App\Core\Uploader::maxBytes() ?>" data-csrf="<?= e(\App\Core\Csrf::token()) ?>" data-endpoint="<?= e(url('admin/media/upload')) ?>" data-init-endpoint="<?= e(url('admin/media/chunk/init')) ?>" data-chunk-endpoint="<?= e(url('admin/media/chunk')) ?>" data-complete-endpoint="<?= e(url('admin/media/chunk/complete')) ?>" hidden></div>
