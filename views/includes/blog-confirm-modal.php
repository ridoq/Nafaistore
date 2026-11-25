<!-- Modal Konfirmasi Aksi Blog (Draft / Publikasikan / Hapus) -->
<div id="modalBlogConfirm" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="blogConfirmTitle">
    <div id="backdropBlogConfirm" class="fixed inset-0 bg-black/10 backdrop-blur-[2px] transition-opacity duration-200 cursor-pointer" style="background-color: rgba(0, 0, 0, 0.1); -webkit-backdrop-filter: blur(2px); backdrop-filter: blur(2px);"></div>

    <div class="relative z-10 w-full max-w-sm rounded-3xl border border-silver-200 bg-white p-6 sm:p-7 shadow-2xl shadow-ink/5 transition-all" onclick="event.stopPropagation()">
        <div id="blogConfirmIconWrap" class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-silver-100 text-ink">
            <svg id="blogConfirmIconSvg" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"></svg>
        </div>
        <h3 id="blogConfirmTitle" class="mt-4 text-center text-lg font-semibold tracking-tight text-ink">Konfirmasi Aksi</h3>
        <p id="blogConfirmDesc" class="mt-2 text-center text-sm font-normal leading-relaxed text-neutral-500"></p>

        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" id="btnCancelBlogConfirm" class="rounded-full border border-silver-300 bg-white px-5 py-2.5 text-xs font-semibold text-ink transition hover:border-ink hover:bg-neutral-50 active:scale-95 cursor-pointer">
                Batal
            </button>
            <button type="button" id="btnOkBlogConfirm" class="inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('modalBlogConfirm');
    const backdrop = document.getElementById('backdropBlogConfirm');
    const iconWrap = document.getElementById('blogConfirmIconWrap');
    const iconSvg = document.getElementById('blogConfirmIconSvg');
    const titleEl = document.getElementById('blogConfirmTitle');
    const descEl = document.getElementById('blogConfirmDesc');
    const btnCancel = document.getElementById('btnCancelBlogConfirm');
    const btnOk = document.getElementById('btnOkBlogConfirm');

    let currentOnConfirm = null;

    const MODE_STYLES = {
        draft: {
            iconWrapClass: 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>',
            okClass: 'inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer'
        },
        publish: {
            iconWrapClass: 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>',
            okClass: 'inline-flex items-center justify-center rounded-full bg-ink px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-neutral-800 disabled:opacity-50 active:scale-95 cursor-pointer'
        },
        delete: {
            iconWrapClass: 'mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600',
            iconPath: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3"/>',
            okClass: 'inline-flex items-center justify-center rounded-full bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:opacity-50 active:scale-95 cursor-pointer'
        }
    };

    window.closeBlogConfirmModal = function () {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
        currentOnConfirm = null;
        if (btnOk) {
            btnOk.disabled = false;
        }
    };

    window.openBlogConfirmModal = function (opts) {
        if (!modal || !opts) return;
        const style = MODE_STYLES[opts.mode] || MODE_STYLES.publish;

        if (iconWrap) iconWrap.className = style.iconWrapClass;
        if (iconSvg) iconSvg.innerHTML = style.iconPath;
        if (titleEl) titleEl.textContent = opts.title || 'Konfirmasi Aksi';
        if (descEl) descEl.textContent = opts.description || '';
        if (btnOk) {
            btnOk.className = style.okClass;
            btnOk.textContent = opts.confirmLabel || 'Ya, Lanjutkan';
            btnOk.disabled = false;
        }

        currentOnConfirm = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    };

    if (btnCancel) btnCancel.addEventListener('click', window.closeBlogConfirmModal);
    if (backdrop) backdrop.addEventListener('click', window.closeBlogConfirmModal);

    if (btnOk) {
        btnOk.addEventListener('click', () => {
            if (!currentOnConfirm) return;
            const fn = currentOnConfirm;
            btnOk.disabled = true;
            btnOk.textContent = 'Memproses...';
            fn();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            window.closeBlogConfirmModal();
        }
    });

    window.setupBlogFormConfirm = function (formId, copyMap) {
        const form = document.getElementById(formId);
        if (!form) return;

        const statusInput = document.getElementById('blogStatusInput');
        const contentTextarea = document.getElementById('articleContent');
        const titleInput = form.querySelector('input[name="title"]');
        const actionButtons = form.querySelectorAll('[data-blog-submit-status]');

        actionButtons.forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const targetStatus = btn.getAttribute('data-blog-submit-status') || 'published';
                if (statusInput) statusInput.value = targetStatus;

                const editor = contentTextarea ? contentTextarea._nafaEditor : null;
                if (editor && typeof editor.syncContent === 'function') {
                    editor.syncContent();
                }

                if (!form.reportValidity()) return;

                if (editor && editor.isRequired && !editor.textarea.value.trim()) {
                    if (editor.box) {
                        editor.box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        editor.box.classList.add('border-red-400', 'ring-2', 'ring-red-100');
                        setTimeout(() => {
                            editor.box.classList.remove('border-red-400', 'ring-2', 'ring-red-100');
                        }, 3000);
                    }
                    if (editor.contentArea) editor.contentArea.focus();
                    let errMsg = form.querySelector('.blog-content-error');
                    if (!errMsg && editor.wrapper && editor.wrapper.parentNode) {
                        errMsg = document.createElement('p');
                        errMsg.className = 'blog-content-error mt-1.5 text-xs font-medium text-rose-600';
                        errMsg.textContent = 'Konten artikel wajib diisi.';
                        editor.wrapper.parentNode.appendChild(errMsg);
                        setTimeout(() => errMsg?.remove(), 3500);
                    }
                    return;
                }

                const rawTitle = titleInput ? titleInput.value.trim() : '';
                const quotedTitle = rawTitle ? `"${rawTitle}"` : 'artikel ini';
                const cfg = (copyMap && copyMap[targetStatus]) || {};

                window.openBlogConfirmModal({
                    mode: targetStatus === 'draft' ? 'draft' : 'publish',
                    title: cfg.title || (targetStatus === 'draft' ? 'Simpan sebagai Draft?' : 'Publikasikan Artikel?'),
                    description: (cfg.description || '').replace('{title}', quotedTitle),
                    confirmLabel: cfg.confirmLabel || (targetStatus === 'draft' ? 'Ya, Simpan Draft' : 'Ya, Publikasikan'),
                    onConfirm: () => {
                        if (editor && typeof editor.syncContent === 'function') {
                            editor.syncContent();
                        }
                        form.submit();
                    }
                });
            });
        });
    };
})();
</script>
