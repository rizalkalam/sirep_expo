# Alur reimburse dan pencegahan kecurangan

Dokumen ini menjelaskan cara sistem dipakai dan alasan aturannya. Aturan teknis lengkap ada di [PANDUAN.md](PANDUAN.md). Diputuskan Rabu 23 Des 2026.

Sistem ini tidak bisa menjamin nol protes atau nol penipuan. Yang dijaga: satu kelompok tidak tercatat dibayar dua kali, dan setiap keputusan serta pembayaran punya pelaku, waktu, dan bukti.

## Siapa memakai apa

| Pihak | Akses |
| --- | --- |
| Kelompok peserta | Tanpa login. Satu tautan rahasia per kelompok |
| Panitia | Akun sendiri. Memeriksa, membayar, membalas sanggahan, ekspor, tutup kas |
| Admin (ketua) | Semua hak panitia, ditambah pengaturan, kelompok, akun, pembatalan pembayaran, dan pembayaran lewat batas waktu |

- Satu akun untuk satu orang. Akun bersama membuat riwayat tidak bisa menunjukkan pelakunya.
- Minimal harus ada dua orang, karena penyetuju tidak boleh membayar pengajuan yang sama. Aturan ini berlaku juga untuk admin.
- Peserta tidak perlu login. Akun tidak membuktikan keaslian nota atau siapa yang mengambil uang. Yang membuat reimburse resmi adalah nomor bukti, nota asli, KTM, dan tanda terima atau bukti transfer.

## Alur

1. **Persiapan.** Admin mengisi pengaturan, lalu mendaftarkan kelompok beserta angkatan, nama perwakilan, dan NIM-nya. Satu kelompok berisi satu angkatan, dan nama kelompok cukup unik di angkatannya. Setiap kelompok dikirimi tautannya sendiri.
2. **Pengajuan.** Kelompok mencetak poster, lalu mengirim foto nota, nomor nota, foto poster, dan persetujuan aturan. Nama perwakilan tidak bisa diubah dari halaman ini.
3. **Pemeriksaan.** Seorang panitia menyetujui, meminta revisi, atau menolak dengan alasan. Nominal dihitung sistem dari nota, potongan, dan plafon.
4. **Pembayaran oleh panitia lain.** Nota asli diterima dan dicap SUDAH DIREIMBURSE, untuk tunai maupun transfer.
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
| "Kok cuma segini?" | Rincian nota, potongan, dan plafon |
| "Kenapa ditolak?" | Alasan tertulis dan jalur sanggahan |
| Orang lain mengaku perwakilan | Perwakilan didaftarkan panitia, dan NIM dicocokkan dengan KTM |
| Panitia menaikkan nominal | Nominal bayar selalu diambil dari persetujuan, tidak bisa diketik |
| Panitia meloloskan dan membayar sendiri | Ditolak sistem |

## Celah yang tetap ada

- **Nota palsu atau harga dinaikkan.** Sistem tidak bisa menilai keaslian. Bandingkan dengan harga percetakan setempat, dan telepon percetakan jika ragu.
- **Nota tanpa nomor.** Peringatan hanya muncul jika file fotonya persis sama. Cap pada nota asli menjadi penjaganya.
- **Rekening tujuan transfer** diisi pemegang tautan. Cocokkan nama pemilik rekening dengan perwakilan sebelum transfer.
- **Dua panitia bekerja sama**, atau admin membuat akun palsu. Batasi jumlah admin, dan minta orang di luar panitia memeriksa rekap akhir.
- **Perwakilan tidak meneruskan uang ke anggotanya.** Pengumuman di grup membuat semua anggota tahu uangnya sudah dibayarkan.
