/* ============================================================
   CONFIRM MODAL COMPONENT (MOLECULE) — NAFA iSTORE
   Komponen alert konfirmasi terpusat yang konsisten di seluruh halaman.
   Mendukung judul, deskripsi, detail ringkasan opsional, serta 2 tombol aksi (Ya & Batal).
   ============================================================ */

(function () {
  let activeConfirmCallback = null;
  let activeCancelCallback = null;
  let hideTimer = null;

  function closeConfirmModal(triggerCancel = false) {
    const modal = document.getElementById("confirmModal");
    const box = document.getElementById("confirmModalBox");
    if (!modal) return;

    if (hideTimer) {
      clearTimeout(hideTimer);
      hideTimer = null;
    }

    modal.classList.add("opacity-0");
    if (box) {
      box.classList.remove("scale-100");
      box.classList.add("scale-95");
    }

    hideTimer = setTimeout(() => {
      modal.classList.add("hidden");
      modal.classList.remove("flex");
      hideTimer = null;
    }, 180);

    const cancelCb = activeCancelCallback;
    activeConfirmCallback = null;
    activeCancelCallback = null;

    if (triggerCancel && typeof cancelCb === "function") {
      cancelCb();
    }
  }

  function showConfirmModal(options = {}) {
    const modal = document.getElementById("confirmModal");
    const box = document.getElementById("confirmModalBox");
    const titleEl = document.getElementById("confirmModalTitle");
    const descEl = document.getElementById("confirmModalDesc");
    const detailsEl = document.getElementById("confirmModalDetails");
    const cancelBtn = document.getElementById("confirmModalCancelBtn");
    const okBtn = document.getElementById("confirmModalOkBtn");

    if (hideTimer) {
      clearTimeout(hideTimer);
      hideTimer = null;
    }

    if (!modal) {
      if (window.confirm(options.message || "Apakah Anda yakin?")) {
        if (typeof options.onConfirm === "function") options.onConfirm();
      } else if (typeof options.onCancel === "function") {
        options.onCancel();
      }
      return;
    }

    if (titleEl) titleEl.textContent = options.title || "Konfirmasi";
    if (descEl) descEl.textContent = options.message || "Apakah Anda yakin ingin melanjutkan?";

    if (detailsEl) {
      if (options.detailsHtml) {
        detailsEl.innerHTML = options.detailsHtml;
        detailsEl.classList.remove("hidden");
      } else {
        detailsEl.innerHTML = "";
        detailsEl.classList.add("hidden");
      }
    }

    if (cancelBtn) cancelBtn.textContent = options.cancelText || "Batal";
    if (okBtn) okBtn.textContent = options.confirmText || "Ya";

    activeConfirmCallback = options.onConfirm || null;
    activeCancelCallback = options.onCancel || null;

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    requestAnimationFrame(() => {
      modal.classList.remove("opacity-0");
      if (box) {
        box.classList.remove("scale-95");
        box.classList.add("scale-100");
      }
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("confirmModal");
    const cancelBtn = document.getElementById("confirmModalCancelBtn");
    const okBtn = document.getElementById("confirmModalOkBtn");

    if (cancelBtn) {
      cancelBtn.addEventListener("click", () => closeConfirmModal(true));
    }

    if (okBtn) {
      okBtn.addEventListener("click", () => {
        const cb = activeConfirmCallback;
        closeConfirmModal(false);
        if (typeof cb === "function") cb();
      });
    }

    if (modal) {
      modal.addEventListener("click", (e) => {
        if (e.target === modal) closeConfirmModal(true);
      });
    }

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && modal && !modal.classList.contains("hidden")) {
        closeConfirmModal(true);
      }
    });
  });

  window.showConfirmModal = showConfirmModal;
  window.closeConfirmModal = closeConfirmModal;
})();
