# ASAS RPL - Database Aplikasi Peminjaman Alat

Dokumentasi dan hasil pengerjaan Asesmen Sumatif Akhir Semester Ganjil untuk mata pelajaran Rekayasa Perangkat Lunak.

## Informasi Siswa
- **Nama:** Hayulita
- **Kelas:** XII RPL
- **Sekolah:** SMK PGRI 2 Ponorogo
- **Kode Soal:** RPL-INV

## Deskripsi Proyek
Proyek ini merupakan pembuatan database relasional untuk aplikasi peminjaman alat dan barang. Database dirancang menggunakan MySQL/MariaDB dengan fitur-fitur lanjutan seperti Stored Procedure, Function, Trigger, dan View untuk mengotomatisasi aturan bisnis laboratorium.

## Struktur Repositori
- `ASAS_Hayulita_Kelas.sql`: File utama berisi seluruh query dari pembuatan database, tabel, data sampel, function, procedure, trigger, hingga view.
- `db_peminjaman_alat.sql`: File hasil ekspor database (dump) yang siap digunakan untuk restore.
- `ERD.png`: Entity Relationship Diagram yang menggambarkan relasi antar 6 tabel.

## Fitur Database
1. **Tabel Utama**: `users`, `kategori`, `alat`, `peminjaman`, `pengembalian`, `log_aktivitas`.
2. **Function**: `fn_hitung_denda` dan `fn_pinjam_aktif`.
3. **Stored Procedure**: `sp_ajukan_peminjaman`, `sp_setujui_peminjaman`, `sp_tolak_peminjaman`, `sp_proses_pengembalian`.
4. **Trigger**: `trg_alat_bu_cek_stok`, `trg_peminjaman_ai_log`, `trg_peminjaman_au_log`, `trg_pengembalian_ai`, `trg_alat_bi_barcode`.
5. **View**: `v_laporan_peminjaman` dan `v_inventaris_alat`.

## Aturan Bisnis yang Diterapkan
- Alur status peminjaman: menunggu -> disetujui -> dikembalikan (atau ditolak).
- Stok alat otomatis berkurang saat disetujui dan bertambah saat dikembalikan.
- Denda keterlambatan sebesar Rp2.000 per hari per unit alat.
- Maksimal 3 peminjaman aktif per peminjam.
- Stok alat tidak diperbolehkan bernilai negatif.
- Log aktivitas tercatat otomatis untuk setiap pengajuan dan perubahan status.

## Cara Menjalankan
1. Buka aplikasi klien database (phpMyAdmin, HeidiSQL, DBeaver, atau CLI).
2. Buat database baru atau langsung import file `db_peminjaman_alat.sql`.
3. Jika ingin menjalankan dari awal, eksekusi seluruh perintah pada file `ASAS_Hayulita_Kelas.sql` secara berurutan.