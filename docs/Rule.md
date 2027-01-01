# Rule

Aturan yang wajib diikuti. Jika ada aturan uang yang bertentangan atau belum jelas, tanya dulu, jangan menebak.

## Aturan uang

1. `nominal_disetujui = min(max(nominal_nota - biaya_tidak_diganti, 0), plafon)`. Buat satu fungsi untuk rumus ini dan pakai di semua tempat.
2. `biaya_tidak_diganti` diisi panitia yang memeriksa: jasa desain, ongkos kirim, bingkai, dan cetak ulang karena salah file.
3. `nominal_disetujui` disimpan saat persetujuan. Admin boleh mengubah plafon kapan saja lewat `UpdateSettings`, dan plafon baru hanya berlaku untuk persetujuan berikutnya: pengajuan yang sudah disetujui atau dibayar tidak dihitung ulang. Setiap perubahan ditulis ke `activity_logs`, dan alasannya wajib jika sudah ada pengajuan yang disetujui atau dibayar. Persetujuan ditolak jika plafon berubah sejak halamannya dibuka. (Diubah 31 Des 2026, sebelumnya terkunci.)
4. Nominal pembayaran diambil dari `nominal_disetujui` di server. Jangan menerima nominal dari formulir bayar.
5. Semua nominal bertipe integer rupiah. Jangan memakai float.
6. Metode bayar harus sesuai Pengaturan: `tunai`, `transfer`, atau `keduanya`.

## Proses bayar

Dua langkah agar dua panitia tidak menyerahkan uang untuk kelompok yang sama:

1. **Proses bayar** (`StartPayment`): kunci baris, pastikan status `disetujui`, lalu isi `processing_by` dan `processing_at`. Jika orang lain memulai kurang dari 15 menit yang lalu, tolak dan tampilkan namanya.
2. **Konfirmasi** (`RecordPayment`): dalam satu `DB::transaction` dengan `lockForUpdate()`, periksa ulang bahwa status masih `disetujui` dan `processing_by` adalah pengguna ini. Lalu simpan `payments`, ubah status, kosongkan `processing_*`, dan tulis log.

Sediakan tombol Batal untuk melepas proses. Unique index di `payments.submission_id` adalah penjaga terakhir; tangkap pelanggarannya dan tampilkan pesan yang jelas, bukan halaman error.

- Tunai dan transfer: nota asli wajib sudah diterima dan dicap SUDAH DIREIMBURSE (`nota_asli_diterima`).
- `pengambil_nim` harus sama dengan NIM perwakilan terdaftar, kecuali `is_pengganti`.
- Tunai: `pengambil_nama`, `pengambil_nim`, dan foto tanda terima yang sudah ditandatangani wajib. Jika `is_pengganti`, foto pesan izin juga wajib.
- Transfer: bukti transfer wajib. Tampilkan peringatan jika nama pemilik rekening berbeda dari nama perwakilan.
- Lewat batas pengambilan: admin dan panitia masih boleh membayar, `alasan_telat` wajib. (Diubah 1 Jan 2027, sebelumnya hanya admin.)
- Lewat 7 hari setelah batas pengambilan, pengajuan `disetujui` yang belum dibayar dianggap tidak diminta. Ini penanda yang dihitung (`Submission::isForfeited()`), bukan status baru, dan masih bisa dibayar dengan alasan. Yang baru disetujui setelah batasnya lewat tidak ditandai. Jika admin mengundur batasnya, penandanya hilang.
- Pembatalan pencatatan: simpan salinan lengkap data pembayaran ke `activity_logs.data`, hapus baris `payments`, pertahankan file bukti, dan kembalikan status ke `disetujui`.

## Status

Enum `SubmissionStatus` dengan nilai dan label:

`diajukan` (Diajukan), `perlu_revisi` (Perlu revisi), `ditolak` (Ditolak), `disetujui` (Disetujui), `sudah_diambil` (Sudah diambil), `sudah_ditransfer` (Sudah ditransfer)

Hanya perpindahan ini yang boleh:

| Dari | Ke | Pelaku | Syarat |
|---|---|---|---|
| (baru) | diajukan | kelompok | belum punya pengajuan, belum lewat batas pengajuan |
| diajukan | perlu_revisi | panitia, admin | alasan wajib |
| diajukan | ditolak | panitia, admin | alasan wajib |
| diajukan | disetujui | panitia, admin | nominal disetujui lebih dari 0 |
| perlu_revisi | diajukan | kelompok | boleh walau sudah lewat batas pengajuan |
| ditolak | perlu_revisi | panitia, admin | sanggahan diterima, alasan wajib |
| disetujui | perlu_revisi | panitia, admin | alasan wajib, tidak sedang diproses bayar, nominal disetujui dikosongkan |
| disetujui | sudah_diambil | panitia, admin | pembayaran tunai lengkap |
| disetujui | sudah_ditransfer | panitia, admin | pembayaran transfer lengkap |
| sudah_diambil, sudah_ditransfer | disetujui | admin | pembatalan pencatatan yang keliru, alasan wajib |

Kelompok tidak bisa mengubah pengajuan yang berstatus `diajukan`. Panitia harus meminta revisi lebih dulu.

## Sanggahan

- Kelompok bisa menyanggah setelah pengajuan disetujui, ditolak, atau dibayar, sampai akhir hari batas sanggahan. Batas yang belum diisi dianggap belum lewat.
- Hanya satu sanggahan yang menunggu jawaban per pengajuan. Setelah dijawab, kelompok bisa mengirim lagi.
- Satu sanggahan dijawab satu kali, dan balasannya tidak bisa diubah. Nama panitia tidak ditampilkan ke kelompok.
- Sanggahan dan balasan tidak mengubah status. Jika diterima, status diubah lewat aksi yang sudah ada, misalnya Buka kembali.

## Tutup kas

- Kas seharusnya = kas awal dikurangi total pembayaran tunai yang masih tercatat. Tanda terima seharusnya = jumlah pembayaran tunai yang masih tercatat. Transfer tidak ikut keduanya.
- Keduanya kumulatif sejak awal dan dihitung server saat kas ditutup, bukan diterima dari formulir. Semua angka rekap berasal dari `App\Support\Recap`.
- Kas hanya ditutup untuk hari ini. Hari yang terlewat tidak bisa disusulkan, dan sudah tercakup di hitungan berikutnya.
- Selisih kas atau tanda terima selain nol wajib diberi catatan.
- Di hari yang sama kas boleh dihitung ulang dan hasil terakhir yang dipakai. Setiap hitungan tetap tercatat di `activity_logs`. Tutup kas hari sebelumnya tidak berubah, termasuk jika pembayaran dibatalkan atau kas awal diubah.
- Kas awal boleh diubah admin kapan saja lewat `UpdateSettings`. Setiap perubahan ditulis ke `activity_logs`, dan alasannya wajib jika sudah ada pembayaran tunai atau kas sudah pernah ditutup.

## Semester

- Kelompok, pengaturan, dan tutup kas milik satu semester. Pengajuan dan pembayaran ikut semester kelompoknya, jadi plafon, metode bayar, tenggat, dan kasnya selalu memakai semester itu, bukan semester yang aktif.
- Tepat satu semester aktif, dijaga unique index di database. Hanya admin yang memulai semester baru, lewat `StartSemester`, dan harus sesudah semester yang aktif. Semester yang sudah berakhir tidak bisa diaktifkan lagi.
- Pengaturan disalin ke semester baru. Tanggal yang sudah lewat dikosongkan. Pengaturan semester lama tidak bisa diubah.
- Batas pengambilan tidak berubah saat semester berganti. Yang belum lewat tetap berjalan sampai tanggalnya, dan yang sudah lewat tidak terbuka lagi. Jika belum pernah diisi, batasnya hari ke-7 setelah semester berakhir. (Diubah 1 Jan 2027.)
- Tautan kelompok lama berfungsi biasa sampai akhir hari ke-7, hanya bisa dibaca sampai akhir hari ke-30, lalu menghasilkan 410 tanpa data kelompok.
- Nomor bukti memakai awalan semesternya (`RB-20262-001`) dan mulai dari 001. Semester pertama tetap `RB-001`. Nomor yang sudah terbit tidak diubah.
- Peringatan nota yang sama dan daftar sanggahan mencakup semua semester.

## Peran

Enum `UserRole`: `admin`, `panitia`. Satu orang punya satu akun, dan satu akun punya satu peran. Peserta tidak punya akun. Alasan dan alur lengkapnya ada di `PRD.md`.

| Aksi | admin | panitia |
|---|---|---|
| Melihat pengajuan, foto nota, foto poster, nomor rekening | ya | ya |
| Menyetujui, meminta revisi, menolak, membatalkan persetujuan, membuka kembali yang ditolak | ya | ya |
| Memproses dan mencatat pembayaran (termasuk lewat batas pengambilan), mencetak tanda terima, tutup kas | ya | ya |
| Mengirim pesan, menjawab sanggahan, ekspor | ya | ya |
| Membatalkan pencatatan bayar | ya | tidak |
| Pengaturan, semester baru, kelompok, akun | ya | tidak |

- Admin dan panitia boleh membayar pengajuan yang disetujuinya sendiri, dan `record_payment` mencatat `dibayar_penyetuju` di riwayat. (Diubah 1 Jan 2027, sebelumnya panitia tidak boleh.)
- Panel panitia ada di `/panitia`. Semua route-nya memakai middleware `auth`, `auth.session`, dan `aktif` (`EnsureUserIsActive`), sehingga akun nonaktif langsung dikeluarkan.
- Hak akses dijaga dengan Policy di server, dipasang pada route lewat `->can()`. Menyembunyikan tombol saja tidak cukup.

## File dan keamanan

- Semua unggahan masuk ke disk `local` yang privat. Jangan memakai disk `public` atau `storage:link` untuk bukti.
- Terima JPG, PNG, WebP, dan PDF, maksimal 10 MB. Periksa jenis file di server dan pakai nama acak.
- File dibuka lewat route yang menerima ID pengajuan dan jenis file, bukan path. Panitia diperiksa lewat Policy. Kelompok hanya bisa membuka file miliknya sendiri lewat token.
- Halaman kelompok ada di `/k/{token}`. Token salah menghasilkan 404. Pasang rate limit per token, bukan hanya per IP, karena Wi-Fi kampus memakai satu IP bersama. Pasang juga `noindex`, dan `Referrer-Policy: no-referrer`.
- Jangan menulis token, nomor rekening, atau isi unggahan ke log aplikasi.
- Saat mengekspor, tulis NIM, WhatsApp, dan rekening sebagai sel teks. Jangan mengubah masukan pengguna menjadi formula Excel.

## Bahasa dan format

- Semua teks yang dilihat pengguna memakai bahasa Indonesia yang singkat dan jelas. Beranda dan halaman kelompok juga tersedia dalam bahasa Inggris lewat tombol `ID | EN`, bawaannya Indonesia. Panel panitia hanya berbahasa Indonesia. (Diubah 1 Jan 2027.)
- Teks baru di beranda dan halaman kelompok ditulis lewat `__()` dan terjemahannya ditambahkan di `lang/en.json`. Jika terjemahan berbeda, versi Indonesia yang berlaku, dan versi Inggris menuliskannya di dekat aturan dan persetujuan.
- Teks ketikan panitia (jadwal, tempat, catatan, balasan) tidak diterjemahkan. Pesan WhatsApp ke panitia selalu berbahasa Indonesia.
- Nama kelas dan metode memakai bahasa Inggris, nama kolom mengikuti skema di `Architecture.md`.
- Rupiah ditampilkan sebagai `Rp75.000`. Tanggal ditampilkan sebagai `15/01/2027 10:05`. Khusus versi Inggris `15 Jan 2027, 10:05`, karena `03/02/2027` bisa dibaca 2 Maret.
- Zona waktu aplikasi `Asia/Jakarta`, diatur di `config/app.php` lewat `env('APP_TIMEZONE', 'Asia/Jakarta')`.

## Cara kerja

- PHP, Composer, dan npm dijalankan di dalam Docker, bukan di laptop. Awali perintah PHP dan Composer dengan `docker compose exec app`, dan perintah npm dengan `docker compose exec assets`.
- Kerjakan satu tahap dari `Phases.md` setiap kali. Jangan mengerjakan tahap berikutnya tanpa diminta.
- Untuk logika uang dan status, tulis pengujian lebih dulu.
- Sebelum menyatakan selesai, jalankan `docker compose exec app php artisan test` dan `docker compose exec app vendor/bin/pint`, lalu laporkan hasilnya apa adanya.
- Jangan menghapus atau melonggarkan pengujian agar lulus.
- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di server.
- Jangan menjalankan `docker compose down -v`. Opsi `-v` menghapus database dan semua foto bukti.
- Jangan memasukkan `.env` ke Git.

