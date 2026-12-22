# Arahan desain

Acuan warna dan font untuk halaman kelompok, panel panitia, dan tanda terima. Angka kontras dihitung dengan rumus WCAG; batas minimal teks biasa adalah 4,5.

## Warna

| Nama | Kode | Dipakai untuk |
| --- | --- | --- |
| Utama | `#093697` | Tombol utama, tautan, header, menu aktif |
| Utama gelap | `#072B78` | Tombol utama saat disentuh atau ditekan |
| Utama muda | `#EEF3FC` | Latar kotak informasi, baris terpilih |
| Kedua | `#ECCA2E` | Aksen: sorotan nominal, garis penanda, tombol di atas latar biru |
| Teks | `#1A2233` | Judul dan isi |
| Teks redup | `#566076` | Keterangan dan label kecil |
| Garis input | `#7A8499` | Batas kolom formulir |
| Latar halaman | `#F6F8FC` | Latar di belakang kartu putih |

Porsi kira-kira: 70% putih dan netral, 25% biru, 5% kuning.

### Pasangan warna

| Teks | Latar | Kontras | Boleh |
| --- | --- | --- | --- |
| Putih | `#093697` | 10,57 | ya |
| `#093697` | `#ECCA2E` | 6,57 | ya |
| `#1A2233` | `#ECCA2E` | 9,89 | ya |
| Putih | `#ECCA2E` | 1,61 | **tidak** |
| `#ECCA2E` | Putih | 1,61 | **tidak** |

Kuning tidak pernah menjadi warna teks atau ikon di atas putih, dan teks di atas kuning tidak pernah putih.

### Warna status

Label status selalu disertai teks, tidak hanya warna.

| Status | Teks | Latar |
| --- | --- | --- |
| Diajukan | `#093697` | `#E3EBFA` |
| Perlu revisi | `#7A4B00` | `#FDF3C7` |
| Ditolak | `#A61B1B` | `#FDE8E8` |
| Disetujui | `#166534` | `#DCFCE7` |
| Sudah diambil, Sudah ditransfer | `#FFFFFF` | `#093697` |

Tombol berbahaya (Tolak, batalkan pencatatan) memakai merah `#A61B1B`, bukan kuning.

## Font

Poppins, dengan cadangan `ui-sans-serif, system-ui, sans-serif`.

| Pemakaian | Ukuran | Ketebalan |
| --- | --- | --- |
| Judul halaman | 24px di HP, 30px di laptop | 600 |
| Judul bagian | 18px | 600 |
| Isi dan kolom formulir | 16px | 400 |
| Label dan tombol | 14 sampai 16px | 500 |
| Keterangan | 14px | 400 |
| Nominal rupiah utama | 28px | 600 |

- Pakai tiga ketebalan saja: 400, 500, 600.
- Kolom formulir minimal 16px supaya iPhone tidak memperbesar layar otomatis.
- Poppins cukup lebar. Di tabel panel pakai 14px, dan ratakan kolom nominal ke kanan.
- File font (`.woff2`) disimpan di proyek, tidak diambil dari Google Fonts atau Bunny, karena build dan halaman tidak boleh bergantung pada situs lain.

## Penerapan

- Warna dan font didaftarkan di `@theme` pada `resources/css/app.css`, lalu dipakai sebagai kelas Tailwind seperti `bg-utama` dan `text-teks-redup`. Berlaku untuk halaman kelompok dan panel panitia.
- Bentuk yang berulang ada di kelas `tombol`, `kartu`, `isian`, dan `tautan`, serta komponen di `resources/views/components`.
- Warna label status ada di `SubmissionStatus::classes()`.
- Tanda terima: hitam di atas putih supaya jelas di printer hitam putih. Biru hanya untuk judul.

## Spacing & Radius
- **Base grid:** `4px` (gunakan kelipatan `4px` / `8px`: `8px`, `16px`, `24px`, `32px`).
- **Border radius:**
  - Tombol & input: `8px`
  - Card & modal: `12px`–`16px`
  - Pill / badge: `9999px`

## Component & UX Standards
- **Buttons:** Tinggi minimal `40px`–`44px` agar nyaman disentuh, wajib punya state `hover`, `focus-visible`, `disabled`, dan `loading`.
- **Forms & Inputs:** Selalu sertakan `<label>` yang jelas, pesan error spesifik di bawah field, dan validasi yang tidak memblokir sebelum user selesai mengetik.
- **States:** Setiap halaman/fitur data wajib menangani `loading`, `empty`, `error`, dan `success`.
- **Responsive:** Mobile-first; hindari overflow horizontal di layar kecil.