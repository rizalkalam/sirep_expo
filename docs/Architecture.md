# Architecture

Teknologi, susunan kode, dan skema data. Aturan yang harus dijaga kode ada di [Rule.md](Rule.md).

## Teknologi

- Laravel 13, PHP 8.5, MVC biasa dengan Blade untuk panitia dan kelompok, Hotwire Turbo untuk perpindahan halaman yang cepat, Tailwind untuk tampilan. Tidak memakai Filament atau Livewire.
- Docker Compose di laptop dan VPS. MySQL 8.4 di semua lingkungan, termasuk pengujian. Jangan memakai SQLite.
- phpMyAdmin hanya untuk melihat data. Status dan pembayaran tidak boleh diubah dari sana karena melewati pemeriksaan dan riwayat.
- PHPUnit untuk pengujian, Pint untuk format kode
- `QUEUE_CONNECTION=sync`. Tidak ada queue worker, Redis, atau layanan pihak ketiga.
- Jangan menambah paket Composer atau npm tanpa meminta izin. Ekspor Excel memakai `openspout/openspout`.
- Turbo: formulir yang berhasil harus diakhiri `redirect()`. Tautan unduhan dan halaman cetak diberi `data-turbo="false"`. Pasang listener JavaScript di `document`, bukan `DOMContentLoaded`.

## Susunan kode

- Setiap perubahan status ada di kelas aksi `app/Actions/`: `SubmitClaim`, `ResubmitClaim`, `RequestRevision`, `RejectClaim`, `ApproveClaim`, `CancelApproval`, `ReopenRejectedClaim`, `StartPayment`, `ReleasePayment`, `RecordPayment`, `VoidPayment`. Sanggahan memakai `SubmitDispute` dan `AnswerDispute`, yang tidak mengubah status.
- Alurnya: `routes/web.php`, Form Request (validasi), Controller, kelas aksi, Model, lalu Blade. Controller panitia ada di `app/Http/Controllers/Panitia`, dan komponen Blade di `resources/views/components`.
- Controller hanya memanggil kelas aksi. Jangan mengubah `status` langsung dari Controller, dan jangan menyediakan kolom status di formulir edit.
- `UpdateSettings` mengubah Pengaturan dan mencatat perubahan plafon dan kas awal di `activity_logs` tanpa `submission_id`.
- `StartSemester` mengganti semester. `Semester::current()` adalah yang aktif, dan `Semester::viewed($request)` yang sedang dilihat di panel lewat `?semester=20261`. Tautan di halaman panel memakai `$semester->urlQuery()` supaya tetap di semester itu. Untuk satu pengajuan, selalu pakai `$submission->group->semester`.
- `CloseCash` menutup kas. `App\Support\Recap` adalah satu-satunya hitungan rekap, dipakai dasbor, tutup kas, dan ekspor (`RecapFile`: lembar Pengajuan, Pembayaran, dan Rekap).
- Riwayat ditampilkan lewat `ActivityLog::title()` dan `details()`. Aksi atau isi `data` yang baru harus ditambahkan di sana, jangan menampilkan JSON mentah.
- Bahasa: `SetPageLanguage` hanya dipasang di beranda dan `/k/{token}`. `?bahasa=en` disimpan di cookie `bahasa`, lalu alamatnya dibersihkan. Teks Indonesia menjadi kunci di `lang/en.json`, dan tanggal memakai `App\Support\DateText`. `LanguageTest` gagal jika ada teks tanpa terjemahan.
- Setiap kelas aksi memeriksa hak akses, memeriksa status awal, memakai transaksi, dan menulis `activity_logs`.

## Alamat

| Alamat | Untuk | Penjaga |
| --- | --- | --- |
| `/` | Beranda aturan | Terbuka |
| `/k/{token}` | Halaman kelompok | Token, `PrivateGroupPage`, `throttle:kelompok` |
| `/k/{token}/sanggahan` | Mengirim sanggahan | Sama seperti di atas |
| `/k/{token}/berkas/{jenis}` | File milik kelompok itu | Sama seperti di atas |
| `/panitia/semester/baru` | Memulai semester baru | Admin |
| `/panitia` | Panel panitia | `auth`, `auth.session`, `aktif`, Policy |

## Skema data

- `users`: name, email unik, password, role, is_active
- `semesters`: kode unik (20262 berarti Genap 2026/2027), awalan_bukti unik, berakhir_pada (kosong berarti aktif), aktif (dihitung database, unik), dan pengaturannya: plafon, metode_bayar, kas_awal, batas_pengajuan, jadwal_pengambilan (teks), tempat_pengambilan, batas_pengambilan, batas_sanggahan, kontak
- `groups`: semester_id, mata_kuliah, kelas, angkatan (tahun, misalnya 2024), nama unik di dalam satu semester, mata kuliah, dan kelas, perwakilan_nama, perwakilan_nim, token unik (40 karakter dari `Str::random(40)`)
- `submissions`: group_id unik, no_bukti unik, judul_poster, perwakilan_nama, perwakilan_nim, whatsapp, tanggal_cetak, percetakan, nomor_nota nullable, nominal_nota, biaya_tidak_diganti (awal 0), nominal_disetujui nullable, status, catatan nullable, bank nullable, no_rekening nullable dan terenkripsi, pemilik_rekening nullable, nota_path, nota_hash (SHA-256), poster_path, setuju_aturan_pada, approved_by, approved_at, processing_by, processing_at
- `payments`: submission_id unik, metode, nominal, nota_asli_diterima, dibayar_pada, dibayar_oleh, pengambil_nama, pengambil_nim, is_pengganti, bukti_path, izin_path, alasan_telat
- `disputes`: submission_id, isi, balasan, dijawab_oleh, dijawab_pada
- `cash_closings`: semester_id, tanggal unik di dalam satu semester, kas_seharusnya, kas_dihitung, tanda_terima_seharusnya, tanda_terima_dihitung, catatan, ditutup_oleh
- `activity_logs`: submission_id nullable, user_id nullable (kosong berarti kelompok), aksi, status_lama, status_baru, alasan, data (JSON), created_at. Tidak ada fitur ubah atau hapus.

Perwakilan didaftarkan admin di `groups`, lalu disalin ke `submissions` saat dikirim. Kelompok tidak bisa mengubahnya, dan admin hanya bisa menggantinya sebelum pengajuan atau saat `perlu_revisi`. Tampilkan peringatan jika `nota_hash` atau `nomor_nota` sama dengan pengajuan lain.

Batas tanggal berlaku sampai akhir hari tersebut. NIM, nomor WhatsApp, dan nomor rekening adalah string. Pengajuan dan pembayaran memakai foreign key `restrictOnDelete`. `no_bukti` berformat `RB-001` di semester pertama dan `RB-20262-001` sesudahnya, dibuat di dalam transaksi pengajuan, dan tidak pernah berubah.

## Docker

Sumber kebenarannya adalah file di repositori, bukan dokumen ini.

| File | Isi |
| --- | --- |
| `compose.yaml` | Laptop. Kode dibaca langsung dari folder proyek, `vendor` di volume Docker |
| `compose.prod.yaml` | Server. Aktif lewat `COMPOSE_FILE` di `.env` server, HTTPS lewat Caddy |
| `Dockerfile` | Target `base` untuk laptop, `production` untuk server |
| `docker/` | Pengaturan PHP, Caddy, dan database uji |

Cara menjalankan dan memasang di server ada di [README.md](../README.md).
