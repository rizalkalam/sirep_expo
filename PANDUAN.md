# PANDUAN: website reimburse poster A1

Satu file ini cukup untuk memulai vibe coding. Isinya konteks proyek (Bagian A), file Docker (Bagian B), prompt per tahap (Bagian C), dan pemasangan di VPS (Bagian D).

## Mulai dari sini

1. Pasang [Docker](https://docs.docker.com/get-started/get-docker/), Git, dan alat AI coding pilihanmu. PHP, Composer, Node.js, dan MySQL tidak perlu dipasang. Di Windows, simpan proyek di dalam WSL supaya cepat.
2. Buat folder kosong, misalnya `reimburse-poster`, lalu simpan file ini di dalamnya dengan nama `PANDUAN.md`.
3. Buka folder itu di alat AI, lalu kirim prompt tahap 1 dari Bagian C.
4. Lanjutkan satu tahap setiap kali. Coba hasilnya sendiri dan simpan ke Git sebelum ke tahap berikutnya.

Alamat setelah tahap 1 selesai:

| Bagian | Alamat |
| --- | --- |
| Website | http://localhost:8000 |
| Panel panitia | http://localhost:8000/panitia |
| phpMyAdmin | http://localhost:8081 (pengguna `reimburse`, kata sandi `DB_PASSWORD` di `.env`) |

Perintah harian:

```bash
docker compose up -d                          # menyalakan
docker compose stop                           # mematikan, data tetap ada
docker compose logs -f app                    # melihat error
docker compose exec app php artisan test      # menjalankan pengujian
```

## Bagian A. Konteks proyek

Website untuk panitia kampus yang mengganti biaya cetak satu poster A1 per kelompok. Tujuan utamanya: setiap kelompok dibayar tepat satu kali dan setiap pembayaran punya bukti. Jika ada aturan uang yang bertentangan atau belum jelas, tanya dulu, jangan menebak.

Tidak termasuk versi pertama: transfer otomatis, WhatsApp API, akun peserta, OCR nota, aplikasi mobile, dan banyak acara dalam satu sistem.

### Teknologi

- Laravel 13, PHP 8.5, MVC biasa dengan Blade untuk panitia dan kelompok, Hotwire Turbo untuk perpindahan halaman yang cepat, Tailwind untuk tampilan. Tidak memakai Filament atau Livewire.
- Docker Compose di laptop dan VPS. MySQL 8.4 di semua lingkungan, termasuk pengujian. Jangan memakai SQLite.
- phpMyAdmin hanya untuk melihat data. Status dan pembayaran tidak boleh diubah dari sana karena melewati pemeriksaan dan riwayat.
- PHPUnit untuk pengujian, Pint untuk format kode
- `QUEUE_CONNECTION=sync`. Tidak ada queue worker, Redis, atau layanan pihak ketiga.
- Jangan menambah paket Composer atau npm tanpa meminta izin. Ekspor Excel memakai `openspout/openspout`.
- Turbo: formulir yang berhasil harus diakhiri `redirect()`. Tautan unduhan dan halaman cetak diberi `data-turbo="false"`. Pasang listener JavaScript di `document`, bukan `DOMContentLoaded`.

### Bahasa dan format

- Semua teks yang dilihat pengguna memakai bahasa Indonesia yang singkat dan jelas. Nama kelas dan metode memakai bahasa Inggris, nama kolom mengikuti skema di bawah.
- Rupiah ditampilkan sebagai `Rp75.000`. Tanggal ditampilkan sebagai `15/01/2027 10:05`.
- Zona waktu aplikasi `Asia/Jakarta`, diatur di `config/app.php` lewat `env('APP_TIMEZONE', 'Asia/Jakarta')`.

### Peran

Enum `UserRole`: `admin`, `panitia`. Satu orang punya satu akun, dan satu akun punya satu peran. Peserta tidak punya akun. Alasan dan alur lengkapnya ada di `ALUR.md`.

| Aksi | admin | panitia |
|---|---|---|
| Melihat pengajuan, foto nota, foto poster, nomor rekening | ya | ya |
| Menyetujui, meminta revisi, menolak, membatalkan persetujuan, membuka kembali yang ditolak | ya | ya |
| Memproses dan mencatat pembayaran, mencetak tanda terima, tutup kas | ya | ya |
| Mengirim pesan, menjawab sanggahan, ekspor | ya | ya |
| Membatalkan pencatatan bayar, mencatat bayar lewat batas pengambilan | ya | tidak |
| Pengaturan, kelompok, akun | ya | tidak |

- Orang yang menyetujui tidak boleh memproses atau mencatat pembayaran pengajuan yang sama, termasuk admin. Jadi minimal harus ada dua akun aktif milik dua orang.
- Panel panitia ada di `/panitia`. Semua route-nya memakai middleware `auth`, `auth.session`, dan `aktif` (`EnsureUserIsActive`), sehingga akun nonaktif langsung dikeluarkan.
- Hak akses dijaga dengan Policy di server, dipasang pada route lewat `->can()`. Menyembunyikan tombol saja tidak cukup.

### Status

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
| disetujui | sudah_diambil | panitia, admin (bukan penyetujunya) | pembayaran tunai lengkap |
| disetujui | sudah_ditransfer | panitia, admin (bukan penyetujunya) | pembayaran transfer lengkap |
| sudah_diambil, sudah_ditransfer | disetujui | admin | pembatalan pencatatan yang keliru, alasan wajib |

Kelompok tidak bisa mengubah pengajuan yang berstatus `diajukan`. Panitia harus meminta revisi lebih dulu.

### Aturan uang

1. `nominal_disetujui = min(max(nominal_nota - biaya_tidak_diganti, 0), plafon)`. Buat satu fungsi untuk rumus ini dan pakai di semua tempat.
2. `biaya_tidak_diganti` diisi panitia yang memeriksa: jasa desain, ongkos kirim, bingkai, dan cetak ulang karena salah file.
3. `nominal_disetujui` disimpan saat persetujuan. Plafon tidak bisa diubah selama ada pengajuan berstatus disetujui atau sudah dibayar.
4. Nominal pembayaran diambil dari `nominal_disetujui` di server. Jangan menerima nominal dari formulir bayar.
5. Semua nominal bertipe integer rupiah. Jangan memakai float.
6. Metode bayar harus sesuai Pengaturan: `tunai`, `transfer`, atau `keduanya`.

### Proses bayar

Dua langkah agar dua panitia tidak menyerahkan uang untuk kelompok yang sama:

1. **Proses bayar** (`StartPayment`): kunci baris, pastikan status `disetujui`, lalu isi `processing_by` dan `processing_at`. Jika orang lain memulai kurang dari 15 menit yang lalu, tolak dan tampilkan namanya.
2. **Konfirmasi** (`RecordPayment`): dalam satu `DB::transaction` dengan `lockForUpdate()`, periksa ulang bahwa status masih `disetujui` dan `processing_by` adalah pengguna ini. Lalu simpan `payments`, ubah status, kosongkan `processing_*`, dan tulis log.

Sediakan tombol Batal untuk melepas proses. Unique index di `payments.submission_id` adalah penjaga terakhir; tangkap pelanggarannya dan tampilkan pesan yang jelas, bukan halaman error.

- Tunai dan transfer: nota asli wajib sudah diterima dan dicap SUDAH DIREIMBURSE (`nota_asli_diterima`).
- `pengambil_nim` harus sama dengan NIM perwakilan terdaftar, kecuali `is_pengganti`.
- Tunai: `pengambil_nama`, `pengambil_nim`, dan foto tanda terima yang sudah ditandatangani wajib. Jika `is_pengganti`, foto pesan izin juga wajib.
- Transfer: bukti transfer wajib. Tampilkan peringatan jika nama pemilik rekening berbeda dari nama perwakilan.
- Lewat batas pengambilan: hanya admin, `alasan_telat` wajib.
- Pembatalan pencatatan: simpan salinan lengkap data pembayaran ke `activity_logs.data`, hapus baris `payments`, pertahankan file bukti, dan kembalikan status ke `disetujui`.

### Skema data

- `users`: name, email unik, password, role, is_active
- `settings`: satu baris; plafon, metode_bayar, kas_awal, batas_pengajuan, jadwal_pengambilan (teks), tempat_pengambilan, batas_pengambilan, batas_sanggahan, kontak
- `groups`: angkatan (tahun, misalnya 2024), nama unik di dalam satu angkatan, perwakilan_nama, perwakilan_nim, token unik (40 karakter dari `Str::random(40)`)
- `submissions`: group_id unik, no_bukti unik, judul_poster, perwakilan_nama, perwakilan_nim, whatsapp, tanggal_cetak, percetakan, nomor_nota nullable, nominal_nota, biaya_tidak_diganti (awal 0), nominal_disetujui nullable, status, catatan nullable, bank nullable, no_rekening nullable dan terenkripsi, pemilik_rekening nullable, nota_path, nota_hash (SHA-256), poster_path, setuju_aturan_pada, approved_by, approved_at, processing_by, processing_at
- `payments`: submission_id unik, metode, nominal, nota_asli_diterima, dibayar_pada, dibayar_oleh, pengambil_nama, pengambil_nim, is_pengganti, bukti_path, izin_path, alasan_telat
- `disputes`: submission_id, isi, balasan, dijawab_oleh, dijawab_pada
- `cash_closings`: tanggal unik, kas_seharusnya, kas_dihitung, tanda_terima_seharusnya, tanda_terima_dihitung, catatan, ditutup_oleh
- `activity_logs`: submission_id nullable, user_id nullable (kosong berarti kelompok), aksi, status_lama, status_baru, alasan, data (JSON), created_at. Tidak ada fitur ubah atau hapus.

Perwakilan didaftarkan admin di `groups`, lalu disalin ke `submissions` saat dikirim. Kelompok tidak bisa mengubahnya, dan admin hanya bisa menggantinya sebelum pengajuan atau saat `perlu_revisi`. Tampilkan peringatan jika `nota_hash` atau `nomor_nota` sama dengan pengajuan lain.

Batas tanggal berlaku sampai akhir hari tersebut. NIM, nomor WhatsApp, dan nomor rekening adalah string. Pengajuan dan pembayaran memakai foreign key `restrictOnDelete`. `no_bukti` berformat `RB-001`, dibuat di dalam transaksi pengajuan, dan tidak pernah berubah.

### Susunan kode

- Setiap perubahan status ada di kelas aksi `app/Actions/`: `SubmitClaim`, `ResubmitClaim`, `RequestRevision`, `RejectClaim`, `ApproveClaim`, `CancelApproval`, `ReopenRejectedClaim`, `StartPayment`, `ReleasePayment`, `RecordPayment`, `VoidPayment`.
- Alurnya: `routes/web.php`, Form Request (validasi), Controller, kelas aksi, Model, lalu Blade. Controller panitia ada di `app/Http/Controllers/Panitia`, dan komponen Blade di `resources/views/components`.
- Controller hanya memanggil kelas aksi. Jangan mengubah `status` langsung dari Controller, dan jangan menyediakan kolom status di formulir edit.
- Setiap kelas aksi memeriksa hak akses, memeriksa status awal, memakai transaksi, dan menulis `activity_logs`.

### File dan keamanan

- Semua unggahan masuk ke disk `local` yang privat. Jangan memakai disk `public` atau `storage:link` untuk bukti.
- Terima JPG, PNG, WebP, dan PDF, maksimal 10 MB. Periksa jenis file di server dan pakai nama acak.
- File dibuka lewat route yang menerima ID pengajuan dan jenis file, bukan path. Panitia diperiksa lewat Policy. Kelompok hanya bisa membuka file miliknya sendiri lewat token.
- Halaman kelompok ada di `/k/{token}`. Token salah menghasilkan 404. Pasang rate limit per token, bukan hanya per IP, karena Wi-Fi kampus memakai satu IP bersama. Pasang juga `noindex`, dan `Referrer-Policy: no-referrer`.
- Jangan menulis token, nomor rekening, atau isi unggahan ke log aplikasi.
- Saat mengekspor, tulis NIM, WhatsApp, dan rekening sebagai sel teks. Jangan mengubah masukan pengguna menjadi formula Excel.

### Cara kerja

- PHP, Composer, dan npm dijalankan di dalam Docker, bukan di laptop. Awali perintah PHP dan Composer dengan `docker compose exec app`, dan perintah npm dengan `docker compose exec assets`.
- Kerjakan satu tahap dari Bagian C setiap kali. Jangan mengerjakan tahap berikutnya tanpa diminta.
- Untuk logika uang dan status, tulis pengujian lebih dulu.
- Sebelum menyatakan selesai, jalankan `docker compose exec app php artisan test` dan `docker compose exec app vendor/bin/pint`, lalu laporkan hasilnya apa adanya.
- Jangan menghapus atau melonggarkan pengujian agar lulus.
- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe` di server.
- Jangan menjalankan `docker compose down -v`. Opsi `-v` menghapus database dan semua foto bukti.
- Jangan memasukkan `.env` ke Git.

### Halaman

| Halaman | Isi utama | Selesai jika |
| --- | --- | --- |
| Beranda | Aturan, plafon, jadwal, tempat, kontak | Semua nilai berasal dari Pengaturan |
| Tautan kelompok | Formulir, status, alasan revisi, sanggahan | Tautan salah menampilkan 404, dan pengajuan kedua tidak bisa dibuat |
| Dasbor panitia | Jumlah dan nominal per status, belum mengajukan, sisa kas | Angka cocok dengan data pengajuan |
| Daftar pengajuan | Cari, saring status, foto bukti, riwayat | Panitia bisa memutuskan tanpa pindah halaman |
| Proses bayar | Peringatan status, data pengambil, unggah bukti | Dua klik bersamaan tetap menghasilkan satu pembayaran |
| Tanda terima | Dua rangkap A4, nominal, terbilang | Hasil cetak muat satu halaman |
| Pesan | Empat template dengan tombol WhatsApp dan salin | Data terisi otomatis dan nomor 08 diubah ke 62 |
| Sanggahan | Isi, balasan, status | Kelompok melihat balasan di tautannya |
| Rekap dan tutup kas | Kas seharusnya, kas dihitung, jumlah tanda terima, selisih | Selisih selain nol wajib diberi catatan |
| Ekspor | Data pengajuan dan pembayaran ke Excel | NIM dan nomor rekening tetap utuh, termasuk nol di depan |
| Pengaturan | Plafon, metode bayar, tanggal, tempat, kontak, kas awal | Hanya admin yang bisa mengubah |
| Kelompok dan akun | Impor kelompok, salin atau ganti tautan, kelola panitia | Tautan lama mati setelah diganti |

### Isi formulir pengajuan

- Nomor atau nama kelompok (tampil saja)
- Judul poster
- Nama dan NIM perwakilan (tampil saja, didaftarkan panitia)
- Nomor WhatsApp perwakilan
- Tanggal cetak dan nama percetakan
- Nomor nota (kosongkan jika nota tidak bernomor)
- Nominal pada nota
- Foto nota
- Foto poster yang sudah dicetak
- Nama bank atau e-wallet, nomor rekening, dan nama pemilik (khusus transfer)
- Persetujuan terhadap aturan reimburse

### Tanda terima

```text
TANDA TERIMA REIMBURSE POSTER A1

No. bukti       : RB-____
Kelompok        : ____________________
Judul poster    : ____________________

Saya yang bertanda tangan di bawah ini:

Nama            : ____________________
NIM             : ____________________

mewakili kelompok di atas, telah menerima uang reimburse
cetak poster A1 secara lengkap sebesar:

Nominal         : Rp__________________
Terbilang       : ____________________
Tanggal dan jam : ____________________

Kelompok kami tidak akan mengajukan klaim lagi
untuk poster yang sama.

Penerima                    Panitia


(__________________)        (__________________)
```

### Template pesan

#### Pengumuman aturan

> Halo semuanya! Biaya cetak poster A1 akan diganti panitia maksimal Rp`[plafon]` per kelompok. Mohon simpan **nota asli**, foto poster yang sudah dicetak, dan tentukan **satu perwakilan** untuk pengambilan. Isi formulir di `[tautan]` paling lambat `[tanggal]`. Jika ada pertanyaan, hubungi `[kontak]`. Terima kasih!

#### Jadwal pengambilan

> Halo Kelompok `[nomor]`, reimburse poster A1 sebesar Rp`[nominal]` sudah disetujui. Pengambilan oleh `[nama perwakilan]` pada `[tanggal, jam]` di `[tempat]`. Mohon bawa **KTM dan nota asli**. Batas akhir pengambilan `[tanggal]`.

#### Konfirmasi pembayaran

> Halo Kelompok `[nomor]`, reimburse poster A1 sebesar Rp`[nominal]` sudah diterima oleh `[nama]` pada `[tanggal, jam]` dengan nomor bukti RB-`[nomor]`. Jika ada yang tidak sesuai, mohon kabari kami paling lambat `[tanggal]`. Terima kasih!

#### Menjawab klaim belum mengambil

> Halo, terima kasih sudah menghubungi kami. Berdasarkan catatan kami, reimburse Kelompok `[nomor]` sudah diterima oleh `[nama]` pada `[tanggal, jam]` dengan nomor bukti RB-`[nomor]`. Tanda terimanya kami lampirkan. Mohon dicek dulu dengan anggota kelompok, dan kabari kami jika masih ada yang tidak sesuai.

## Bagian B. File Docker

Buat file berikut persis seperti ini pada tahap 1. `compose.yaml` dipakai di laptop, sedangkan `compose.prod.yaml` dipakai di VPS.

`Dockerfile`

```dockerfile
FROM php:8.5-apache AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf
ARG APP_UID=1000
RUN groupmod -o -g "$APP_UID" www-data && usermod -o -u "$APP_UID" www-data \
    && mkdir -p /var/www/html/vendor \
    && chown -R www-data:www-data /var/www
WORKDIR /var/www/html
USER www-data
EXPOSE 8080

FROM base AS vendor
COPY --chown=www-data:www-data . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

FROM node:24-alpine AS assets
WORKDIR /app
COPY --from=vendor /var/www/html ./
RUN npm install && npm run build

FROM vendor AS production
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
CMD ["sh", "-c", "php artisan migrate --force && php artisan optimize && exec apache2-foreground"]
```

`compose.yaml`

```yaml
# Untuk laptop. Kode dibaca langsung dari folder proyek.
services:
  app:
    build:
      context: .
      target: base
      args:
        APP_UID: ${APP_UID:-1000}
    ports:
      - "8000:8080"
    volumes:
      - .:/var/www/html
      - vendor:/var/www/html/vendor
    depends_on:
      mysql:
        condition: service_healthy

  assets:
    image: node:24-alpine
    working_dir: /app
    user: "${APP_UID:-1000}"
    environment:
      HOME: /tmp
    volumes:
      - .:/app
      - vendor:/app/vendor:ro
    command: sh -c "npm install && npm run build -- --watch"
    tty: true

  mysql:
    image: mysql:8.4
    environment:
      MYSQL_DATABASE: reimburse
      MYSQL_USER: reimburse
      MYSQL_PASSWORD: ${DB_PASSWORD:?isi DB_PASSWORD di .env}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD:?isi DB_ROOT_PASSWORD di .env}
    volumes:
      - mysql:/var/lib/mysql
      - ./docker/mysql:/docker-entrypoint-initdb.d:ro
    healthcheck:
      test: ["CMD-SHELL", "mysqladmin ping -h 127.0.0.1 -u reimburse -p$$MYSQL_PASSWORD --silent"]
      interval: 5s
      timeout: 5s
      retries: 30

  phpmyadmin:
    image: phpmyadmin:5.2
    environment:
      PMA_HOST: mysql
      UPLOAD_LIMIT: 64M
    ports:
      - "127.0.0.1:8081:80"
    depends_on:
      mysql:
        condition: service_healthy

volumes:
  mysql:
  vendor:
```

`compose.prod.yaml`

```yaml
# Untuk VPS. Aktif lewat COMPOSE_FILE=compose.prod.yaml di .env server.
services:
  app:
    build:
      context: .
      target: production
    restart: unless-stopped
    env_file: .env
    ports:
      - "127.0.0.1:8000:8080"
    volumes:
      - berkas:/var/www/html/storage/app
    depends_on:
      mysql:
        condition: service_healthy

  mysql:
    image: mysql:8.4
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: reimburse
      MYSQL_USER: reimburse
      MYSQL_PASSWORD: ${DB_PASSWORD:?isi DB_PASSWORD di .env}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD:?isi DB_ROOT_PASSWORD di .env}
    volumes:
      - mysql:/var/lib/mysql
    healthcheck:
      test: ["CMD-SHELL", "mysqladmin ping -h 127.0.0.1 -u reimburse -p$$MYSQL_PASSWORD --silent"]
      interval: 5s
      timeout: 5s
      retries: 30

  # Hanya bisa dibuka lewat tunnel SSH, tidak dari internet.
  phpmyadmin:
    image: phpmyadmin:5.2
    restart: unless-stopped
    environment:
      PMA_HOST: mysql
      UPLOAD_LIMIT: 64M
    ports:
      - "127.0.0.1:8081:80"
    depends_on:
      mysql:
        condition: service_healthy

  # HTTPS otomatis. Aktif jika COMPOSE_PROFILES=https di .env.
  caddy:
    image: caddy:2
    profiles: [https]
    restart: unless-stopped
    environment:
      DOMAIN: ${DOMAIN:-localhost}
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./docker/Caddyfile:/etc/caddy/Caddyfile:ro
      - caddy:/data
    depends_on:
      - app

volumes:
  mysql:
  berkas:
  caddy:
```

`docker/php.ini`

```ini
upload_max_filesize = 12M
post_max_size = 25M
memory_limit = 256M
expose_php = Off
```

`docker/mysql/01-database-test.sql`

```sql
CREATE DATABASE IF NOT EXISTS reimburse_test CHARACTER SET utf8mb4;
GRANT ALL PRIVILEGES ON reimburse_test.* TO 'reimburse'@'%';
```

`docker/Caddyfile`

```text
{$DOMAIN} {
    reverse_proxy app:8080
}
```

`.dockerignore`

```text
.git
.env
.env.*
!.env.example
node_modules
vendor
public/build
public/hot
storage/app/private
storage/logs/*.log
bootstrap/cache/*.php
```

`.env.example`

```dotenv
APP_NAME="Reimburse Poster A1"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=reimburse
DB_USERNAME=reimburse
DB_PASSWORD=rahasia-laptop
DB_ROOT_PASSWORD=rahasia-root-laptop

LOG_CHANNEL=stack
LOG_LEVEL=debug
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

`.env.production.example`

```dotenv
COMPOSE_FILE=compose.prod.yaml
COMPOSE_PROFILES=https
DOMAIN=reimburse.contoh.id

APP_NAME="Reimburse Poster A1"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://reimburse.contoh.id
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=reimburse
DB_USERNAME=reimburse
DB_PASSWORD=
DB_ROOT_PASSWORD=

LOG_CHANNEL=stderr
LOG_LEVEL=warning
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

## Bagian C. Prompt per tahap

Setelah setiap tahap, simpan dengan `git add -A && git commit -m "Tahap N"`. Jika hasilnya rusak, kamu bisa kembali ke tahap sebelumnya. Jika waktunya mepet, kerjakan tahap 1 sampai 7, lalu langsung ke tahap 10 dan Bagian D.

### Tahap 1. Siapkan proyek dengan Docker

```text
Baca PANDUAN.md sampai selesai. Sebutkan singkat bagian yang menurutmu bertentangan atau belum jelas, lalu kerjakan tahap 1 saja. Di laptop ini hanya ada Docker dan Git, jadi jangan memakai PHP, Composer, atau npm dari laptop.
1. Buat proyek Laravel 13 lewat image composer:2 di subfolder sementara, lalu pindahkan semua isinya, termasuk file tersembunyi, ke folder ini. Jangan menimpa PANDUAN.md. Pastikan pemilik file adalah pengguna laptop, bukan root.
2. Buat semua file di Bagian B. File .env.example menggantikan bawaan Laravel. Salin menjadi .env. Di Linux, jika `id -u` bukan 1000, tambahkan APP_UID ke .env.
3. Di phpunit.xml, pakai DB_CONNECTION=mysql dan DB_DATABASE=reimburse_test, keduanya dengan force="true", supaya pengujian tidak pernah menyentuh database utama.
4. Di config/app.php, isi timezone dengan env('APP_TIMEZONE', 'Asia/Jakarta'). Di bootstrap/app.php, tambahkan $middleware->trustProxies(at: '*') karena HTTPS ditangani Caddy.
5. Hapus font Bunny dari vite.config.js dan pakai font sistem, supaya build tidak bergantung pada situs lain.
6. Jalankan docker compose up -d --build, lalu lewat docker compose exec app: key:generate, composer require openspout/openspout, dan migrate. Lewat docker compose exec assets: npm install --save-dev @hotwired/turbo.
7. Pasang laravel/boost sebagai paket dev. Buat .ai/guidelines/reimburse.md yang berisi: wajib membaca PANDUAN.md sebelum setiap tugas, semua perintah lewat docker compose exec, dan status hanya boleh diubah lewat kelas aksi.
8. Jalankan semua pengujian, pastikan database reimburse_test yang dipakai, lalu buktikan website, /panitia, dan phpMyAdmin bisa dibuka.
```

Setelah itu jalankan sendiri perintah ini dan pilih alat AI yang kamu pakai. Perintah ini memasukkan pedoman proyek ke file instruksi alat tersebut:

```bash
docker compose exec app php artisan boost:install --guidelines --skills
```

Simpan ke GitHub setelah membuat repositori **privat** yang kosong. Pastikan `.env` tidak ikut muncul di `git status`.

```bash
git init -b main
git add -A && git status
git commit -m "Tahap 1"
git remote add origin git@github.com:NAMA_KAMU/reimburse-poster.git
git push -u origin main
```

### Tahap 2. Database dan data contoh

```text
Baca PANDUAN.md, lalu kerjakan tahap 2: database.
Buat enum, migrasi, model, relasi, dan factory sesuai skema di Bagian A PANDUAN.md. Enkripsi no_rekening lewat cast.
Buat seeder khusus lokal: 1 admin dan 2 panitia, pengaturan contoh dengan plafon Rp75.000, dan 6 kelompok dengan status berbeda.
Seeder akun contoh harus menolak berjalan di production.
Tulis pengujian bahwa satu kelompok tidak bisa punya dua pengajuan dan satu pengajuan tidak bisa punya dua pembayaran.
```

Cek: `docker compose exec app php artisan migrate:fresh --seed` berhasil, dan tabelnya terlihat di phpMyAdmin.

### Tahap 3. Logika uang dan status

```text
Baca PANDUAN.md, lalu kerjakan tahap 3: kelas aksi di app/Actions, tanpa tampilan.
Tulis pengujian lebih dulu, lalu implementasinya. Buat juga fungsi hitung nominal dan fungsi terbilang bahasa Indonesia.
Pengujian minimal:
- plafon 75.000, nota 85.000, tidak diganti 15.000 menghasilkan 70.000
- plafon 75.000, nota 85.000, tidak diganti 0 menghasilkan 75.000
- hasil 0 tidak bisa disetujui
- setiap perpindahan status yang tidak ada di tabel ditolak
- setiap peran hanya bisa melakukan aksi yang diizinkan
- penyetuju tidak bisa membayar pengajuan yang sama
- konfirmasi bayar kedua gagal dan tetap hanya ada satu baris payments
- panitia lain ditolak selama proses bayar berlangsung, dan diterima setelah 15 menit
- pembatalan pencatatan menyimpan salinan data pembayaran di log
- terbilang untuk 0, 11, 15, 100, 1.000, 70.000, 75.500, dan 1.250.000
```

Cek: semua pengujian lulus. Jangan lanjut jika ada yang gagal.

### Tahap 4. Login, pengaturan, dan kelompok

```text
Baca PANDUAN.md, lalu kerjakan tahap 4: panel panitia di /panitia.
Buat hak akses sesuai tabel peran, halaman Pengaturan, pengelolaan akun, dan pengelolaan kelompok.
Admin bisa menempel daftar kelompok, satu per baris: angkatan; nama kelompok; nama perwakilan; NIM. Tampilkan pratinjau, lewati nama yang sudah ada, lalu buat token otomatis.
Sediakan tombol salin tautan kelompok, ganti token, dan unduh daftar tautan.
Plafon terkunci sesuai aturan uang. Buat perintah artisan untuk membuat admin pertama dengan kata sandi yang diketik tersembunyi.
Tulis pengujian hak akses untuk setiap peran, termasuk akun nonaktif.
```

Cek: masuk dengan ketiga akun contoh dan pastikan menu masing-masing sesuai.

### Tahap 5. Halaman kelompok

```text
Baca PANDUAN.md, lalu kerjakan tahap 5: beranda aturan dan halaman kelompok di /k/{token}, dirancang untuk HP.
Formulir berisi semua data di bagian A "Isi formulir pengajuan" di PANDUAN.md. Data rekening hanya muncul dan wajib jika metode bayar memakai transfer. Jika metodenya keduanya, kelompok memilih salah satu.
Setelah dikirim, tampilkan nomor bukti, status, nominal disetujui, alasan revisi atau penolakan, serta jadwal pengambilan.
Saat Perlu revisi, formulir terbuka lagi dengan data lama dan foto lama boleh dipertahankan.
Setelah dibayar, tampilkan waktu, nama pengambil, dan bukti pembayaran milik kelompok itu.
Tangani batas waktu, token salah, unggahan gagal, dan tombol kirim yang ditekan dua kali. Tulis pengujiannya.
```

Cek: sambungkan HP ke Wi-Fi yang sama, buka `http://IP_LAPTOP:8000/k/TOKEN`, lalu isi formulir dengan foto asli.

### Tahap 6. Pemeriksaan panitia

```text
Baca PANDUAN.md, lalu kerjakan tahap 6: daftar dan detail pengajuan di panel.
Daftar bisa dicari dan disaring menurut status. Detail menampilkan foto nota dan poster yang bisa diperbesar, data pengajuan, dan riwayat.
Tombol Setujui meminta biaya tidak diganti dan langsung menampilkan nominal hasil hitungan sebelum dikonfirmasi.
Tombol Minta revisi, Tolak, Batalkan persetujuan, dan Buka kembali wajib meminta alasan.
Tampilkan peringatan dan tautan jika nota_hash atau nomor_nota sama dengan pengajuan lain (Submission::suspectedDuplicates()). Semua tombol memanggil kelas aksi.
```

Cek: setujui satu pengajuan, minta revisi satu, dan tolak satu. Riwayat ketiganya harus lengkap.

### Tahap 7. Pembayaran dan tanda terima

```text
Baca PANDUAN.md, lalu kerjakan tahap 7: proses bayar dan tanda terima.
Ikuti alur Proses bayar lalu Konfirmasi. Tampilkan status besar yang jelas: BOLEH DIBAYAR, SEDANG DIPROSES oleh siapa, atau SUDAH DIBAYAR beserta waktu dan pengambilnya.
Untuk tunai, tampilkan daftar periksa: cocokkan KTM, terima nota asli, beri tanda SUDAH DIREIMBURSE, hitung uang bersama, tanda tangan dua rangkap. Untuk transfer, nota asli juga wajib diterima dan dicap.
Jika pengguna adalah penyetujunya, tampilkan bahwa pembayaran harus dilakukan panitia lain.
Unggahan bukti harus bisa langsung memakai kamera HP.
Buat halaman cetak tanda terima sesuai bagian A "Tanda terima" di PANDUAN.md, dua rangkap di satu halaman A4, memakai CSS cetak browser tanpa paket PDF. Tanda terima bisa dicetak sebelum konfirmasi, tetapi hanya untuk pengajuan yang disetujui.
Admin bisa membatalkan pencatatan dengan alasan.
```

Cek: buka pengajuan yang sama di dua browser dengan dua akun, lalu coba bayar dari keduanya. Hanya satu yang boleh berhasil.

### Tahap 8. Pesan dan sanggahan

```text
Baca PANDUAN.md, lalu kerjakan tahap 8: pesan WhatsApp dan sanggahan.
Buat empat pesan dari bagian A "Template pesan" di PANDUAN.md dengan data terisi otomatis. Sediakan tombol salin untuk grup dan tombol wa.me untuk nomor perwakilan. Ubah awalan 08 menjadi 628.
Tampilkan peringatan jika ada data pesan yang belum diisi di Pengaturan.
Kelompok bisa mengirim sanggahan dari tautannya sampai batas sanggahan, dan panitia atau admin membalas dari panel. Balasan muncul di halaman kelompok.
```

### Tahap 9. Rekap, tutup kas, dan ekspor

```text
Baca PANDUAN.md, lalu kerjakan tahap 9: dasbor, tutup kas, dan ekspor.
Dasbor: jumlah dan nominal per status, kelompok yang belum mengajukan, total tunai, total transfer, disetujui tetapi belum dibayar, dan kas seharusnya (kas awal dikurangi total tunai).
Tutup kas harian: bandingkan kas dan jumlah tanda terima secara kumulatif sampai hari itu. Selisih selain nol wajib diberi catatan.
Ekspor Excel dengan openspout untuk admin dan panitia.
Tulis pengujian yang mencocokkan angka dasbor, tutup kas, dan ekspor dari data yang sama.
```

### Tahap 10. Pemeriksaan akhir

```text
Baca PANDUAN.md, lalu kerjakan tahap 10: periksa seluruh kode sebelum dipasang di server. Jangan menambah fitur.
Cari: akses file tanpa izin, aksi yang hanya dijaga dengan menyembunyikan tombol, perubahan status di luar kelas aksi, nominal dari browser, data pribadi di log, query berulang, dan pengujian yang kurang.
Laporkan temuan dari yang paling berbahaya, perbaiki, lalu jalankan semua pengujian.
```

Lalu simulasikan tiga kelompok sendiri: satu tunai, satu transfer, dan satu ditolak lalu menyanggah. Pastikan angka di dasbor dan Excel cocok dengan hitungan manual.

### Jika AI mulai melenceng

```text
Berhenti menambah kode. Bandingkan perubahan sejak commit terakhir dengan PANDUAN.md.
Sebutkan apa yang di luar tahap ini, apa yang melanggar aturan, dan perbaikan terkecil yang dibutuhkan.
```

Untuk memperbaiki bug, tulis langkah kejadiannya, hasil yang muncul, hasil yang seharusnya, dan pesan error lengkap. Minta AI membuat pengujian yang gagal lebih dulu.

## Bagian D. Pasang di VPS atau server sendiri

Siapkan server Linux dengan [Docker Engine](https://docs.docker.com/engine/install/) dan Git, serta domain yang mengarah ke IP server. Port 80 dan 443 harus bisa diakses dari internet supaya HTTPS otomatis berfungsi. Untuk repositori privat, daftarkan kunci SSH server sebagai [deploy key](https://docs.github.com/en/authentication/connecting-to-github-with-ssh/managing-deploy-keys).

### Pemasangan pertama

```bash
git clone git@github.com:NAMA_KAMU/reimburse-poster.git
cd reimburse-poster
cp .env.production.example .env
chmod 600 .env
openssl rand -hex 24      # untuk DB_PASSWORD
openssl rand -hex 24      # untuk DB_ROOT_PASSWORD
nano .env                 # isi kedua kata sandi, DOMAIN, dan APP_URL
docker compose build
docker compose run --rm --no-deps app php artisan key:generate --show
nano .env                 # tempel hasilnya ke APP_KEY
docker compose up -d
docker compose ps
```

Migrasi database berjalan otomatis setiap kali aplikasi menyala. Setelah itu, buat admin pertama dengan perintah yang dibuat pada tahap 4, lewat `docker compose exec app`. Jangan menjalankan seeder contoh di server.

- Simpan salinan `.env` di tempat aman. Tanpa `APP_KEY`, nomor rekening yang terenkripsi tidak bisa dibaca lagi.
- Kata sandi MySQL hanya dibaca saat database pertama kali dibuat. Mengubahnya di `.env` setelah itu tidak mengubah kata sandi database.
- Jika server sudah memakai Nginx atau web server lain, kosongkan `COMPOSE_PROFILES` dan arahkan web server itu ke `http://127.0.0.1:8000`. Teruskan header `Host`, `X-Forwarded-For`, dan `X-Forwarded-Proto`, lalu izinkan unggahan sampai 25 MB.

### Membuka phpMyAdmin di server

phpMyAdmin sengaja tidak bisa dibuka dari internet. Jalankan ini di laptop, biarkan terminalnya terbuka, lalu buka http://localhost:9081:

```bash
ssh -L 9081:127.0.0.1:8081 PENGGUNA@IP_SERVER
```

### Memperbarui website

Cadangkan dulu, lalu:

```bash
git pull
docker compose up -d --build
```

### Mencadangkan data

```bash
mkdir -p ~/cadangan && chmod 700 ~/cadangan
docker compose exec -T mysql sh -c 'exec mysqldump --single-transaction --no-tablespaces -u reimburse -p"$MYSQL_PASSWORD" reimburse' > ~/cadangan/db-$(date +%F).sql
docker compose exec -T app tar -C /var/www/html/storage/app -czf - . > ~/cadangan/berkas-$(date +%F).tgz
```

Salin kedua file ke luar server setiap hari selama masa pembayaran. Jangan pernah menjalankan `docker compose down -v`, karena perintah itu menghapus database dan semua foto bukti.

### Pemeriksaan sebelum tautan dibagikan

- [ ] `https://` aktif dan halaman error tidak menampilkan kode
- [ ] Alamat `/.env` tidak bisa dibuka
- [ ] Port 8000 dan 8081 tidak bisa dibuka lewat IP server
- [ ] Foto 8 MB dari HP berhasil diunggah
- [ ] Bukti tidak bisa dibuka tanpa login atau token kelompok
- [ ] Data dan foto tetap ada setelah `docker compose up -d --build`
- [ ] Cadangan pernah dicoba dipulihkan
- [ ] Data percobaan sudah dibersihkan
