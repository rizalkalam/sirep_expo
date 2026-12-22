# ROADMAP: target seluruh fitur bisa dites Senin 28 Des 2026

Tahap mengacu ke Bagian C di PANDUAN.md. Satu tahap = satu commit Git.

| Fase | Tanggal | Tahap | Hasil yang bisa dites |
| --- | --- | --- | --- |
| 1. Fondasi | Selasa 22 Des | 1 + 2 | Website, /panitia, phpMyAdmin hidup. `migrate:fresh --seed` berhasil, data contoh ada |
| 2. Inti aturan | Rabu 23 Des | 3 + 4 | Semua pengujian logika uang/status lulus. Login admin dan panitia, Pengaturan, impor kelompok dan perwakilan, tautan kelompok |
| 3. Pengajuan | Kamis 24 Des | 5 + 6 | Kelompok mengisi formulir dari HP. Panitia menyetujui, merevisi, menolak |
| 4. Pembayaran | Jumat 25 Des | 7 | Proses bayar tunai/transfer, anti dobel bayar, tanda terima cetak |
| 5. Pelengkap | Sabtu 26 Des | 8 + 9 | Pesan WhatsApp, sanggahan, dasbor, tutup kas, ekspor Excel |
| 6. Pengerasan dan server | Minggu 27 Des | 10 + Bagian D | Audit kode, perbaikan, pasang di VPS, HTTPS, cadangan |
| 7. Uji menyeluruh | Senin 28 Des | simulasi | Tiga kelompok (tunai, transfer, ditolak lalu sanggah), angka dasbor = Excel = hitungan manual, data percobaan dibersihkan |

## Aturan jadwal

- Fase 1 dan 2 tidak boleh geser. Fase 3 sampai 5 adalah inti; jika terlambat, potong dari fase 5 dulu (pesan, ekspor), bukan dari pembayaran.
- Jika hari Sabtu belum selesai, ikuti saran PANDUAN: kerjakan tahap 1 sampai 7, lalu lompat ke tahap 10 dan Bagian D, dan tahap 8 sampai 9 menyusul.
- Setiap akhir fase: `docker compose exec app php artisan test` dan `vendor/bin/pint` harus bersih sebelum commit.
- Senin hanya untuk menguji dan memperbaiki bug, tidak ada fitur baru.
