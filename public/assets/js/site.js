/* BharatPulse — public site interactions (no dependencies). */
(() => {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    /* ── Mobile navigation ───────────────────────────────────────────────── */
    const navToggle = $('[data-nav-toggle]');
    const siteNav = $('#site-nav');
    if (navToggle && siteNav) {
        navToggle.addEventListener('click', () => {
            const open = siteNav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        });
    }

    /* ── Search drawer ───────────────────────────────────────────────────── */
    const drawer = $('#searchDrawer');
    const openSearch = (event) => {
        if (!drawer) return;
        event?.preventDefault();
        drawer.hidden = false;
        document.body.classList.add('search-open');
        window.setTimeout(() => {
            const input = $('#drawer-search');
            input?.focus();
            input?.select();
        }, 30);
    };
    const closeSearch = () => {
        if (!drawer || drawer.hidden) return;
        drawer.hidden = true;
        document.body.classList.remove('search-open');
    };

    $$('[data-open-search]').forEach((btn) => btn.addEventListener('click', openSearch));
    $$('[data-close-search]').forEach((btn) => btn.addEventListener('click', closeSearch));
    drawer?.addEventListener('click', (event) => {
        if (event.target === drawer) closeSearch();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSearch();
            if (siteNav?.classList.contains('is-open')) {
                siteNav.classList.remove('is-open');
                navToggle?.setAttribute('aria-expanded', 'false');
            }
        }
    });

    /* ── Dismiss flashes ─────────────────────────────────────────────────── */
    $$('[data-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const flash = btn.closest('.flash, .admin-flash, .admin-flash-stack > *');
            if (flash) {
                flash.style.opacity = '0';
                flash.style.transform = 'translateY(-4px)';
                window.setTimeout(() => flash.remove(), 160);
            }
        });
    });

    /* ── Back to top ─────────────────────────────────────────────────────── */
    const backToTop = $('[data-back-to-top]');
    if (backToTop) {
        const sync = () => backToTop.classList.toggle('visible', window.scrollY > 700);
        window.addEventListener('scroll', sync, { passive: true });
        sync();
        backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    /* ── Copy link ───────────────────────────────────────────────────────── */
    $$('[data-copy-url]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.getAttribute('data-copy-url') || window.location.href;
            const label = btn.querySelector('span');
            const original = label?.textContent || '';
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(value);
                } else {
                    const temp = document.createElement('textarea');
                    temp.value = value;
                    temp.setAttribute('readonly', '');
                    temp.style.position = 'fixed';
                    temp.style.left = '-9999px';
                    document.body.appendChild(temp);
                    temp.select();
                    document.execCommand('copy');
                    temp.remove();
                }
                if (label) {
                    label.textContent = 'Copied';
                    window.setTimeout(() => { label.textContent = original; }, 1800);
                }
            } catch {
                window.prompt('Copy this link:', value);
            }
        });
    });

    /* ── Native share ────────────────────────────────────────────────────── */
    const nativeShare = $('[data-share-native]');
    nativeShare?.addEventListener('click', async () => {
        if (!navigator.share) {
            window.prompt('Copy this link:', window.location.href);
            return;
        }
        try {
            await navigator.share({
                title: document.title,
                text: document.querySelector('meta[name="description"]')?.content || '',
                url: window.location.href,
            });
        } catch {
            /* user dismissed */
        }
    });

    /* ── Comment replies ─────────────────────────────────────────────────── */
    const replyInput = $('#commentParent');
    const replyIndicator = $('#replyIndicator');
    const replyName = $('#replyName');
    $$('[data-reply-to]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!replyInput || !replyIndicator) return;
            replyInput.value = btn.getAttribute('data-reply-to') || '';
            if (replyName) replyName.textContent = btn.getAttribute('data-reply-name') || 'this comment';
            replyIndicator.hidden = false;
            const form = $('#commentForm');
            form?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.setTimeout(() => form?.querySelector('textarea[name="body"]')?.focus(), 320);
        });
    });
    $$('[data-cancel-reply]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (replyInput) replyInput.value = '';
            if (replyIndicator) replyIndicator.hidden = true;
        });
    });

    /* ── Password strength meter ─────────────────────────────────────────── */
    const passwordInput = $('[data-password-strength]');
    const meter = $('.password-meter');
    if (passwordInput && meter) {
        const score = (value) => {
            let points = 0;
            if (value.length >= 10) points++;
            if (/[a-z]/i.test(value) && /\d/.test(value)) points++;
            if (/[^a-z0-9]/i.test(value)) points++;
            if (value.length >= 14) points++;
            return Math.min(4, points);
        };
        passwordInput.addEventListener('input', () => {
            meter.setAttribute('data-score', String(score(passwordInput.value)));
        });
    }

    /* ── Ticker pause on hover is CSS; reduce long ticker duplication ────── */
})();
