# Reimburse Poster A1

Website untuk panitia kampus yang mengganti biaya cetak satu poster A1 per kelompok. Setiap kelompok dibayar tepat satu kali dan setiap pembayaran punya bukti.

Stack: Laravel 13, PHP 8.5, Filament 5 (panel panitia), Livewire 4 + Blade (halaman kelompok), Tailwind, MySQL 8.4, Docker Compose.

Dokumen proyek:

| File | Isi |
| --- | --- |
| [PANDUAN.md](PANDUAN.md) | Aturan bisnis, skema data, prompt per tahap, pemasangan server |
| [ROADMAP.md](ROADMAP.md) | Fase dan jadwal (target tes menyeluruh Senin 28 Des 2026) |
| [HISTORY.md](HISTORY.md) | Riwayat pengerjaan |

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

## Pemasangan di server publik (VPS)

Syarat: server Linux dengan [Docker Engine](https://docs.docker.com/engine/install/) dan Git, domain yang mengarah ke IP server, dan port 80 serta 443 terbuka ke internet (untuk HTTPS otomatis lewat Caddy). Untuk repositori privat, daftarkan kunci SSH server sebagai deploy key GitHub.

### 1. Pemasangan pertama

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

`.env` server berisi `COMPOSE_FILE=compose.prod.yaml`, jadi `docker compose` otomatis memakai konfigurasi produksi. Migrasi database berjalan otomatis setiap aplikasi menyala.

### 2. Buat admin pertama

Setelah tahap 4 selesai, jalankan perintah artisan pembuat admin lewat `docker compose exec app`. Jangan menjalankan seeder contoh di server (seeder itu menolak berjalan di production).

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
- [ ] Alamat `/.env` tidak bisa dibuka
- [ ] Port 8000 dan 8081 tidak bisa dibuka lewat IP server
- [ ] Foto 8 MB dari HP berhasil diunggah
- [ ] Bukti tidak bisa dibuka tanpa login atau token kelompok
- [ ] Data dan foto tetap ada setelah `docker compose up -d --build`
- [ ] Cadangan pernah dicoba dipulihkan
- [ ] Data percobaan sudah dibersihkan

## Pemecahan masalah

- **`bootstrap/cache must be present and writable` atau `composer.json is not writable` (Windows):** folder proyek di drive Windows terbaca milik root di container. Solusi tetap: pindahkan proyek ke dalam WSL. Solusi sementara: `docker compose exec -u root app chmod -R a+rwX /var/www/html`.
- **Port 8000 atau 8081 sudah dipakai:** ubah port di `compose.yaml`.
- **Kata sandi MySQL berubah tidak berefek:** kata sandi hanya dibaca saat volume database dibuat pertama kali.
