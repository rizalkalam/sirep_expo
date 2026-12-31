# Reimburse Poster A1

- Wajib membaca `docs/Rule.md` dan bagian "Keadaan sekarang" di `docs/Memory.md` sebelum setiap tugas. Kebutuhan ada di `docs/PRD.md`, skema dan susunan kode di `docs/Architecture.md`, tahap di `docs/Phases.md`. Jika aturan uang bertentangan atau belum jelas, tanya dulu, jangan menebak.
- Semua perintah dijalankan lewat Docker: `docker compose exec app ...` untuk PHP, Artisan, dan Composer, dan `docker compose exec assets ...` untuk npm. Jangan memakai PHP, Composer, atau npm dari laptop.
- Peran hanya `admin` dan `panitia`. Keduanya punya hak membayar yang sama, termasuk pengajuan yang disetujui sendiri (dicatat di riwayat). Alur dan alasannya ada di `docs/PRD.md`.
- Memakai MVC biasa: route, Form Request, Controller, Blade, dan Turbo. Jangan memasang Filament atau Livewire.
- Status pengajuan hanya boleh diubah lewat kelas aksi di `app/Actions/`. Jangan mengubah `status` langsung dari Controller.
- Untuk pekerjaan tampilan, ikuti warna dan font di `docs/Design.md`.
- Kerjakan satu tahap per sesi. Catat hasilnya di `docs/Memory.md`.
- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `docker compose down -v` di server.
- Laravel Boost sudah terpasang di `composer.json`. Langkah pemasangan di bawah tidak perlu dijalankan lagi.

@docs/Rule.md

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
