# PRD: website reimburse poster A1

Apa yang dibangun, untuk siapa, dan kapan dianggap selesai. Aturan uang dan status ada di [Rule.md](Rule.md).

## Tujuan

Website untuk panitia kampus yang mengganti biaya cetak satu poster A1 per kelompok. Tujuan utamanya: setiap kelompok dibayar tepat satu kali dan setiap pembayaran punya bukti. Jika ada aturan uang yang bertentangan atau belum jelas, tanya dulu, jangan menebak.

Tidak termasuk versi pertama: transfer otomatis, WhatsApp API, akun peserta, OCR nota, aplikasi mobile, dan banyak acara dalam satu sistem.

Diputuskan Rabu 23 Des 2026. Sistem ini tidak bisa menjamin nol protes atau nol penipuan. Yang dijaga: satu kelompok tidak tercatat dibayar dua kali, dan setiap keputusan serta pembayaran punya pelaku, waktu, dan bukti.

## Siapa memakai apa

| Pihak | Akses |
| --- | --- |
| Kelompok peserta | Tanpa login. Satu tautan rahasia per kelompok |
| Panitia | Akun sendiri. Memeriksa, membayar, membalas sanggahan, ekspor, tutup kas |
| Admin (ketua) | Semua hak panitia, ditambah pengaturan, semester baru, kelompok, akun, dan pembatalan pembayaran |

- Satu akun untuk satu orang. Akun bersama membuat riwayat tidak bisa menunjukkan pelakunya.
- Hak membayar panitia sama dengan admin, termasuk untuk pengajuan yang disetujui sendiri dan yang lewat batas pengambilan (diputuskan 1 Jan 2027). Riwayat mencatat jika penyetuju dan pembayarnya orang yang sama. Sebaiknya tetap ada dua orang.
- Peserta tidak perlu login. Akun tidak membuktikan keaslian nota atau siapa yang mengambil uang. Yang membuat reimburse resmi adalah nomor bukti, nota asli, KTM, dan tanda terima atau bukti transfer.

## Alur

1. **Persiapan.** Admin mengisi pengaturan, lalu mendaftarkan kelompok beserta mata kuliah, kelas, angkatan, nama perwakilan, dan NIM-nya. Satu kelompok berisi satu angkatan, dan nama kelompok cukup unik di dalam satu mata kuliah dan kelas. Reimburse dihitung per kelompok per mata kuliah, masing-masing dengan satu perwakilan; mahasiswa yang ikut dua mata kuliah terdaftar di dua kelompok. Maksimal diganti sama untuk semua mata kuliah, dan admin bisa mengubahnya kapan saja untuk persetujuan berikutnya. Sampai Tahap 11 selesai, setiap semester data dicadangkan lalu dimulai dari kosong. Setiap kelompok dikirimi tautannya sendiri.
2. **Pengajuan.** Kelompok mencetak poster, lalu mengirim foto nota, nomor nota, foto poster, dan persetujuan aturan. Nama perwakilan tidak bisa diubah dari halaman ini.
3. **Pemeriksaan.** Seorang panitia menyetujui, meminta revisi, atau menolak dengan alasan. Nominal dihitung sistem dari nota, potongan, dan plafon.
4. **Pembayaran oleh panitia atau admin.** Lewat batas pengambilan wajib disertai alasan, dan 7 hari setelahnya dianggap tidak diminta. Nota asli diterima dan dicap SUDAH DIREIMBURSE, untuk tunai maupun transfer.
   - Tunai: NIM pada KTM harus sama dengan NIM perwakilan terdaftar, lalu tanda terima ditandatangani dua rangkap. Pengganti wajib membawa pesan izin.
   - Transfer: bukti transfer diunggah.
5. **Setelah dibayar.** Kelompok melihat penerima, waktu, dan bukti di tautannya, dan bisa menyanggah sampai batas waktu. Panitia mengumumkan pembayaran di grup semua kelompok.
6. **Tutup kas.** Kas dan jumlah tanda terima dicocokkan setiap hari.

## Jika ada masalah

| Kejadian | Yang menjawab |
| --- | --- |
| "Kami belum dibayar" | Tanda terima atau bukti transfer, nama penerima, dan waktu |
| Menagih dua kali | Satu kelompok hanya bisa punya satu pengajuan dan satu pembayaran |
| Satu nota dipakai dua kelompok | Peringatan jika nomor nota atau file fotonya sama. Nota asli diambil dan dicap |
| "Kok cuma segini?" | Rincian nota, potongan, dan plafon yang berlaku saat disetujui |
| "Kenapa ditolak?" | Alasan tertulis dan jalur sanggahan |
| Orang lain mengaku perwakilan | Perwakilan didaftarkan panitia, dan NIM dicocokkan dengan KTM |
| Panitia menaikkan nominal | Nominal bayar selalu diambil dari persetujuan, tidak bisa diketik |
| Kelompok baru menagih setelah lewat batas | Aturan 7 hari yang diumumkan di beranda. Panitia masih boleh membayar dengan alasan |
| Panitia atau admin meloloskan dan membayar sendiri | Diizinkan, tercatat di riwayat |

## Celah yang tetap ada

- **Nota palsu atau harga dinaikkan.** Sistem tidak bisa menilai keaslian. Bandingkan dengan harga percetakan setempat, dan telepon percetakan jika ragu.
- **Nota tanpa nomor.** Peringatan hanya muncul jika file fotonya persis sama. Cap pada nota asli menjadi penjaganya.
- **Rekening tujuan transfer** diisi pemegang tautan. Cocokkan nama pemilik rekening dengan perwakilan sebelum transfer.
- **Satu panitia bekerja sendirian**, karena boleh menyetujui lalu membayar pengajuan yang sama, atau admin membuat akun palsu. Batasi jumlah admin, dan minta orang di luar panitia memeriksa rekap akhir.
- **Perwakilan tidak meneruskan uang ke anggotanya.** Pengumuman di grup membuat semua anggota tahu uangnya sudah dibayarkan.

## Halaman

| Halaman | Isi utama | Selesai jika |
| --- | --- | --- |
| Beranda | Aturan, plafon, jadwal, tempat, kontak. Tersedia dalam bahasa Inggris | Semua nilai berasal dari Pengaturan |
| Tautan kelompok | Formulir, status, alasan revisi, sanggahan. Tersedia dalam bahasa Inggris | Tautan salah menampilkan 404, dan pengajuan kedua tidak bisa dibuat |
| Dasbor panitia | Jumlah dan nominal per status, belum mengajukan, sisa kas | Angka cocok dengan data pengajuan, dan setiap kartu membuka daftarnya |
| Daftar pengajuan | Cari, saring status, foto bukti, riwayat | Panitia bisa memutuskan tanpa pindah halaman |
| Proses bayar | Peringatan status, data pengambil, unggah bukti | Dua klik bersamaan tetap menghasilkan satu pembayaran |
| Tanda terima | Dua rangkap A4, nominal, terbilang | Hasil cetak muat satu halaman |
| Pesan | Empat template dengan tombol WhatsApp dan salin | Data terisi otomatis dan nomor 08 diubah ke 62 |
| Sanggahan | Isi, balasan, status. Bisa dikirim setelah disetujui, ditolak, atau dibayar | Kelompok melihat balasan di tautannya |
| Rekap dan tutup kas | Kas seharusnya, kas dihitung, jumlah tanda terima, selisih | Selisih selain nol wajib diberi catatan |
| Ekspor | Data pengajuan dan pembayaran ke Excel | NIM dan nomor rekening tetap utuh, termasuk nol di depan |
| Pengaturan | Plafon, metode bayar, tanggal, tempat, kontak, kas awal untuk semester aktif | Hanya admin yang bisa mengubah |
| Mulai semester baru | Jumlah yang belum selesai, akibatnya, konfirmasi | Data semester lama tetap bisa dilihat dan tidak berubah |
| Kelompok dan akun | Impor kelompok, salin atau ganti tautan, kelola panitia | Tautan lama mati setelah diganti |

## Isi formulir pengajuan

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

## Tanda terima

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

## Template pesan

Teks yang dipakai ada di `app/Support/Message.php`. Pesan ke grup tidak pernah memuat tautan rahasia kelompok, dan nomor rekening hanya ditulis empat angka terakhirnya. Untuk pembayaran transfer, kalimat KTM diganti dengan penyerahan nota asli, dan "tanda terima" diganti dengan "bukti transfer".

### Pengumuman aturan

> Halo semuanya! Biaya cetak poster A1 akan diganti panitia maksimal Rp`[plafon]` per kelompok. Mohon simpan **nota asli**, foto poster yang sudah dicetak, dan tentukan **satu perwakilan** untuk pengambilan. Isi formulir lewat tautan khusus yang dikirim panitia ke setiap kelompok, paling lambat `[tanggal]`. Aturan lengkap: `[alamat beranda]`. Jika ada pertanyaan, hubungi `[kontak]`. Terima kasih!

### Jadwal pengambilan

> Halo Kelompok `[nomor]`, reimburse poster A1 sebesar Rp`[nominal]` sudah disetujui. Pengambilan oleh `[nama perwakilan]` pada `[tanggal, jam]` di `[tempat]`. Mohon bawa **KTM dan nota asli**. Batas akhir pengambilan `[tanggal]`. Jika tidak diambil sampai `[7 hari setelahnya]` dianggap tidak diminta.

### Konfirmasi pembayaran

> Halo Kelompok `[nomor]`, reimburse poster A1 sebesar Rp`[nominal]` sudah diterima oleh `[nama]` pada `[tanggal, jam]` dengan nomor bukti RB-`[nomor]`. Jika ada yang tidak sesuai, mohon kabari kami paling lambat `[tanggal]`. Terima kasih!

### Menjawab klaim belum mengambil

> Halo, terima kasih sudah menghubungi kami. Berdasarkan catatan kami, reimburse Kelompok `[nomor]` sudah diterima oleh `[nama]` pada `[tanggal, jam]` dengan nomor bukti RB-`[nomor]`. Tanda terimanya kami lampirkan. Mohon dicek dulu dengan anggota kelompok, dan kabari kami jika masih ada yang tidak sesuai.
