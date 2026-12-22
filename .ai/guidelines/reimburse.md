# Pedoman proyek Reimburse Poster A1

- Wajib membaca `Rule.md` dan bagian "Keadaan sekarang" di `Memory.md` sebelum setiap tugas. Kebutuhan ada di `PRD.md`, skema dan susunan kode di `Architecture.md`, tahap di `Phases.md`. Jika aturan uang bertentangan atau belum jelas, tanya dulu, jangan menebak.
- Semua perintah dijalankan lewat Docker: `docker compose exec app ...` untuk PHP, Artisan, dan Composer, dan `docker compose exec assets ...` untuk npm. Jangan memakai PHP, Composer, atau npm dari laptop.
- Peran hanya `admin` dan `panitia`. Penyetuju tidak boleh membayar pengajuan yang sama. Alur dan alasannya ada di `PRD.md`.
- Memakai MVC biasa: route, Form Request, Controller, Blade, dan Turbo. Jangan memasang Filament atau Livewire.
- Status pengajuan hanya boleh diubah lewat kelas aksi di `app/Actions/`. Jangan mengubah `status` langsung dari Controller.
- Untuk pekerjaan tampilan, ikuti warna dan font di `Design.md`.
- Kerjakan satu tahap per sesi. Catat hasilnya di `Memory.md`.
- Jangan menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `docker compose down -v` di server.
