# Arahan desain

Acuan warna dan font untuk halaman kelompok, panel panitia, dan tanda terima. Angka kontras dihitung dengan rumus WCAG; batas minimal teks biasa adalah 4,5.

Sumber tampilan adalah file Figma [sirep_expo](https://www.figma.com/design/PQICq13XTUgjPH9DhzKfdE/sirep_expo), halaman Design System (`5:33`) dan Desain Halaman (`12:2`). Jika berbeda, Figma yang berlaku.

## Warna

| Nama | Kode | Dipakai untuk |
| --- | --- | --- |
| Utama | `#093697` | Tombol utama, tautan, menu aktif |
| Utama gelap | `#062568` | Tombol utama saat disentuh atau ditekan |
| Utama muda | `#EEF3FC` | Latar saat disentuh |
| Teks | `#0B0C0F` | Judul dan isi |
| Teks redup | `#565B66` | Keterangan dan label kecil |
| Garis input | `#7A808C` | Batas kolom formulir dan tombol kedua |
| Garis halus | `#BABABA` | Batas kartu, header, tabel |
| Bahaya | `#B3202C` | Error, tombol tolak |
| Latar halaman | `#F5F8FF` | Latar di belakang kartu putih |
| Kedua | `#ECCA2E` | Hanya bilah proses Turbo |

Latar pemberitahuan: info `#C1EBE9`, sukses `#D9F7ED`, peringatan `#F2F7A0`, bahaya `#FDE7E9`.

### Warna status

Label status selalu disertai teks, tidak hanya warna.

| Status | Teks | Latar |
| --- | --- | --- |
| Diajukan | `#093697` | `#C1EBE9` |
| Perlu revisi | `#0B0C0F` | `#F4D35E` |
| Ditolak | `#B3202C` | `#FDE7E9` |
| Disetujui | `#00664A` | `#D9F7ED` |
| Sudah diambil, Sudah ditransfer | `#0B0C0F` | `#00C68D` |

## Font

Poppins, dengan cadangan `ui-sans-serif, system-ui, sans-serif`.

| Pemakaian | HP | Laptop | Ketebalan |
| --- | --- | --- | --- |
| Judul halaman, nominal utama | 28/36px | 36/44px | 700 |
| Judul kartu | 18/26px | 20/28px | 600 |
| Isi dan kolom formulir | 16/24px | 16/24px | 400 |
| Label dan tombol | 14/20px | 14/20px | 600 |
| Keterangan | 13/20px | 13/20px | 400 |

- Kolom formulir minimal 16px supaya iPhone tidak memperbesar layar otomatis.
- Ratakan kolom nominal ke kanan.
- File font (`.woff2`) dan gambar dari Figma (`public/images/figma`) disimpan di proyek, karena build dan halaman tidak boleh bergantung pada situs lain.
- Tanggal tetap `15/01/2027 10:05` mengikuti [Rule.md](Rule.md), walau contoh di Figma menulis "15 Jan 2027". Hanya versi Inggris yang memakai nama bulan.

## Penerapan

- Warna dan font didaftarkan di `@theme` pada `resources/css/app.css`, lalu dipakai sebagai kelas Tailwind seperti `bg-utama` dan `text-teks-redup`. Berlaku untuk halaman kelompok dan panel panitia.
- Bentuk yang berulang ada di kelas `tombol`, `kartu`, `isian`, `tautan`, `judul-halaman`, dan `judul-kartu`, serta komponen di `resources/views/components`.
- Warna label status ada di `SubmissionStatus::classes()`.
- Tanda terima: hitam di atas putih supaya jelas di printer hitam putih. Biru hanya untuk judul.

## Spacing & Radius
- **Base grid:** `4px` (gunakan kelipatan `4px` / `8px`: `8px`, `16px`, `24px`, `32px`).
- **Border radius:**
  - Tombol, input, card: `12px`
  - Pill / badge: `9999px`

## Component & UX Standards
- **Buttons:** Tinggi `48px`, minimal `44px` agar nyaman disentuh, wajib punya state `hover`, `focus-visible`, `disabled`, dan `loading`.
- **Forms & Inputs:** Selalu sertakan `<label>` yang jelas, pesan error spesifik di bawah field, dan validasi yang tidak memblokir sebelum user selesai mengetik.
- **States:** Setiap halaman/fitur data wajib menangani `loading`, `empty`, `error`, dan `success`.
- **Responsive:** Mobile-first; hindari overflow horizontal di layar kecil.