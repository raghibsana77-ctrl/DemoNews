/* BharatPulse — admin panel interactions (no dependencies). */
(() => {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content
        || $('.upload-config')?.dataset.csrf
        || $('input[name="_token"]')?.value
        || '';

    /* ── Mobile sidebar ──────────────────────────────────────────────────── */
    const menuBtn = $('[data-admin-menu]');
    const backdrop = $('[data-admin-backdrop]');
    const sidebar = $('#adminSidebar');
    const closeSidebar = () => {
        document.body.classList.remove('sidebar-open');
        if (backdrop) backdrop.hidden = true;
        menuBtn?.setAttribute('aria-expanded', 'false');
    };
    menuBtn?.addEventListener('click', () => {
        const open = !document.body.classList.contains('sidebar-open');
        document.body.classList.toggle('sidebar-open', open);
        if (backdrop) backdrop.hidden = !open;
        menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    backdrop?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSidebar(); });

    /* ── Flash dismissal ─────────────────────────────────────────────────── */
    $$('[data-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.closest('.admin-flash, .flash');
            if (!target) return;
            target.style.opacity = '0';
            window.setTimeout(() => target.remove(), 160);
        });
    });

    /* ── Destructive confirmations ───────────────────────────────────────── */
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-confirm]');
        if (!trigger) return;
        if (trigger.closest('form') || trigger.tagName === 'BUTTON') {
            if (!window.confirm(trigger.getAttribute('data-confirm'))) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }
    }, true);

    $$('[data-submit-delete]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = document.getElementById(btn.getAttribute('data-submit-delete') || '');
            if (!form) return;
            if (window.confirm('Delete this item permanently? This cannot be undone.')) {
                form.requestSubmit();
            }
        });
    });

    /* ── Copy buttons ────────────────────────────────────────────────────── */
    $$('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy-text') || '';
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const t = document.createElement('textarea');
                    t.value = text;
                    t.style.position = 'fixed';
                    t.style.left = '-9999px';
                    document.body.appendChild(t);
                    t.select();
                    document.execCommand('copy');
                    t.remove();
                }
                const original = btn.innerHTML;
                btn.textContent = 'Copied';
                window.setTimeout(() => { btn.innerHTML = original; }, 1500);
            } catch {
                window.prompt('Copy this URL:', text);
            }
        });
    });

    /* ── Slug generation ─────────────────────────────────────────────────── */
    const headline = $('[data-headline]');
    const slugInput = $('[data-slug]');
    if (headline && slugInput) {
        let manual = slugInput.value.trim() !== '';
        const slugify = (value) => value
            .toLowerCase()
            .normalize('NFKD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 180);
        slugInput.addEventListener('input', () => { manual = slugInput.value.trim() !== ''; });
        headline.addEventListener('input', () => {
            if (!manual) slugInput.value = slugify(headline.value).slice(0, 120);
        });
        const form = headline.closest('form');
        form?.addEventListener('submit', () => {
            if (!slugInput.value.trim()) slugInput.value = slugify(headline.value).slice(0, 120);
        });
    }

    /* ── Rich text editors ───────────────────────────────────────────────── */
    const editors = [];
    $$('.editor-shell').forEach((shell, index) => {
        const source = $('.editor-source', shell);
        const rich = $('.rich-editor', shell);
        const toolbar = $('.editor-toolbar', shell);
        const status = $('.editor-status', shell);
        if (!source || !rich || !toolbar) return;

        rich.id = rich.id || `richEditor${index + 1}`;
        rich.innerHTML = source.value;
        toolbar.hidden = false;
        source.hidden = true;
        rich.hidden = false;

        let visual = true;
        const sync = () => { if (visual) source.value = rich.innerHTML; };
        rich.addEventListener('input', sync);
        rich.addEventListener('blur', sync);

        const toggle = () => {
            visual = !visual;
            if (visual) {
                rich.innerHTML = source.value;
                source.hidden = true;
                rich.hidden = false;
                toolbar.hidden = false;
                if (status) status.textContent = 'Rich text';
                rich.focus();
            } else {
                sync();
                rich.hidden = true;
                source.hidden = false;
                toolbar.hidden = true;
                if (status) status.textContent = 'HTML';
                source.focus();
            }
        };
        status?.addEventListener('click', toggle);
        if (status) {
            status.style.cursor = 'pointer';
            status.title = 'Toggle HTML source';
        }

        toolbar.addEventListener('mousedown', (event) => {
            if (event.target.closest('button')) event.preventDefault();
        });

        $$('button', toolbar).forEach((button) => {
            button.addEventListener('click', () => {
                if (!visual) return;
                rich.focus();
                const cmd = button.getAttribute('data-editor-cmd');
                const block = button.getAttribute('data-editor-block');
                const list = button.getAttribute('data-editor-list');
                if (cmd) {
                    document.execCommand(cmd, false);
                } else if (block) {
                    document.execCommand('formatBlock', false, block);
                } else if (list) {
                    document.execCommand(list, false);
                } else if (button.hasAttribute('data-editor-link')) {
                    const url = window.prompt('Link URL:', 'https://');
                    if (url && url !== 'https://') document.execCommand('createLink', false, url);
                } else if (button.hasAttribute('data-insert-media')) {
                    openPicker('insert', (item) => {
                        if (item.kind !== 'image') {
                            window.alert('Only images can be inserted into the story body.');
                            return;
                        }
                        const caption = item.caption ? `<figcaption>${escapeHtml(item.caption)}</figcaption>` : '';
                        document.execCommand('insertHTML', false,
                            `<figure><img src="${escapeAttr(item.url)}" alt="${escapeAttr(item.alt || item.name)}" loading="lazy">${caption}</figure><p><br></p>`);
                        sync();
                    });
                }
                sync();
            });
        });

        const form = shell.closest('form');
        form?.addEventListener('submit', sync);

        editors.push({ shell, source, rich, sync });
    });

    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
    const escapeAttr = escapeHtml;

    /* ── Media picker ────────────────────────────────────────────────────── */
    const picker = $('#mediaPicker');
    const pickerGrid = $('#mediaPickerGrid');
    const pickerTabs = $('#mediaPickerTabs');
    let pickerTarget = null;
    let pickerCallback = null;
    let pickerKind = 'all';
    let pickerSelection = null;

    const pickerEndpoint = () => {
        const base = document.querySelector('.upload-config')?.dataset.endpoint || '';
        const root = base ? base.replace(/\/admin\/media\/upload$/, '') : '';
        return `${root}/admin/media/picker`;
    };

    const renderPicker = (items) => {
        if (!pickerGrid) return;
        if (!items.length) {
            pickerGrid.innerHTML = '<p class="media-picker-loading">No media of this type yet. Upload something in the media library.</p>';
            return;
        }
        pickerGrid.innerHTML = '';
        items.forEach((item) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'picker-item';
            const thumb = item.kind === 'image'
                ? `<img src="${escapeAttr(item.url)}" alt="${escapeAttr(item.alt || item.name)}" loading="lazy">`
                : `<span class="picker-file">${fileIcon(item.kind)}</span>`;
            button.innerHTML = `${thumb}<span>${escapeHtml(item.name)}<br><small>${escapeHtml(item.size)}</small></span>`;
            button.addEventListener('click', () => {
                if (pickerCallback) {
                    pickerCallback(item);
                } else {
                    applyPickedMedia(pickerTarget, item);
                }
                closePicker();
            });
            pickerGrid.appendChild(button);
        });
    };

    const fileIcon = (kind) => {
        const icons = {
            video: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="14" height="14" rx="2"/><path d="m16 10 6-3v10l-6-3z"/></svg>',
            audio: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>',
            pdf: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5M9 13h6M9 17h6"/></svg>',
            image: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 17 5-5 4 4 3-3 4 4"/></svg>',
        };
        return icons[kind] || '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5"/></svg>';
    };

    const loadPicker = async (kind) => {
        pickerKind = kind;
        if (!pickerGrid) return;
        pickerGrid.innerHTML = '<p class="media-picker-loading">Loading media…</p>';
        try {
            const response = await fetch(`${pickerEndpoint()}?kind=${encodeURIComponent(kind)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error('Could not load the library.');
            const data = await response.json();
            renderPicker(data.items || []);
        } catch (error) {
            pickerGrid.innerHTML = `<p class="media-picker-loading">${escapeHtml(error.message)}</p>`;
        }
    };

    const openPicker = (target, callback = null) => {
        if (!picker) return;
        pickerTarget = target === 'insert' ? null : target;
        pickerCallback = callback;
        pickerSelection = null;
        picker.hidden = false;
        document.body.style.overflow = 'hidden';
        if (pickerTabs) {
            $$('button', pickerTabs).forEach((b) => b.classList.toggle('active', b.getAttribute('data-picker-kind') === 'all'));
        }
        loadPicker('all');
    };

    const closePicker = () => {
        if (!picker) return;
        picker.hidden = true;
        document.body.style.overflow = '';
        pickerTarget = null;
        pickerCallback = null;
        pickerSelection = null;
    };

    $$('[data-open-picker]').forEach((btn) => {
        btn.addEventListener('click', () => openPicker(btn.getAttribute('data-open-picker')));
    });
    $$('[data-close-picker]').forEach((btn) => btn.addEventListener('click', closePicker));
    picker?.addEventListener('click', (event) => { if (event.target === picker) closePicker(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && picker && !picker.hidden) closePicker(); });

    pickerTabs?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-picker-kind]');
        if (!btn) return;
        $$('button', pickerTabs).forEach((b) => b.classList.toggle('active', b === btn));
        loadPicker(btn.getAttribute('data-picker-kind'));
    });

    const applyPickedMedia = (target, item) => {
        if (!target) return;
        const input = document.getElementById(target === 'featured' ? 'featuredMediaId' : 'attachmentMediaId');
        if (input) input.value = String(item.id);
        const preview = document.querySelector(`[data-preview="${target}"]`);
        if (preview) {
            if (item.kind === 'image') {
                preview.innerHTML = `<img src="${escapeAttr(item.url)}" alt="${escapeAttr(item.alt || item.name)}">`;
            } else {
                preview.innerHTML = `<span class="media-preview-file">${fileIcon(item.kind)}<span>${escapeHtml(item.name)}<small>${escapeHtml(item.size)}</small></span></span>`;
            }
            preview.dataset.kind = item.kind;
        }
        const remove = document.querySelector(`[data-remove-media="${target}"]`);
        if (remove) remove.hidden = false;
    };

    $$('[data-remove-media]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-remove-media');
            const input = document.getElementById(target === 'featured' ? 'featuredMediaId' : 'attachmentMediaId');
            if (input) input.value = '';
            const preview = document.querySelector(`[data-preview="${target}"]`);
            if (preview) {
                preview.innerHTML = `<span class="media-preview-empty">${fileIcon('image')}<span>No ${target === 'featured' ? 'featured media' : 'attachment'} selected</span></span>`;
                preview.dataset.kind = '';
            }
            btn.hidden = true;
        });
    });

    /* ── Chunked media uploader ──────────────────────────────────────────── */
    const zone = $('[data-upload-zone]');
    const config = $('[data-upload-config]');
    if (zone && config) {
        const input = zone.querySelector('[data-upload-input]');
        const progress = $('#uploadProgress');
        const bar = $('#uploadBar');
        const percent = $('#uploadPercent');
        const statusText = $('#uploadStatus');
        const detail = $('#uploadDetail');
        const token = config.dataset.csrf || csrf();
        const maxBytes = Number(config.dataset.maxBytes || 0);
        let busy = false;

        const setProgress = (fraction, text, note = '') => {
            if (progress) progress.hidden = false;
            if (bar) bar.style.width = `${Math.round(fraction * 100)}%`;
            if (percent) percent.textContent = `${Math.round(fraction * 100)}%`;
            if (statusText) statusText.textContent = text;
            if (detail) detail.textContent = note;
        };

        const postForm = (url, data) => fetch(url, {
            method: 'POST',
            body: data,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        }).then(async (response) => {
            let payload;
            try {
                payload = await response.json();
            } catch {
                throw new Error('The server returned an unexpected response.');
            }
            if (!response.ok || !payload.ok) throw new Error(payload.error || 'Upload failed.');
            return payload;
        });

        const uploadFile = async (file, overallBase, overallShare) => {
            if (maxBytes && file.size > maxBytes) {
                throw new Error(`${file.name} is larger than the upload limit.`);
            }
            const init = new FormData();
            init.append('_token', token);
            init.append('file_name', file.name);
            init.append('file_size', String(file.size));
            const session = await postForm(config.dataset.initEndpoint, init);

            const chunkSize = session.chunkSize;
            const chunks = session.chunks;
            for (let index = 0; index < chunks; index += 1) {
                const start = index * chunkSize;
                const blob = file.slice(start, Math.min(start + chunkSize, file.size));
                const chunk = new FormData();
                chunk.append('_token', token);
                chunk.append('upload_id', session.uploadId);
                chunk.append('index', String(index));
                chunk.append('chunk', blob, `${file.name}.part`);
                await postForm(config.dataset.chunkEndpoint, chunk);
                const within = (index + 1) / chunks;
                setProgress(overallBase + within * overallShare, 'Uploading…',
                    `${file.name} · chunk ${index + 1} of ${chunks}`);
            }

            const complete = new FormData();
            complete.append('_token', token);
            complete.append('upload_id', session.uploadId);
            complete.append('total', String(chunks));
            complete.append('alt_text', '');
            complete.append('caption', '');
            return postForm(config.dataset.completeEndpoint, complete);
        };

        const handleFiles = async (files) => {
            if (busy || !files.length) return;
            busy = true;
            zone.classList.remove('is-dragover');
            let done = 0;
            try {
                for (const file of files) {
                    setProgress(done / files.length, 'Preparing…', file.name);
                    await uploadFile(file, done / files.length, 1 / files.length);
                    done += 1;
                }
                setProgress(1, 'Upload complete', `${done} file${done === 1 ? '' : 's'} added to the library.`);
                window.setTimeout(() => window.location.reload(), 900);
            } catch (error) {
                setProgress(done / Math.max(1, files.length), 'Upload failed', error.message);
                busy = false;
            }
        };

        zone.addEventListener('click', (event) => {
            if (event.target.closest('button') || event.target === zone) input?.click();
        });
        zone.querySelector('[data-browse-media]')?.addEventListener('click', (event) => {
            event.stopPropagation();
            input?.click();
        });
        input?.addEventListener('change', () => {
            handleFiles(Array.from(input.files || []));
            input.value = '';
        });
        ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (event) => {
            event.preventDefault();
            zone.classList.add('is-dragover');
        }));
        ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, (event) => {
            event.preventDefault();
            if (type === 'dragleave' && zone.contains(event.relatedTarget)) return;
            zone.classList.remove('is-dragover');
        }));
        zone.addEventListener('drop', (event) => {
            const files = Array.from(event.dataTransfer?.files || []);
            if (files.length) handleFiles(files);
        });
    }
})();
