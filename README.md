# Reimburse Poster A1

Website untuk panitia kampus yang mengganti biaya cetak satu poster A1 per kelompok. Setiap kelompok dibayar tepat satu kali dan setiap pembayaran punya bukti.

Stack: Laravel 13, PHP 8.5, Blade + Hotwire Turbo, Tailwind, MySQL 8.4, Docker Compose.

Dokumen proyek:

| File | Isi |
| --- | --- |
| [docs/PRD.md](docs/PRD.md) | Tujuan, alur, halaman, isi formulir, tanda terima, template pesan |
| [docs/Architecture.md](docs/Architecture.md) | Teknologi, susunan kode, skema data |
| [docs/Rule.md](docs/Rule.md) | Aturan uang, status, peran, keamanan, cara kerja |
| [docs/Phases.md](docs/Phases.md) | Fase, jadwal, dan prompt tahap berikutnya |
| [docs/Design.md](docs/Design.md) | Warna dan font |
| [docs/Memory.md](docs/Memory.md) | Keadaan sekarang, keputusan, riwayat |

## Susunan kode

MVC Laravel biasa. Semua alamat tertulis di `routes/web.php`.

| Folder | Isi |
| --- | --- |
| `app/Http/Controllers` | Menerima permintaan dan memilih halaman |
| `app/Http/Requests` | Validasi formulir |
| `app/Actions` | Aturan uang dan status. Controller tidak boleh mengubah status langsung |
| `app/Policies` | Hak akses admin dan panitia |
| `app/Models`, `app/Enums` | Data dan pilihan tetap |
| `app/Support` | Rumus nominal, terbilang, impor, ekspor |
| `resources/views` | Blade. Bagian yang berulang ada di `components` |

## Menjalankan di laptop

Yang dibutuhkan hanya Docker dan Git. PHP, Composer, Node.js, dan MySQL tidak perlu dipasang. Di Windows, sebaiknya simpan proyek di dalam WSL; di folder Windows biasa, izin file di container bisa bermasalah (lihat Pemecahan masalah).

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

| Bagian | Alamat |
| --- | --- |
| Website | http://localhost:8000 |
| Panel panitia | http://localhost:8000/panitia |
| phpMyAdmin | http://localhost:8081 (pengguna `reimburse`, kata sandi `DB_PASSWORD` di `.env`) |

phpMyAdmin hanya untuk melihat data. Jangan mengubah status atau pembayaran dari sana.

### Data contoh

```bash
docker compose exec app php artisan migrate:fresh --seed   # menghapus semua data lokal
```

Akun: `admin@contoh.test`, `panitia1@contoh.test`, `panitia2@contoh.test`, semuanya dengan kata sandi `password`. Hanya untuk laptop pengembangan; seeder menolak berjalan jika `APP_ENV=production`.

Untuk mencoba dari database kosong dengan satu akun admin (`admin@contoh.test`, kata sandi `password`) dan pengaturan dasar (maksimal diganti Rp75.000, tunai atau transfer):

```bash
docker compose exec app php artisan migrate:fresh --seeder=AkunUjiSeeder   # menghapus semua data lokal
```

## Perintah harian

Semua perintah PHP dan npm dijalankan di dalam Docker:

```bash
docker compose up -d                                  # menyalakan
docker compose stop                                   # mematikan, data tetap ada
docker compose logs -f app                            # melihat error
docker compose exec app php artisan <perintah>        # artisan
docker compose exec app composer <perintah>           # composer
docker compose exec assets npm <perintah>             # npm
docker compose exec app php artisan test              # pengujian
docker compose exec app vendor/bin/pint               # format kode
```

Jangan menjalankan `docker compose down -v`: opsi `-v` menghapus database dan semua foto bukti.

## Tes di laptop Linux lewat Tailscale

Laptop Linux menjalankan versi produksi, lalu dibuka dari perangkat lain di tailnet yang sama. Laptop Linux harus sudah memiliki Docker, Git, dan Tailscale yang aktif.

```bash
git clone https://github.com/rizalkalam/sirep_expo.git
cd sirep_expo
cp .env.production.example .env
chmod 600 .env
nano .env
```

Isi di `.env`:

```dotenv
COMPOSE_PROFILES=
APP_URL=https://NAMA-LAPTOP.NAMA-TAILNET.ts.net
DB_PASSWORD=hasil-openssl-rand-hex-24
DB_ROOT_PASSWORD=hasil-openssl-rand-hex-24
```

`COMPOSE_PROFILES` dikosongkan karena HTTPS ditangani Tailscale, bukan Caddy. Nama alamat bisa dilihat dengan `tailscale status` atau di konsol admin Tailscale.

```bash
docker compose build
docker compose run --rm --no-deps app php artisan key:generate --show   # tempel ke APP_KEY di .env
docker compose up -d
sudo tailscale serve --bg 8000
```

Buka alamat `https://...ts.net` tadi dari perangkat yang terhubung ke Tailscale. MagicDNS dan HTTPS harus aktif di konsol admin Tailscale. Untuk memperbarui: `git pull`, lalu `docker compose up -d --build`.

`tailscale serve` hanya bisa dibuka dari tailnet. Jangan memakai `tailscale funnel` untuk tes biasa karena itu membuka website ke internet.

## Pemasangan di server publik (VPS)

Syarat: server Linux dengan [Docker Engine](https://docs.docker.com/engine/install/) dan Git, domain yang mengarah ke IP server, dan port 80 serta 443 terbuka ke internet (untuk HTTPS otomatis lewat Caddy). Untuk repositori privat, daftarkan kunci SSH server sebagai deploy key GitHub.

### 1. Pemasangan pertama

```bash
git clone git@github.com:rizalkalam/sirep_expo.git
cd sirep_expo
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

`.env` server berisi `COMPOSE_FILE=compose.prod.yaml`, jadi `docker compose` otomatis memakai konfigurasi produksi. Migrasi database berjalan otomatis setiap aplikasi menyala.

### 2. Buat admin pertama

Jalankan `docker compose exec app php artisan panitia:admin`, lalu isi nama, email, dan kata sandi. Setelah itu buat akun untuk setiap panitia dari panel. Sebaiknya minimal dua orang, supaya yang menyetujui dan yang membayar bukan orang yang sama. Jika sama, tetap bisa dan tercatat di riwayat. Jangan menjalankan seeder contoh di server (seeder itu menolak berjalan di production).

### 3. Hal penting

- Simpan salinan `.env` di tempat aman. Tanpa `APP_KEY`, nomor rekening yang terenkripsi tidak bisa dibaca lagi.
- Kata sandi MySQL hanya dibaca saat database pertama dibuat. Mengubahnya di `.env` setelahnya tidak mengubah kata sandi database.
- Jika server sudah memakai Nginx atau web server lain, kosongkan `COMPOSE_PROFILES` dan arahkan web server itu ke `http://127.0.0.1:8000`. Teruskan header `Host`, `X-Forwarded-For`, `X-Forwarded-Proto`, dan izinkan unggahan sampai 25 MB.
- Port 8000 dan 8081 hanya mendengarkan di `127.0.0.1`, jadi tidak terbuka dari internet.
- phpMyAdmin di server dibuka lewat tunnel SSH: `ssh -L 9081:127.0.0.1:8081 PENGGUNA@IP_SERVER`, lalu buka http://localhost:9081.

### 4. Memperbarui website

Cadangkan dulu, lalu:

```bash
git pull
docker compose up -d --build
```

### 5. Cadangan

```bash
mkdir -p ~/cadangan && chmod 700 ~/cadangan
docker compose exec -T mysql sh -c 'exec mysqldump --single-transaction --no-tablespaces -u reimburse -p"$MYSQL_PASSWORD" reimburse' > ~/cadangan/db-$(date +%F).sql
docker compose exec -T app tar -C /var/www/html/storage/app -czf - . > ~/cadangan/berkas-$(date +%F).tgz
```

Salin kedua file ke luar server setiap hari selama masa pembayaran.

### 6. Memindahkan data dari laptop ke server

Jika ingin membawa data yang sudah ada, ekspor database dan folder berkas dengan perintah cadangan di atas (di laptop), salin ke server, lalu pulihkan:

```bash
docker compose exec -T mysql sh -c 'exec mysql -u reimburse -p"$MYSQL_PASSWORD" reimburse' < db-TANGGAL.sql
docker compose exec -T app tar -C /var/www/html/storage/app -xzf - < berkas-TANGGAL.tgz
```

`APP_KEY` di server harus sama dengan di laptop, kalau tidak nomor rekening tidak terbaca. Untuk pemakaian sebenarnya, mulai dengan database kosong dan bersihkan data percobaan.

### 7. Pemeriksaan sebelum tautan dibagikan

- [ ] `https://` aktif dan halaman error tidak menampilkan kode
- [ ] Setelah membuka satu tautan kelompok, `docker compose logs app caddy` tidak memuat tokennya
- [ ] Alamat `/.env` tidak bisa dibuka
- [ ] Port 8000 dan 8081 tidak bisa dibuka lewat IP server
- [ ] Foto 8 MB dari HP berhasil diunggah
- [ ] Bukti tidak bisa dibuka tanpa login atau token kelompok
- [ ] Data dan foto tetap ada setelah `docker compose up -d --build`
- [ ] Cadangan pernah dicoba dipulihkan
- [ ] Data percobaan sudah dibersihkan

## Pemecahan masalah

- **`bootstrap/cache must be present and writable` atau `composer.json is not writable` (Windows):** folder proyek di drive Windows terbaca milik root di container. Solusi tetap: pindahkan proyek ke dalam WSL. Solusi sementara: `docker compose exec -u root app chmod -R a+rwX /var/www/html`.
- **CSS atau JS tidak berubah setelah diedit (Windows):** mode `--watch` tidak mendeteksi perubahan file di drive Windows. Jalankan `docker compose exec assets npx vite build --bypass-lock`.
- **Folder `vendor`** berada di volume Docker supaya cepat. Folder `vendor` di Windows hanya salinan lama untuk editor. Setelah `git pull` di komputer lain, jalankan `docker compose exec app composer install`.
- **Port 8000 atau 8081 sudah dipakai:** ubah port di `compose.yaml`.
- **Kata sandi MySQL berubah tidak berefek:** kata sandi hanya dibaca saat volume database dibuat pertama kali.
