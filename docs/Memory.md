# Memory

Keadaan proyek, keputusan, dan riwayat. Bagian "Keadaan sekarang" diperbarui dan satu entri riwayat ditambahkan setiap selesai satu pekerjaan.

## Keadaan sekarang

- Selesai: Tahap 1 sampai 11, dan desain Figma untuk layar 1 sampai 6. Server sudah dipasang pemilik proyek di home server dengan domain, dan sudah dicoba beberapa orang (kabar 31 Des 2026). Semua tahap di [Phases.md](Phases.md) sudah dikerjakan.
- Pengujian terakhir: 267 lulus.
- Server sudah diperbarui pemilik proyek setelah merge `d9cc2de` (Tahap 11). Perubahan hak bayar dan aturan "dianggap tidak diminta" 1 Jan 2027 belum dipasang, dan tidak mengubah database. Versi bahasa Inggris juga belum dipasang, dan tidak mengubah database atau `.env`.

Belum beres:

- Halaman Sanggahan, Pesan, dan Rekap dibuat tanpa melihat Figma karena sambungannya perlu masuk ulang. Cocokkan jika desainnya ada.
- File Excel belum dibuka di Microsoft Excel. Isinya baru diperiksa lewat pembaca openspout.
- Kelompok tidak mendapat pemberitahuan saat sanggahannya dijawab, jadi harus membuka tautannya.
- Proses bayar belum dicoba dengan tangan: dua browser dengan dua akun, unggah dari kamera HP, dan cetak ke printer asli.
- `vite build --watch` di Docker memegang kunci build. Untuk build manual: `docker compose exec assets npx vite build --bypass-lock`.
- Desain baru belum dicoba dengan tangan di browser: pilih foto, pratinjau nominal, menu HP, dan tombol Minta revisi/Tolak.
- Halaman kelompok belum dicoba dari HP dengan foto asli.
- Teks aturan di `resources/views/components/aturan.blade.php` belum diperiksa panitia, termasuk terjemahan Inggrisnya di `lang/en.json`.
- Image produksi sudah dicoba di laptop. Langkah Tailscale, VPS dengan Caddy/HTTPS, dan pemulihan cadangan belum pernah dicoba.

## Keputusan

- Panel memakai MVC, Blade, dan Turbo, bukan Filament, karena pemilik proyek merawat kodenya sendiri.
- Peran hanya admin dan panitia. Hak membayarnya sama, termasuk pengajuan yang disetujui sendiri dan yang lewat batas pengambilan (diubah 1 Jan 2027 oleh pemilik proyek, sebelumnya hanya admin). Celah yang diterima: satu orang bisa meloloskan dan membayar sendirian. Riwayat mencatatnya, jadi rekap akhir sebaiknya diperiksa orang lain.
- Plafon bisa diubah admin kapan saja, dan yang sudah disetujui atau dibayar tidak ikut berubah (diubah 31 Des 2026, sebelumnya terkunci). Akibat yang diterima: kelompok di semester yang sama bisa mendapat batas berbeda.
- Data semester lama akan disimpan per semester, bukan dikosongkan (31 Des 2026). Aturannya ada di Rule.md, bagian Semester.
- Peserta tidak login. Perwakilan didaftarkan admin.
- Batas pengambilan berlaku untuk tunai dan transfer. Lewat 7 hari setelahnya dianggap tidak diminta, tetapi masih bisa dibayar dengan alasan (1 Jan 2027).
- Hanya orang yang memulai proses bayar yang bisa menekan Batal. Proses yang lewat 15 menit dianggap berhenti.
- Jika metode bayar "keduanya", panitia boleh membayar tunai walau kelompok mengisi rekening.

## Riwayat

Terbaru di atas. Entri lama menyebut nama dokumen lama: PANDUAN dipecah ke PRD, Architecture, Rule, dan Phases; ALUR masuk ke PRD; ROADMAP menjadi Phases; HISTORY menjadi Memory.

### Jumat 1 Jan 2027: bahasa Inggris untuk kelompok

- Beranda dan halaman kelompok punya tombol `ID | EN`. Panel panitia tetap berbahasa Indonesia. Aturannya ada di Rule.md, bagian Bahasa dan format.
- Mengganti bahasa memuat ulang halaman. Jika ada isian atau foto yang belum dikirim, muncul peringatan lebih dulu.
- Halaman galat (404, 413, 419, 429) menampilkan satu kalimat Inggris di bawah teks Indonesianya.
- Bawaan `APP_LOCALE` di `config/app.php` menjadi `id`, supaya panel tidak berubah bahasa jika `.env` tidak mengisinya.
- Tidak ada migrasi atau paket baru.
- Pengujian: 267 lulus, dijalankan dalam lima bagian dengan database terpisah. Tombol, peringatan, dan galat formulir dicoba di Edge headless, belum dari HP asli.

### Jumat 1 Jan 2027: hak bayar disamakan dan aturan "dianggap tidak diminta"

- Panitia sekarang boleh membayar lewat batas pengambilan dan membayar pengajuan yang disetujuinya sendiri, sama seperti admin. Alasan tetap wajib jika lewat batas. Membatalkan pencatatan bayar tetap khusus admin.
- Lewat 7 hari setelah batas pengambilan, pengajuan yang belum dibayar ditandai "Dianggap tidak diminta" di halaman kelompok, daftar, detail, dan halaman bayar. Aturannya diumumkan di beranda dan pesan jadwal.
- Batas pengambilan semester lama tidak lagi diperpanjang 7 hari saat semester berganti.
- Ditetapkan saat pengerjaan: yang baru disetujui setelah batasnya lewat tidak ditandai. Untuk transfer, sistem tidak tahu apakah nota sudah diserahkan, jadi penandanya bisa muncul walau yang terlambat panitia.
- Pengujian aturan lama ("hanya admin" dan "penyetuju tidak bisa membayar") diganti mengikuti keputusan ini.

### Kamis 31 Des 2026: Tahap 11, data per semester

- Tabel `settings` menjadi `semesters`, dan model `Setting` menjadi `Semester`. Semua data lama masuk ke Ganjil 2026/2027.
- Admin memulai semester baru dari Pengaturan. Dasbor, Pengajuan, Kelompok, dan Rekap punya pilihan semester setelah ada lebih dari satu.
- Dasbor mengingatkan pengajuan semester lama yang belum selesai, sampai 30 hari setelah semester berganti.
- Ditetapkan saat pengerjaan dan sudah disampaikan ke pemilik proyek: kas semester lama ditutup terpisah dari kas semester baru, tanggal yang sudah lewat tidak disalin, dan daftar sanggahan tidak dipisah per semester.
- Tenggat 7 hari mengikuti teks yang disetujui: berlaku juga untuk pengajuan yang batas pengambilannya sudah lewat sebelum semester berganti. (Diubah 1 Jan 2027.)
- Migrasi dicoba lewat pengujian dari susunan lama yang berisi data, dan pada salinan database laptop. Pembatalan migrasi hanya bisa selama masih ada satu semester.
- Pengujian `test_pengaturan_selalu_satu_baris` menjadi `test_hanya_ada_satu_semester_aktif` dan memeriksa bahwa hanya ada satu semester aktif, karena pengaturan sekarang per semester.
- Pengujian: 240 lulus.

### Kamis 31 Des 2026: perubahan kas awal tercatat

- Nilai lama, nilai baru, pengubah, waktu, dan alasan tampil di Pengaturan. Alasan wajib setelah ada pembayaran tunai atau tutup kas (disetujui pemilik proyek).
- Perubahan sebelum pembaruan ini tidak tercatat. Tidak ada migrasi baru.
- Pengujian: 223 lulus.

### Kamis 31 Des 2026: Tahap 9, rekap, tutup kas, dan ekspor

- Dasbor menampilkan nominal per status dan empat kartu uang. Sebelum disetujui yang dijumlahkan nominal nota, sesudahnya nominal disetujui.
- Menu Rekap untuk admin dan panitia: kas sekarang, tutup kas hari ini, riwayatnya, dan Unduh Excel. Aturannya ada di Rule.md.
- Aturan hitung ulang di hari yang sama dan larangan menutup tanggal lain disetujui pemilik proyek 31 Des 2026.
- Jika kas seharusnya berubah setelah kas ditutup, halaman Rekap meminta hitung ulang.
- Excel memuat nomor rekening lengkap, tetapi tidak memuat tautan rahasia kelompok.
- Tidak ada migrasi baru, karena tabel `cash_closings` sudah ada sejak Tahap 2.
- Pengujian: 220 lulus, termasuk yang mencocokkan dasbor, tutup kas, dan ekspor dari data yang sama. Tampilan diperiksa di Edge headless.

### Kamis 31 Des 2026: Tahap 8, pesan dan sanggahan

- Empat pesan dari PRD terisi otomatis (`App\Support\Message`). Pengumuman aturan ada di menu Pesan; pesan untuk satu kelompok ada di detail pengajuannya, sesuai status. Tombolnya Salin dan WhatsApp.
- Template pengumuman tidak memakai satu tautan formulir, karena tautan setiap kelompok rahasia. Isinya mengarahkan ke tautan khusus dan ke beranda.
- Peringatan tampil jika isian Pengaturan yang dipakai pesan masih kosong.
- Kelompok mengirim sanggahan dari tautannya. Panitia dan admin membalas dari detail pengajuan. Ada menu Sanggahan dan kartu "Sanggahan belum dijawab" di dasbor. Aturannya ada di Rule.md.
- Ikon menu baru diambil dari heroicons. Tidak ada migrasi baru.
- Pengujian: 203 lulus. Alur kirim dan balas sanggahan dicoba lewat HTTP dengan database sementara, dan tampilannya diperiksa di Edge headless.

### Kamis 31 Des 2026: plafon, kartu dasbor, riwayat, dan login

- Plafon tidak lagi terkunci. Perubahannya dicatat dengan alasan dan tampil di Pengaturan. Halaman kelompok dan detail pengajuan menampilkan plafon yang berlaku saat disetujui.
- Persetujuan ditolak jika plafon berubah sejak halamannya dibuka, supaya nominal yang tersimpan sama dengan yang dilihat panitia.
- Semua kartu dasbor membuka daftarnya. Kartu "Belum mengajukan" hanya bisa ditekan admin, karena halaman Kelompok memang hanya untuk admin.
- Riwayat pengajuan tidak lagi menampilkan nama aksi dan JSON mentah. Data lengkapnya tetap tersimpan.
- Email di halaman login dibatasi 255 karakter sebelum formatnya diperiksa, dan `egulias/email-validator` diperbarui ke 4.0.7 karena ada peringatan keamanan.
- Pengujian `test_plafon_terkunci_setelah_ada_persetujuan` diganti karena aturannya diubah pemilik proyek.
- Pengujian: 188 lulus.

### Senin 28 Des 2026: perbaikan dari masukan pemilik proyek

- Alur tautan pribadi dipertahankan setelah didiskusikan.
- Kata "plafon" di layar diganti "Maksimal diganti per kelompok".
- Tombol chat WhatsApp dengan pesan siap kirim di beranda dan halaman kelompok. Nomornya diambil dari Kontak panitia.
- Kelompok mendapat mata kuliah dan kelas, karena expo tiap semester diikuti beberapa mata kuliah. Reimburse per kelompok per mata kuliah. Isian form, tempel daftar, dan template chat disamakan. Tidak ada fitur multi-semester.

### Senin 28 Des 2026: Tahap 10, pemeriksaan akhir

- Aturan uang, status, hak akses, dan query diperiksa: tidak ada temuan yang perlu diubah.
- Diperbaiki: token kelompok tercatat di log Apache dan di log query gagal; `display_errors` dan argumen jejak error di `php.ini`; route `/storage/...` dari disk privat dimatikan; `nesbot/carbon` dan `openspout/openspout` diperbarui karena ada peringatan keamanan.
- Image produksi dijalankan dengan MySQL sementara: migrasi otomatis, unggah dua foto 8 MB, dan token tidak muncul di log.
- Belum ditangani: Tahap 8 dan 9 belum ada, jadi belum ada sanggahan, pesan WhatsApp, tutup kas, dan ekspor.
- Pengujian: 164 lulus.

### Senin 28 Des 2026: Tahap 7, pembayaran dan tanda terima

- Halaman `/panitia/pengajuan/{id}/bayar` memakai kelas aksi yang sudah ada (`StartPayment`, `ReleasePayment`, `RecordPayment`, `VoidPayment`). Tanda terima dua rangkap A4 di `/tanda-terima`, dengan pilihan nama kosong untuk pengganti.
- Tambahan di luar Figma layar 6, karena diminta aturan: centang tanda tangan dua rangkap, pilihan pengganti dan foto pesan izin, alasan lewat batas, tombol Batal proses, dan pembatalan pencatatan oleh admin.
- Menu Pembayaran di sidebar belum dibuat. Tautan "Kembali ke daftar pembayaran" membuka daftar pengajuan berstatus disetujui.
- Pengujian: 162 lulus. Tampilan laptop, HP, dan cetak diperiksa lewat Edge headless dengan data uji.

### Senin 28 Des 2026: dokumen dipindah ke `docs/`

- PRD, Architecture, Rule, Phases, Design, dan Memory dipindah ke `docs/`. Berkas lain tetap di root karena Laravel, Docker, npm, dan alat AI mencarinya di sana.

### Minggu 27 Des 2026: desain Figma untuk layar 1 sampai 5

- Formulir kelompok, status disetujui, status perlu revisi, daftar pengajuan, dan periksa pengajuan mengikuti Figma. Setelah desain direvisi, panel laptop memakai sidebar 240px (logo, ikon solid, Keluar di bawah) dan bar atas (pencarian, profil); HP tetap header dengan tombol menu. Ikon menu Kelompok, Akun, dan Pengaturan diambil dari heroicons karena tidak ada di Figma. Lonceng notifikasi, menu Pembayaran, Sanggahan, dan Rekap di Figma belum ditampilkan karena fiturnya belum ada.
- Keputusan pemilik proyek: nama dan NIM perwakilan tetap hanya ditampilkan walau Figma menggambarnya sebagai isian; kolom nomor nota dan rekening dipertahankan walau tidak ada di Figma.
- Tidak dibuat karena fiturnya belum ada: menu Pembayaran, Sanggahan, Rekap, dan tombol Ajukan sanggahan (Tahap 7 sampai 9).
- `.env` lokal dibuat dari `.env.example` dan database lokal diisi data contoh.
- Watcher asset di Docker tidak mendeteksi perubahan di Windows. Solusi: `docker compose exec assets npm run build`.
- Pengujian: 151 lulus.

### Rabu 23 Des 2026: Fase 3, Tahap 6 (pemeriksaan panitia)

- Menambahkan daftar pengajuan dengan pencarian dan filter status.
- Menambahkan detail pengajuan, foto nota dan poster privat, data pengajuan, peringatan nota sama, serta riwayat.
- Menambahkan Setujui dengan hitungan preview dan biaya tidak diganti, Minta revisi, Tolak, Batalkan persetujuan, dan Buka kembali melalui kelas aksi.
- Semua route pemeriksaan dilindungi Policy; semua perubahan status memakai kelas aksi dan riwayat.
- Pengujian: 151 lulus. Pint bersih.

### Rabu 23 Des 2026: dokumen disusun ulang

- PANDUAN, ALUR, ROADMAP, dan HISTORY dipindahkan ke PRD, Architecture, Rule, Phases, dan Memory. DESIGN menjadi Design. Isi aturan tidak berubah.
- Tidak dipindahkan: salinan file Docker (sudah ada di repositori), langkah server (sudah ada di README), dan prompt tahap 1 sampai 5.

### Rabu 23 Des 2026: Fase 3, Tahap 5 (beranda dan halaman kelompok)

- Beranda `/` berisi aturan, plafon, jadwal, tempat, dan kontak dari Pengaturan.
- Halaman `/k/{token}`: formulir pengajuan, status, alasan revisi atau penolakan, jadwal pengambilan, kirim ulang, dan bukti bayar. Status hanya diubah lewat `SubmitClaim` dan `ResubmitClaim`.
- File bukti dibuka lewat `/k/{token}/berkas/{nota|poster|bukti}`, hanya milik kelompok itu. Halaman bertoken memakai `noindex`, `no-referrer`, dan `no-store`.
- Batas permintaan: 60 per menit per tautan, dan 600 per menit per IP.
- Nominal boleh ditulis `85000` atau `85.000`. Koma dan desimal ditolak.
- Teks aturan di `resources/views/components/aturan.blade.php` disusun dari PANDUAN dan ALUR. Panitia perlu memeriksanya.
- Sanggahan belum ada (Tahap 8).
- Masalah: `ExampleTest` tanpa `RefreshDatabase` meninggalkan baris Pengaturan di database uji setelah beranda membacanya. Solusi: tambahkan trait itu.
- Pengujian: 147 lulus. Belum dicoba dari HP dengan foto asli.
- Belum ditangani: log akses Apache mencatat alamat lengkap, termasuk token kelompok. Diperiksa di Tahap 10.

### Rabu 23 Des 2026: panel diganti dari Filament ke Blade dan Turbo

- Alasan: pemilik proyek menguasai Laravel MVC dan Blade, dan akan merawat kodenya sendiri. Diganti sebelum Tahap 6 selagi baru ada tiga halaman panel.
- Panel ditulis ulang dengan route, Controller, Form Request, dan Blade. Versi Filament terakhir ada di commit `1aea28b`.
- Login dibuat sendiri: maksimal 5 percobaan gagal per menit untuk tiap email dan IP, dan akun nonaktif langsung dikeluarkan.
- Paket: `filament/filament` dan Livewire dihapus, `openspout/openspout` dan `@hotwired/turbo` dipasang.
- Kelompok mendapat kolom angkatan. Nama kelompok unik per angkatan, dan daftarnya bisa disaring. Format tempel daftar: `24; Kelompok 1; Budi Santoso; 0123456789`.
- Kelas aksi, model, dan aturan uang tidak berubah.
- Masalah: setelah Livewire dihapus, halaman depan error karena view lama masih tersimpan. Solusi: `php artisan view:clear`.
- Diperiksa di browser (Edge) sebagai admin, termasuk ukuran HP. Pengujian: 117 lulus.

### Rabu 23 Des 2026: penyederhanaan peran dan pencegahan kecurangan

Keputusan dan alasannya ada di ALUR.md. PANDUAN sudah disesuaikan.

- Peran verifikator, bendahara, dan pencatat digabung menjadi `panitia`. Akun lama diubah otomatis oleh migrasi.
- Penyetuju tidak bisa membayar pengajuan yang sama, termasuk admin.
- Perwakilan (nama dan NIM) didaftarkan admin per kelompok. Saat tunai, NIM pengambil harus sama, kecuali pengganti dengan pesan izin.
- Kolom nomor nota, dan pendeteksi nota yang sama berdasarkan nomor atau file foto. Peringatannya tampil di Tahap 6.
- Nota asli wajib diterima sebelum pembayaran tunai maupun transfer dicatat.
- Peserta tetap tanpa login.
- Pengujian: 113 lulus.

### Rabu 23 Des 2026: Fase 2, Tahap 4 (hak akses, pengaturan, akun, kelompok)

- Panel `/panitia` mendapat halaman Pengaturan, Akun panitia, dan Kelompok, semuanya hanya untuk admin. Hak akses seluruh tabel peran ada di `app/Policies`.
- Kelompok: tempel daftar nama dengan pratinjau, salin tautan, ganti tautan, unduh daftar tautan (xlsx, sel teks).
- Plafon terkunci setelah ada persetujuan, dijaga di server lewat `UpdateSettings`.
- Admin pertama dibuat dengan `php artisan panitia:admin`. Admin tidak bisa menurunkan peran atau menonaktifkan akunnya sendiri, dan akun tidak bisa dihapus.
- Pesan validasi bahasa Indonesia di `lang/id/validation.php`.
- Diperiksa di browser (Edge) sebagai admin: login, Kelompok, pratinjau impor, dan Pengaturan.
- Tautan kelompok `/k/{token}` masih 404 sampai Tahap 5.

### Rabu 23 Des 2026: vendor dipindah ke volume Docker

- Halaman panel butuh sekitar 10 detik karena PHP membaca ribuan file dari drive Windows. `vendor` dipindah ke volume Docker `vendor` (`compose.yaml`, `Dockerfile`). Halaman login menjadi sekitar 0,3 detik.
- Akibatnya `compose.yaml` dan `Dockerfile` berbeda dari PANDUAN Bagian B, dan folder `vendor` di Windows tidak lagi diperbarui.

### Selasa 22 Des 2026: Fase 2, Tahap 3 (logika uang dan status)

- Membuat 11 kelas aksi di `app/Actions`, rumus nominal (`App\Support\Reimbursement`), terbilang (`App\Support\Terbilang`), dan hak akses aksi (`SubmissionPolicy`).
- Pelanggaran aturan melempar `ActionNotAllowed` dengan pesan yang siap ditampilkan ke pengguna.
- Pengujian: 95 lulus, termasuk semua kombinasi aksi dengan status dan aksi dengan peran.
- Uji serentak (6 proses sungguhan, manual di `reimburse_test`): satu pembayaran, satu pemroses, satu pengajuan per kelompok, dan nomor bukti tidak kembar.
- Tafsiran aturan: batas pengambilan berlaku untuk tunai dan transfer; proses bayar yang lewat 15 menit dianggap berhenti; hanya pemrosesnya yang bisa menekan Batal; jika metode "keduanya", bendahara boleh membayar tunai walau kelompok mengisi rekening.

### Selasa 22 Des 2026: warna dan font dasar

- Panel panitia memakai biru `#093697`, kuning `#ECCA2E`, dan Poppins. Mode gelap dimatikan karena DESIGN.md hanya punya palet terang.
- Warna dan font didaftarkan di `resources/css/app.css` untuk halaman kelompok (Tahap 5).
- File Poppins 400, 500, dan 600 beserta lisensi OFL disimpan di `public/fonts/poppins`.

### Selasa 22 Des 2026: perbaikan tampilan panel tanpa CSS

- Gejala: `/panitia/login` tampil sebagai HTML polos karena semua CSS dan JS Filament 404.
- Penyebab: `filament:install` di Tahap 1 terhenti karena error izin `.gitignore`, sehingga aset tidak tersalin ke `public/`. Pemeriksaan Tahap 1 hanya melihat status halaman, bukan asetnya.
- Solusi: `docker compose exec app php artisan filament:assets`, dan aset hasil salinan dimasukkan ke `.gitignore`. Di komputer lain aset tersalin otomatis saat `composer install`.

### Selasa 22 Des 2026: Fase 1, Tahap 2 (database dan data contoh)

- Membuat enum, migrasi, model, relasi, dan factory sesuai skema PANDUAN. `no_rekening` terenkripsi.
- `status`, `nominal_disetujui`, serta kolom persetujuan dan proses bayar tidak bisa diisi massal. Riwayat (`activity_logs`) menolak diubah atau dihapus lewat model.
- `DemoSeeder` membuat 4 akun, pengaturan (plafon Rp75.000), dan 6 kelompok, satu per status. Seeder hanya berjalan di `local` dan `testing`.
- Pengujian: 15 lulus. `migrate:fresh --seed` di laptop berhasil.
- Bug yang ditemukan pengujian: pembayaran transfer contoh menempel ke pengajuan lain karena state factory `transfer()` menimpa `for()`. Diperbaiki dengan mengisi `submission_id` langsung.
- Metode pilihan kelompok tidak punya kolom sendiri di skema. Pengajuan yang berisi data rekening dianggap memilih transfer.

### Selasa 22 Des 2026: rencana tes lewat Tailscale

- Pengembangan di Docker (Windows), tes di laptop Linux lewat Tailscale. Langkahnya ditulis di README.md. Build produksi dan langkah ini belum pernah dicoba.

### Selasa 22 Des 2026: arahan desain

- Menetapkan warna utama `#093697`, warna kedua `#ECCA2E`, dan font Poppins. Aturan pemakaiannya ada di DESIGN.md. Belum diterapkan ke kode.

### Selasa 22 Des 2026: Fase 1, Tahap 1 (siapkan proyek)

Dikerjakan:
- Membuat ROADMAP.md: 7 fase, target semua fitur bisa dites Senin 28 Des 2026.
- Membuat proyek Laravel 13 dan memindahkannya ke folder utama.
- Membuat file Docker dari PANDUAN Bagian B: `Dockerfile`, `compose.yaml`, `compose.prod.yaml`, `docker/php.ini`, `docker/Caddyfile`, `docker/mysql/01-database-test.sql`, `.dockerignore`, `.env.example`, `.env.production.example`.
- `phpunit.xml` memakai MySQL `reimburse_test` (force) supaya pengujian tidak menyentuh database utama.
- `config/app.php` memakai `APP_TIMEZONE` (default `Asia/Jakarta`). `bootstrap/app.php` memakai `trustProxies(at: '*')`.
- Font Bunny dihapus dari `vite.config.js` dan `resources/css/app.css`, diganti font sistem.
- Image `app` berhasil di-build. MySQL dan phpMyAdmin menyala, `key:generate` dan `migrate` berhasil.

Masalah dan solusi:
- `composer create-project` lewat image `composer:2` terputus di tengah ("vendor does not exist and could not be created"), sehingga `vendor` setengah jadi. Solusi: hapus `vendor`, buat folder `bootstrap/cache` dan `storage/*`, lalu `composer install` dari dalam container `app`.
- Bind mount Windows membuat folder proyek terbaca milik root dengan izin 755, sehingga pengguna `www-data` di container tidak bisa menulis (`bootstrap/cache`, `composer.json`). Solusi sementara: `docker compose exec -u root app chmod -R a+rwX ...`. Solusi tetap yang disarankan PANDUAN: pindahkan proyek ke dalam WSL.

Dikerjakan (lanjutan):
- Filament 5 dan Laravel Boost terpasang. Panel dibuat dengan ID `panitia` di `/panitia` (`PanitiaPanelProvider`). `.ai/guidelines/reimburse.md` dibuat.
- Pengujian bawaan lulus (2 dari 2) dan terbukti memakai database `reimburse_test` (MySQL). Pint dijalankan.
- Terbukti hidup: http://localhost:8000, http://localhost:8000/panitia/login, dan phpMyAdmin http://localhost:8081 (semua HTTP 200).

Catatan tambahan:
- `filament:install --panels` tanpa interaksi membuat panel `admin`; dihapus dan diganti `make:filament-panel panitia`.
- `composer require filament/filament` memakan waktu belasan menit karena bind mount Windows sangat lambat. Pindah ke WSL sangat disarankan sebelum Fase 2.

Yang harus dijalankan sendiri: `docker compose exec app php artisan boost:install --guidelines --skills` (interaktif, pilih alat AI), dan membuat repositori GitHub privat lalu `git remote add` dan `git push`.