<!-- Komponen Reusable Notifikasi & Dialog Konfirmasi MIC -->
<div id="mic-toast-container" class="fixed top-5 right-5 z-[1070] flex flex-col gap-3 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none" aria-live="polite"></div>

<div id="mic-dialog-modal" class="mic-dialog-overlay" role="dialog" aria-modal="true" aria-labelledby="mic-dialog-title" aria-hidden="true">
    <div class="mic-dialog-box">
        <div class="mic-dialog-accent" aria-hidden="true"></div>
        <div class="mic-dialog-header">
            <div id="mic-dialog-icon-wrap" class="mic-dialog-icon" aria-hidden="true">
                <i id="mic-dialog-icon" class="fa-solid fa-circle-question"></i>
            </div>
            <div class="mic-dialog-heading">
                <span id="mic-dialog-eyebrow" class="mic-dialog-eyebrow">Konfirmasi Sistem MIC</span>
                <h3 id="mic-dialog-title" class="mic-dialog-title">Konfirmasi Tindakan</h3>
            </div>
            <button type="button" id="mic-dialog-close" class="mic-dialog-close" aria-label="Tutup dialog">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="mic-dialog-body">
            <p id="mic-dialog-message" class="mic-dialog-message"></p>
        </div>
        <div class="mic-dialog-footer">
            <button type="button" id="mic-dialog-cancel" class="mic-dialog-btn mic-dialog-btn--cancel">
                <i class="fa-solid fa-xmark"></i>
                <span id="mic-dialog-cancel-text">Batal</span>
            </button>
            <button type="button" id="mic-dialog-confirm" class="mic-dialog-btn mic-dialog-btn--confirm">
                <i id="mic-dialog-confirm-icon" class="fa-solid fa-check"></i>
                <span id="mic-dialog-confirm-text">Ya, Lanjutkan</span>
            </button>
        </div>
    </div>
</div>

<style>
    .mic-dialog-overlay {
        position: fixed;
        inset: 0;
        z-index: 1065;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background-color: rgba(15, 35, 28, 0.58);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        overflow-y: auto;
    }

    .mic-dialog-overlay.is-open {
        display: flex;
        animation: micDialogFadeIn 0.16s ease-out both;
    }

    .mic-dialog-overlay.is-open .mic-dialog-box {
        animation: micDialogPopIn 0.2s ease-out both;
    }

    @keyframes micDialogFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes micDialogPopIn {
        from { opacity: 0; transform: translateY(-10px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .mic-dialog-box {
        width: 100%;
        max-width: 28rem;
        background-color: #F7F5ED;
        border: 1.5px solid rgba(198, 164, 91, 0.65);
        border-radius: 1.5rem;
        box-shadow: 0 28px 65px -18px rgba(23, 77, 58, 0.45), 0 10px 24px rgba(39, 53, 47, 0.14);
        overflow: hidden;
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: #27352F;
    }

    .mic-dialog-accent {
        height: 6px;
        background: linear-gradient(90deg, #174D3A 0%, #246a52 55%, #C6A45B 100%);
    }

    .mic-dialog-header {
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        padding: 1.35rem 1.35rem 0.75rem;
    }

    .mic-dialog-icon {
        width: 3rem;
        height: 3rem;
        flex: 0 0 3rem;
        border-radius: 0.95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: #174D3A;
        border: 2px solid #C6A45B;
        color: #C6A45B;
        font-size: 1.15rem;
    }

    .mic-dialog-icon.is-danger {
        background-color: #991b1b;
        border-color: #fca5a5;
        color: #ffffff;
    }

    .mic-dialog-icon.is-warning {
        background-color: #C6A45B;
        border-color: #174D3A;
        color: #27352F;
    }

    .mic-dialog-icon.is-success {
        background-color: #174D3A;
        border-color: #C6A45B;
        color: #ffffff;
    }

    .mic-dialog-heading {
        flex: 1 1 auto;
        min-width: 0;
    }

    .mic-dialog-eyebrow {
        display: block;
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #174D3A;
        opacity: 0.8;
        margin-bottom: 0.25rem;
    }

    .mic-dialog-title {
        margin: 0;
        font-family: 'Playfair Display', serif;
        font-size: 1.2rem;
        font-weight: 800;
        color: #174D3A;
        line-height: 1.25;
    }

    .mic-dialog-close {
        width: 2rem;
        height: 2rem;
        border-radius: 999px;
        border: 0;
        background: rgba(23, 77, 58, 0.08);
        color: #174D3A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.2s ease, transform 0.2s ease;
        flex: 0 0 2rem;
    }

    .mic-dialog-close:hover {
        background: rgba(23, 77, 58, 0.16);
        transform: rotate(90deg);
    }

    .mic-dialog-body {
        padding: 0.25rem 1.35rem 1.15rem;
    }

    .mic-dialog-message {
        margin: 0;
        font-size: 0.875rem;
        line-height: 1.6;
        color: #27352F;
        white-space: pre-line;
    }

    .mic-dialog-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.65rem;
        padding: 0.25rem 1.35rem 1.35rem;
    }

    .mic-dialog-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        min-height: 42px;
        padding: 0.65rem 1.15rem;
        border-radius: 0.85rem;
        font-size: 0.8rem;
        font-weight: 800;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.18s ease;
    }

    .mic-dialog-btn--cancel {
        background-color: #DCE8DF;
        border-color: rgba(23, 77, 58, 0.22);
        color: #27352F;
    }

    .mic-dialog-btn--cancel:hover {
        background-color: #c9ddd0;
    }

    .mic-dialog-btn--confirm {
        background-color: #174D3A;
        color: #FFFFFF;
        box-shadow: 0 8px 18px -8px rgba(23, 77, 58, 0.6);
    }

    .mic-dialog-btn--confirm:hover {
        background-color: #123c2d;
        transform: translateY(-1px);
    }

    .mic-dialog-btn--confirm.is-danger {
        background-color: #b91c1c;
    }

    .mic-dialog-btn--confirm.is-danger:hover {
        background-color: #991b1b;
    }

    @media (max-width: 480px) {
        .mic-dialog-overlay {
            padding: 0.75rem;
        }
        .mic-dialog-box {
            max-height: calc(100dvh - 1.5rem);
            overflow-y: auto;
        }
        .mic-dialog-footer {
            flex-direction: column-reverse;
        }
        .mic-dialog-btn {
            width: 100%;
            min-height: 44px;
        }
    }
</style>

<script>
(function () {
    'use strict';

    const modal = document.getElementById('mic-dialog-modal');
    const iconWrap = document.getElementById('mic-dialog-icon-wrap');
    const iconEl = document.getElementById('mic-dialog-icon');
    const eyebrowEl = document.getElementById('mic-dialog-eyebrow');
    const titleEl = document.getElementById('mic-dialog-title');
    const messageEl = document.getElementById('mic-dialog-message');
    const cancelBtn = document.getElementById('mic-dialog-cancel');
    const cancelText = document.getElementById('mic-dialog-cancel-text');
    const confirmBtn = document.getElementById('mic-dialog-confirm');
    const confirmText = document.getElementById('mic-dialog-confirm-text');
    const confirmIcon = document.getElementById('mic-dialog-confirm-icon');
    const closeBtn = document.getElementById('mic-dialog-close');
    const toastContainer = document.getElementById('mic-toast-container');

    let resolver = null;
    let lastFocused = null;

    const TYPE_META = {
        success: { eyebrow: 'Berhasil', title: 'Berhasil', icon: 'fa-solid fa-circle-check', iconClass: 'is-success' },
        error:   { eyebrow: 'Terjadi Kesalahan', title: 'Gagal', icon: 'fa-solid fa-circle-xmark', iconClass: 'is-danger' },
        danger:  { eyebrow: 'Konfirmasi Hapus / Penting', title: 'Konfirmasi Tindakan', icon: 'fa-solid fa-triangle-exclamation', iconClass: 'is-danger' },
        warning: { eyebrow: 'Peringatan', title: 'Perhatian', icon: 'fa-solid fa-triangle-exclamation', iconClass: 'is-warning' },
        info:    { eyebrow: 'Informasi', title: 'Informasi Sistem', icon: 'fa-solid fa-circle-info', iconClass: '' },
        confirm: { eyebrow: 'Konfirmasi Tindakan', title: 'Konfirmasi', icon: 'fa-solid fa-circle-question', iconClass: '' },
    };

    function closeDialog(result) {
        if (!modal || !modal.classList.contains('is-open')) {
            return;
        }
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        document.removeEventListener('keydown', onKeyDown);

        const done = resolver;
        resolver = null;

        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus({ preventScroll: true });
        }
        lastFocused = null;

        if (typeof done === 'function') {
            done(result);
        }
    }

    function onKeyDown(e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            closeDialog(false);
        }
    }

    function openDialog(opts, isConfirmMode) {
        if (!modal) {
            return Promise.resolve(false);
        }

        const type = opts.danger ? 'danger' : (opts.type || (isConfirmMode ? 'confirm' : 'info'));
        const meta = TYPE_META[type] || TYPE_META.confirm;

        lastFocused = document.activeElement;
        iconWrap.className = 'mic-dialog-icon ' + (meta.iconClass || '');
        iconEl.className = meta.icon;
        eyebrowEl.textContent = opts.eyebrow || meta.eyebrow;
        titleEl.textContent = opts.title || meta.title;
        messageEl.textContent = opts.message || '';

        cancelBtn.style.display = isConfirmMode ? 'inline-flex' : 'none';
        cancelText.textContent = opts.cancelText || 'Batal';
        confirmText.textContent = opts.confirmText || (isConfirmMode ? 'Ya, Lanjutkan' : 'Saya Mengerti');
        confirmIcon.className = opts.confirmIcon || (type === 'danger' ? 'fa-solid fa-trash-can' : 'fa-solid fa-check');
        confirmBtn.className = 'mic-dialog-btn mic-dialog-btn--confirm' + (type === 'danger' || opts.danger ? ' is-danger' : '');

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        document.addEventListener('keydown', onKeyDown);

        window.requestAnimationFrame(function () {
            confirmBtn.focus({ preventScroll: true });
        });

        return new Promise(function (resolve) {
            resolver = resolve;
        });
    }

    if (confirmBtn) confirmBtn.addEventListener('click', function () { closeDialog(true); });
    if (cancelBtn) cancelBtn.addEventListener('click', function () { closeDialog(false); });
    if (closeBtn) closeBtn.addEventListener('click', function () { closeDialog(false); });
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeDialog(false);
        });
    }

    window.addEventListener('pageshow', function () {
        if (modal && modal.classList.contains('is-open')) {
            closeDialog(false);
        } else {
            document.body.style.overflow = '';
        }
    });

    function showToast(opts) {
        if (!toastContainer) return;
        const type = opts.type || 'info';
        const palette = {
            success: 'border-pesantren-primary bg-pesantren-ivory text-pesantren-charcoal',
            error:   'border-rose-700 bg-pesantren-ivory text-rose-900',
            warning: 'border-pesantren-gold bg-pesantren-ivory text-pesantren-charcoal',
            info:    'border-pesantren-primary bg-pesantren-sage text-pesantren-charcoal',
        };
        const iconMap = {
            success: 'fa-solid fa-circle-check text-pesantren-primary',
            error:   'fa-solid fa-circle-xmark text-rose-700',
            warning: 'fa-solid fa-triangle-exclamation text-pesantren-gold',
            info:    'fa-solid fa-circle-info text-pesantren-primary',
        };

        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto rounded-2xl border-l-4 shadow-xl p-4 flex items-start gap-3 transition-all duration-300 ' + (palette[type] || palette.info);
        toast.innerHTML =
            '<i class="' + (iconMap[type] || iconMap.info) + ' text-lg mt-0.5 shrink-0"></i>' +
            '<div class="flex-1 min-w-0">' +
                (opts.title ? '<p class="text-xs font-extrabold uppercase tracking-wider mb-0.5">' + escapeHtml(opts.title) + '</p>' : '') +
                '<p class="text-xs sm:text-sm font-semibold leading-snug">' + escapeHtml(opts.message || '') + '</p>' +
            '</div>' +
            '<button type="button" class="text-pesantren-charcoal/60 hover:text-pesantren-charcoal text-xs p-1" aria-label="Tutup">' +
                '<i class="fa-solid fa-xmark"></i>' +
            '</button>';

        toast.querySelector('button').addEventListener('click', function () {
            toast.remove();
        });

        toastContainer.appendChild(toast);
        const duration = typeof opts.duration === 'number' ? opts.duration : 4500;
        if (duration > 0) {
            setTimeout(function () {
                if (toast.isConnected) toast.remove();
            }, duration);
        }
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    window.micDialog = {
        confirm: function (opts) {
            const payload = typeof opts === 'string' ? { message: opts } : (opts || {});
            return openDialog(payload, true);
        },
        alert: function (opts) {
            const payload = typeof opts === 'string' ? { message: opts } : (opts || {});
            return openDialog(payload, false);
        },
        toast: showToast,
    };

    // Intersepsi deklaratif untuk semua <form data-mic-confirm="...">
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const message = form.getAttribute('data-mic-confirm');
        if (!message) return;

        if (form.dataset.micConfirmed === '1') {
            delete form.dataset.micConfirmed;
            return;
        }

        event.preventDefault();
        window.micDialog.confirm({
            type: form.getAttribute('data-mic-confirm-type') || 'confirm',
            danger: form.getAttribute('data-mic-confirm-danger') === '1',
            title: form.getAttribute('data-mic-confirm-title') || 'Konfirmasi Tindakan',
            message: message,
            confirmText: form.getAttribute('data-mic-confirm-ok') || 'Ya, Lanjutkan',
            cancelText: form.getAttribute('data-mic-confirm-cancel') || 'Batal',
        }).then(function (ok) {
            if (ok) {
                form.dataset.micConfirmed = '1';
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });
})();
</script>
