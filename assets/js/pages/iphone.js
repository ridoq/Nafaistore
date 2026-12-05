/**
 * NAFA iSTORE — Halaman iPhone Baru (iphone.js)
 * PBL SMT3 SIB Polinema
 * 
 * Bertanggung jawab menangani interaktivitas pada grid produk iPhone Baru:
 * 1. Pergantian gambar thumbnail produk saat tombol dot warna diklik.
 * 2. Update ring visual pada tombol warna aktif.
 * 3. Update status ketersediaan unit ("Tersedia" / "Tidak tersedia") secara real-time berdasarkan stok varian warna.
 */

function changeCardImage(imgId, targetSrc, dotBtn, statusId, stock) {
    const imgEl = document.getElementById(imgId);
    if (!imgEl || !targetSrc) return;
    imgEl.src = targetSrc;

    // Berikan ring highlight pada dot warna yang dipilih
    const parent = dotBtn ? dotBtn.parentElement : null;
    if (parent) {
        parent.querySelectorAll('.color-dot-btn').forEach(btn => {
            btn.classList.remove('ring-2', 'ring-ink', 'scale-110');
        });
    }
    if (dotBtn) {
        dotBtn.classList.add('ring-2', 'ring-ink', 'scale-110');
    }

    // Update status ketersediaan sesuai stok varian warna yang dipilih
    if (statusId && typeof stock !== 'undefined') {
        const statusEl = document.getElementById(statusId);
        if (statusEl) {
            if (stock > 0) {
                statusEl.textContent = 'Tersedia';
                statusEl.className = 'text-xs font-medium text-neutral-500';
            } else {
                statusEl.textContent = 'Tidak tersedia';
                statusEl.className = 'text-xs font-medium text-neutral-400';
            }
        }
    }
}
