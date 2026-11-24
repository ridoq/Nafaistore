# QA & Review Log - NAFA iSTORE

- `2026-11-22` (ivanbaktiars14-spec): test(admin): pastikan seluruh kartu unit second menampilkan persentase Battery Health
- `2026-11-23` (Nasdaldi): feat(model): tambah helper get_second_unit_status untuk status unit second
- `2026-11-23` (ridoq): feat(admin): disable tombol Edit dan Hapus unit second saat status Dipesan
- `2026-11-23` (ivanbaktiars14-spec): test(admin): uji blokir akses langsung edit-second saat unit berstatus dipesan
- `2026-11-23` (Nasdaldi): fix(model): sertakan array variants langsung dan perbaikan db_update_variant by variant_id
- `2026-11-24` (ridoq): fix(ctrl): teruskan variant_id dan status HTTP 422 pada varianAction
- `2026-11-24` (ridoq): fix(admin): perbaiki fetch stok per varian dan modal hapus di varian-baru.php
