# QA & Review Log - NAFA iSTORE

- `2026-11-30` (ridoq): feat(model): tambah get_public_db_products dan db_toggle_used_display
- `2026-11-30` (ridoq): feat(ctrl): tambah action toggle_display_second di ProductController
- `2026-11-30` (ridoq): feat(admin): tambah tombol Hide/Show Display dan mode Terjual khusus Hapus di detail-second.php
- `2026-12-01` (ridoq): feat(public): gunakan get_public_db_products di seluruh halaman publik
- `2026-12-01` (ridoq): fix(checkout): kirim product_id, used_id, dan condition agar unit second otomatis terkunci
- `2026-12-01` (ridoq): feat(order): kunci used_products FOR UPDATE saat dipesan, terjual saat selesai, tampil saat batal
- `2026-12-01` (ridoq): test(order): verifikasi auto-hide second, blokir double order, dan restore saat batal
