# Riwayat pengembangan

Catatan setiap pengerjaan, terbaru di atas. Rencana fase ada di [ROADMAP.md](ROADMAP.md), aturan di [PANDUAN.md](PANDUAN.md). Tambahkan entri baru setiap selesai satu pekerjaan: tanggal, apa yang dikerjakan, masalah, dan cara mengatasinya.

## Selasa 22 Des 2026: rencana tes lewat Tailscale

- Pengembangan di Docker (Windows), tes di laptop Linux lewat Tailscale. Langkahnya ditulis di [README.md](README.md). Build produksi dan langkah ini belum pernah dicoba.

## Selasa 22 Des 2026: arahan desain

- Menetapkan warna utama `#093697`, warna kedua `#ECCA2E`, dan font Poppins. Aturan pemakaiannya ada di [DESIGN.md](DESIGN.md). Belum diterapkan ke kode.

## Selasa 22 Des 2026: Fase 1, Tahap 1 (siapkan proyek)

Dikerjakan:
- Membuat [ROADMAP.md](ROADMAP.md): 7 fase, target semua fitur bisa dites Senin 28 Des 2026.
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