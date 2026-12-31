# Phases: seluruh fitur bisa dites Senin 28 Des 2026

Satu tahap = satu commit Git.

| Fase | Tanggal | Tahap | Hasil yang bisa dites | Status |
| --- | --- | --- | --- | --- |
| 1. Fondasi | Selasa 22 Des | 1 + 2 | Website, /panitia, phpMyAdmin hidup. `migrate:fresh --seed` berhasil, data contoh ada | Selesai |
| 2. Inti aturan | Rabu 23 Des | 3 + 4 | Semua pengujian logika uang/status lulus. Login admin dan panitia, Pengaturan, impor kelompok dan perwakilan, tautan kelompok | Selesai |
| 3. Pengajuan | Kamis 24 Des | 5 + 6 | Kelompok mengisi formulir dari HP. Panitia menyetujui, merevisi, menolak | Selesai |
| 4. Pembayaran | Jumat 25 Des | 7 | Proses bayar tunai/transfer, anti dobel bayar, tanda terima cetak | Selesai |
| 5. Pelengkap | Sabtu 26 Des | 8 + 9 | Pesan WhatsApp, sanggahan, dasbor, tutup kas, ekspor Excel | Tahap 8 selesai |
| 6. Pengerasan dan server | Minggu 27 Des | 10 + pemasangan server di README | Audit kode, perbaikan, pasang di VPS, HTTPS, cadangan | Audit selesai, VPS belum |
| 7. Uji menyeluruh | Senin 28 Des | simulasi | Tiga kelompok (tunai, transfer, ditolak lalu sanggah), angka dasbor = Excel = hitungan manual, data percobaan dibersihkan | Belum |

## Aturan jadwal

- Fase 1 dan 2 tidak boleh geser. Fase 3 sampai 5 adalah inti; jika terlambat, potong dari fase 5 dulu (pesan, ekspor), bukan dari pembayaran.
- Jika hari Sabtu belum selesai, kerjakan tahap 1 sampai 7, lalu lompat ke tahap 10 dan pemasangan server di README, dan tahap 8 sampai 9 menyusul.
- Setiap akhir fase: `docker compose exec app php artisan test` dan `vendor/bin/pint` harus bersih sebelum commit.
- Senin hanya untuk menguji dan memperbaiki bug, tidak ada fitur baru.

## Prompt tahap berikutnya

Prompt tahap 1 sampai 5 yang sudah selesai ada di riwayat Git (`git show 958760e:PANDUAN.md`).

### Tahap 6. Pemeriksaan panitia

```text
Baca Rule.md, PRD.md, dan Architecture.md, lalu kerjakan tahap 6: daftar dan detail pengajuan di panel.
Daftar bisa dicari dan disaring menurut status. Detail menampilkan foto nota dan poster yang bisa diperbesar, data pengajuan, dan riwayat.
Tombol Setujui meminta biaya tidak diganti dan langsung menampilkan nominal hasil hitungan sebelum dikonfirmasi.
Tombol Minta revisi, Tolak, Batalkan persetujuan, dan Buka kembali wajib meminta alasan.
Tampilkan peringatan dan tautan jika nota_hash atau nomor_nota sama dengan pengajuan lain (Submission::suspectedDuplicates()). Semua tombol memanggil kelas aksi.
```

Cek: setujui satu pengajuan, minta revisi satu, dan tolak satu. Riwayat ketiganya harus lengkap.

### Tahap 7. Pembayaran dan tanda terima

```text
Baca Rule.md, PRD.md, dan Architecture.md, lalu kerjakan tahap 7: proses bayar dan tanda terima.
Ikuti alur Proses bayar lalu Konfirmasi. Tampilkan status besar yang jelas: BOLEH DIBAYAR, SEDANG DIPROSES oleh siapa, atau SUDAH DIBAYAR beserta waktu dan pengambilnya.
Untuk tunai, tampilkan daftar periksa: cocokkan KTM, terima nota asli, beri tanda SUDAH DIREIMBURSE, hitung uang bersama, tanda tangan dua rangkap. Untuk transfer, nota asli juga wajib diterima dan dicap.
Jika pengguna adalah penyetujunya, tampilkan bahwa pembayaran harus dilakukan panitia lain.
Unggahan bukti harus bisa langsung memakai kamera HP.
Buat halaman cetak tanda terima sesuai bagian "Tanda terima" di PRD.md, dua rangkap di satu halaman A4, memakai CSS cetak browser tanpa paket PDF. Tanda terima bisa dicetak sebelum konfirmasi, tetapi hanya untuk pengajuan yang disetujui.
Admin bisa membatalkan pencatatan dengan alasan.
```

Cek: buka pengajuan yang sama di dua browser dengan dua akun, lalu coba bayar dari keduanya. Hanya satu yang boleh berhasil.

### Tahap 8. Pesan dan sanggahan

```text
Baca Rule.md, PRD.md, dan Architecture.md, lalu kerjakan tahap 8: pesan WhatsApp dan sanggahan.
Buat empat pesan dari bagian "Template pesan" di PRD.md dengan data terisi otomatis. Sediakan tombol salin untuk grup dan tombol wa.me untuk nomor perwakilan. Ubah awalan 08 menjadi 628.
Tampilkan peringatan jika ada data pesan yang belum diisi di Pengaturan.
Kelompok bisa mengirim sanggahan dari tautannya sampai batas sanggahan, dan panitia atau admin membalas dari panel. Balasan muncul di halaman kelompok.
```

### Tahap 9. Rekap, tutup kas, dan ekspor

```text
Baca Rule.md, PRD.md, dan Architecture.md, lalu kerjakan tahap 9: dasbor, tutup kas, dan ekspor.
Dasbor: jumlah dan nominal per status, kelompok yang belum mengajukan, total tunai, total transfer, disetujui tetapi belum dibayar, dan kas seharusnya (kas awal dikurangi total tunai).
Tutup kas harian: bandingkan kas dan jumlah tanda terima secara kumulatif sampai hari itu. Selisih selain nol wajib diberi catatan.
Ekspor Excel dengan openspout untuk admin dan panitia.
Tulis pengujian yang mencocokkan angka dasbor, tutup kas, dan ekspor dari data yang sama.
```

### Tahap 10. Pemeriksaan akhir

```text
Baca Rule.md, PRD.md, dan Architecture.md, lalu kerjakan tahap 10: periksa seluruh kode sebelum dipasang di server. Jangan menambah fitur.
Cari: akses file tanpa izin, aksi yang hanya dijaga dengan menyembunyikan tombol, perubahan status di luar kelas aksi, nominal dari browser, data pribadi di log, query berulang, dan pengujian yang kurang.
Laporkan temuan dari yang paling berbahaya, perbaiki, lalu jalankan semua pengujian.
```

### Tahap 11. Data per semester

Diputuskan 31 Des 2026: web dipakai lagi tiap akhir semester, dan data semester lama tetap bisa dilihat. Tahap ini mengubah database server yang sudah berisi data, jadi cadangkan dulu dan coba migrasinya pada salinan database.

Aturan peralihan semester. Disetujui pemilik proyek 31 Des 2026.

- **Belum dibayar:** pengajuan semester lama masih bisa diselesaikan sampai 7 hari setelah semester baru dimulai. Jika batas pengambilan yang sudah diumumkan lebih lama, batas itu yang berlaku. Setelahnya hanya admin yang bisa mencatat bayar, dengan alasan, sama seperti aturan lewat batas pengambilan.
- **Tautan kelompok lama:** 7 hari pertama berfungsi biasa, lalu hanya bisa dibaca sampai hari ke-30, lalu mati dengan pesan "Semester ini sudah ditutup, hubungi panitia" tanpa data kelompok. Datanya tetap ada di panel.
- **Nomor bukti:** `RB-20262-001`, yaitu tahun akademik, semester (1 ganjil, 2 genap), lalu nomor urut yang mulai dari 001 tiap semester. Nomor yang sudah terbit tidak diubah, dan semester yang sedang berjalan tetap memakai `RB-001`.

```text
Baca docs/Rule.md, docs/PRD.md, dan docs/Architecture.md, lalu kerjakan tahap 11: data per semester.
Buat tabel semester. Plafon, metode bayar, kas awal, jadwal, tempat, dan kontak menjadi milik semester. Tepat satu semester aktif.
Kelompok dan tutup kas menjadi milik satu semester. Nama kelompok unik di dalam satu semester, mata kuliah, dan kelas. Akun panitia dipakai bersama.
Migrasi memindahkan semua data yang ada ke satu semester pertama tanpa mengubah status, nominal, tautan, nomor bukti, atau riwayat.
Admin bisa memulai semester baru dari panel. Pengaturannya disalin dari semester sebelumnya dan bisa diubah. Sebelum dikonfirmasi, tampilkan jumlah pengajuan yang belum diperiksa dan belum dibayar.
Ikuti "Aturan peralihan semester" di atas untuk tenggat, tautan lama, dan nomor bukti.
Dasbor, daftar pengajuan, kelompok, dan ekspor menampilkan semester aktif, dengan pilihan untuk melihat semester lama.
Peringatan nota yang sama tetap memeriksa semua semester, supaya nota lama tidak dipakai lagi.
Tulis pengujian lebih dulu, termasuk pengujian migrasi dari data yang sudah ada.
```

Lalu simulasikan tiga kelompok sendiri: satu tunai, satu transfer, dan satu ditolak lalu menyanggah. Pastikan angka di dasbor dan Excel cocok dengan hitungan manual.

### Jika AI mulai melenceng

```text
Berhenti menambah kode. Bandingkan perubahan sejak commit terakhir dengan Rule.md dan PRD.md.
Sebutkan apa yang di luar tahap ini, apa yang melanggar aturan, dan perbaikan terkecil yang dibutuhkan.
```

Untuk memperbaiki bug, tulis langkah kejadiannya, hasil yang muncul, hasil yang seharusnya, dan pesan error lengkap. Minta AI membuat pengujian yang gagal lebih dulu.
