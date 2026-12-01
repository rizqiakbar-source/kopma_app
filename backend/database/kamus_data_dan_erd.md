# DOKUMEN PERANCANGAN BASIS DATA & KAMUS DATA
## Sistem Pengelolaan Terpadu Koperasi Mahasiswa (KOPMA) Berbasis Multi-Unit Layanan
*Mata Kuliah: Pemrograman Basis Data (D-III Manajemen Informatika)*

---

## 1. Diagram Hubungan Entitas (ERD - Entity Relationship Diagram)

Diagram relasi antar tabel dimodelkan menggunakan format Mermaid yang menggambarkan keterhubungan relasional dengan integritas referensial `ON DELETE RESTRICT`.

```mermaid
erDiagram
    users ||--o| anggota : "memiliki profil"
    users ||--o{ shift_kasir : "membuka shift"
    users ||--o{ transaksi : "melayani transaksi kasir"
    users ||--o{ pengadaan : "membuat purchase order"
    users ||--o{ aktivitas_log : "tercatat audit"
    users ||--o{ notifikasi : "menerima"

    unit_usaha ||--o{ stok : "menyimpan fisik"
    unit_usaha ||--o{ kartu_stok : "mencatat mutasi"
    unit_usaha ||--o{ transaksi : "unit terjadinya penjualan"
    unit_usaha ||--o{ shift_kasir : "lokasi kasir"
    unit_usaha ||--o{ pengadaan : "menerima barang"
    
    kategori ||--o{ produk : "mengelompokkan"
    produk ||--o{ stok : "tersimpan di unit"
    produk ||--o{ kartu_stok : "memiliki kartu stok"
    produk ||--o{ detail_pengadaan : "dipesan"
    produk ||--o{ detail_transaksi : "terjual"
    produk ||--o{ detail_pesanan : "dipesan online"

    supplier ||--o{ pengadaan : "memasok"
    pengadaan ||--o{ detail_pengadaan : "memiliki rincian"
    pengadaan ||--o{ retur_pembelian : "diretur"

    anggota ||--o{ pesanan : "membuat pesanan"
    anggota ||--o{ transaksi : "berbelanja"
    anggota ||--o{ simpanan : "memiliki tabungan"
    anggota ||--o{ penarikan_simpanan : "mengajukan tarik dana"
    anggota ||--o{ shu_anggota : "menerima pembagian SHU"
    anggota ||--o{ ulasan : "mengirim kritik saran"

    pesanan ||--o{ detail_pesanan : "memiliki item"
    pesanan ||--o| transaksi : "dieksekusi di kasir"

    shift_kasir ||--o{ transaksi : "menampung transaksi"
    promo ||--o{ transaksi : "diterapkan pada"

    transaksi ||--o{ detail_transaksi : "memiliki item terjual"
    transaksi ||--o{ pembayaran : "dilunasi"
    transaksi ||--o{ retur_penjualan : "barang dikembalikan"

    simpanan ||--o| penarikan_simpanan : "pencairan dana"

    periode_buku ||--o{ jurnal : "periode akuntansi"
    periode_buku ||--o| shu_periode : "perhitungan akhir tahun"
    periode_buku ||--o{ rat : "dipertanggungjawabkan"

    jurnal ||--o{ jurnal_detail : "debit kredit seimbang"
    akun ||--o{ jurnal_detail : "akun COA terpilih"
    akun ||--o{ beban : "akun biaya / kas keluar"

    shu_periode ||--o{ shu_anggota : "alokasi hak anggota"
```

---

## 2. Kamus Data Lengkap (Data Dictionary)

Sistem terdiri atas 37 tabel relasional tanpa fitur pinjaman/kredit, bunga, denda, maupun saldo minus. Semua tipe nilai uang menggunakan `DECIMAL(15,2)`.

### 2.1 Modul Pengguna & Anggota

#### 1. Tabel: `users`
Tabel autentikasi dan otorisasi login dengan 2 peran: Admin dan Anggota.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key user |
| `username` | VARCHAR(50) | NO | UK | - | Nama pengguna login unik |
| `password` | VARCHAR(255) | NO | - | - | Hash sandi bcrypt (`password_hash`) |
| `email` | VARCHAR(100) | NO | UK | - | Email pengguna unik |
| `role` | ENUM('admin','anggota') | NO | IDX | 'anggota' | Hak akses sistem |
| `status` | ENUM('aktif','nonaktif') | NO | IDX | 'aktif' | Status akun pengguna |
| `wajib_ganti_password` | TINYINT(1) | NO | - | 0 | 1 jika wajib ubah sandi awal |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pendaftaran |
| `updated_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Terakhir diperbarui |

#### 2. Tabel: `anggota`
Biodata resmi mahasiswa yang menjadi anggota terdaftar Koperasi Mahasiswa.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key anggota |
| `user_id` | INT | NO | FK, UK | - | Relasi ke `users.id` (RESTRICT) |
| `nomor_anggota` | VARCHAR(30) | NO | UK | - | Nomor KTA (KOPMA-YYYY-XXXX) |
| `nim` | VARCHAR(30) | NO | UK, IDX | - | Nomor Induk Mahasiswa |
| `nama_lengkap` | VARCHAR(100) | NO | IDX | - | Nama mahasiswa |
| `jurusan` | VARCHAR(100) | NO | - | - | Jurusan di kampus |
| `program_studi` | VARCHAR(100) | NO | - | - | Program studi di kampus |
| `no_hp` | VARCHAR(20) | NO | - | - | Nomor WhatsApp/HP aktif |
| `alamat` | TEXT | YES | - | NULL | Alamat tempat tinggal / kos |
| `foto` | VARCHAR(255) | YES | - | NULL | Path file pasfoto profil |
| `status_keanggotaan` | ENUM('aktif','nonaktif','keluar') | NO | IDX | 'aktif' | Status keanggotaan koperasi |
| `tanggal_bergabung` | DATE | NO | - | - | Tanggal resmi diterima |
| `tanggal_keluar` | DATE | YES | - | NULL | Tanggal berhenti anggota |
| `alasan_keluar` | TEXT | YES | - | NULL | Keterangan keluar koperasi |
| `qr_code_path` | VARCHAR(255) | YES | - | NULL | Path gambar QR Code KTA digital |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pencatatan |
| `updated_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Terakhir diubah |

---

### 2.2 Modul Produk, Unit Usaha, Stok & Pengadaan

#### 3. Tabel: `kategori`
Pengelompokan barang dan jasa.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key kategori |
| `kode_kategori` | VARCHAR(20) | NO | UK | - | Kode unik (e.g. KAT-ATK) |
| `nama_kategori` | VARCHAR(100) | NO | - | - | Nama kategori |
| `deskripsi` | TEXT | YES | - | NULL | Penjelasan kategori |
| `is_deleted` | TINYINT(1) | NO | IDX | 0 | Soft delete flag |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pembuatan |

#### 4. Tabel: `unit_usaha`
Multi-unit layanan koperasi (Mart, Percetakan, Kantin, dll).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key unit usaha |
| `kode_unit` | VARCHAR(20) | NO | UK | - | Kode unit (e.g. UNIT-MART) |
| `nama_unit` | VARCHAR(100) | NO | - | - | Nama unit operasional |
| `jenis_usaha` | ENUM('barang','jasa') | NO | - | 'barang' | Tipe operasional |
| `lokasi` | VARCHAR(150) | YES | - | NULL | Lokasi fisik gedung |
| `penanggung_jawab` | VARCHAR(100) | YES | - | NULL | Nama pengelola |
| `is_aktif` | TINYINT(1) | NO | IDX | 1 | Status aktifitas |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pembuatan |

#### 5. Tabel: `produk`
Katalog barang dagang dan layanan jasa dengan harga terpisah (anggota vs non-anggota).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key produk |
| `kategori_id` | INT | NO | FK | - | Relasi ke `kategori.id` |
| `kode_produk` | VARCHAR(30) | NO | UK, IDX | - | Barcode / SKU barang |
| `nama_produk` | VARCHAR(150) | NO | IDX | - | Nama barang / jasa |
| `deskripsi` | TEXT | YES | - | NULL | Detail spesifikasi produk |
| `satuan` | VARCHAR(20) | NO | - | 'pcs' | Satuan ukur (pcs, rim, pack) |
| `harga_beli` | DECIMAL(15,2) | NO | - | 0.00 | HPP / harga kulakan (>= 0) |
| `harga_jual_umum` | DECIMAL(15,2) | NO | - | 0.00 | Tarif konsumen umum (>= 0) |
| `harga_jual_anggota` | DECIMAL(15,2) | NO | - | 0.00 | Tarif khusus anggota (>= 0) |
| `stok_minimum` | INT | NO | - | 5 | Batas peringatan restock (>= 0) |
| `foto` | VARCHAR(255) | YES | - | NULL | Foto produk |
| `is_aktif` | TINYINT(1) | NO | IDX | 1 | Ditampilkan di kasir/katalog |
| `is_deleted` | TINYINT(1) | NO | IDX | 0 | Soft delete flag |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input |
| `updated_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu edit |

#### 6. Tabel: `stok`
Jumlah fisik inventaris produk pada masing-masing unit usaha.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key stok |
| `produk_id` | INT | NO | FK, UK | - | Relasi ke `produk.id` |
| `unit_usaha_id` | INT | NO | FK, UK | - | Relasi ke `unit_usaha.id` |
| `jumlah_stok` | INT | NO | IDX | 0 | Jumlah stok (CHECK >= 0) |
| `updated_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu update mutasi |

#### 7. Tabel: `kartu_stok`
Buku pembantu catatan historis mutasi persediaan barang (masuk, keluar, penyesuaian).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key kartu stok |
| `produk_id` | INT | NO | FK | - | Relasi ke `produk.id` |
| `unit_usaha_id` | INT | NO | FK | - | Relasi ke `unit_usaha.id` |
| `tanggal` | DATETIME | NO | IDX | CURRENT_TIMESTAMP | Waktu transaksi barang |
| `tipe_mutasi` | ENUM('masuk','keluar','penyesuaian') | NO | - | - | Arah arus barang |
| `jumlah` | INT | NO | - | - | Jumlah unit mutasi |
| `stok_awal` | INT | NO | - | - | Stok sebelum mutasi |
| `stok_akhir` | INT | NO | - | - | Stok sesudah mutasi |
| `hpp_satuan` | DECIMAL(15,2) | NO | - | 0.00 | Nilai HPP per unit |
| `nomor_referensi` | VARCHAR(50) | NO | IDX | - | No Dokumen (TRX/PO/OPN) |
| `keterangan` | VARCHAR(255) | YES | - | NULL | Deskripsi transaksi barang |
| `created_by` | INT | YES | FK | NULL | Petugas pelaksana (`users.id`) |

#### 8. Tabel: `stok_opname`
Rekam pencocokan fisik barang berkala vs saldo sistem.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key stok opname |
| `nomor_opname` | VARCHAR(30) | NO | UK | - | Nomor dokumen opname unik |
| `unit_usaha_id` | INT | NO | FK | - | Unit usaha diperiksa |
| `tanggal_opname` | DATE | NO | IDX | - | Tanggal pelaksanaan |
| `produk_id` | INT | NO | FK | - | Produk yang dihitung |
| `stok_sistem` | INT | NO | - | - | Kuantitas di database |
| `stok_fisik` | INT | NO | - | - | Kuantitas riil fisik |
| `selisih` | INT | NO | - | - | `stok_fisik - stok_sistem` |
| `nilai_selisih` | DECIMAL(15,2) | NO | - | 0.00 | Rupiah selisih x HPP |
| `alasan` | TEXT | NO | - | - | Penyebab selisih |
| `status` | ENUM('draft','disetujui') | NO | - | 'draft' | Persetujuan opname |
| `petugas_id` | INT | NO | FK | - | Pemeriksa (`users.id`) |
| `disetujui_oleh` | INT | YES | FK | NULL | Pimpinan penyeimbang (`users.id`) |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input data |

#### 9. Tabel: `supplier`
Pemasok barang dagangan rekanan koperasi.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key supplier |
| `kode_supplier` | VARCHAR(30) | NO | UK | - | Kode unik vendor |
| `nama_supplier` | VARCHAR(150) | NO | IDX | - | Nama distributor / toko |
| `kontak_person` | VARCHAR(100) | YES | - | NULL | Nama sales / PIC |
| `no_telepon` | VARCHAR(30) | NO | - | - | Kontak nomor telepon |
| `email` | VARCHAR(100) | YES | - | NULL | Alamat email vendor |
| `alamat` | TEXT | YES | - | NULL | Alamat kantor supplier |
| `is_aktif` | TINYINT(1) | NO | - | 1 | Status kemitraan aktif |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Tanggal daftar |

#### 10. Tabel: `pengadaan`
Header pembelian barang dagang ke supplier (Purchase Order).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key pengadaan |
| `nomor_pengadaan` | VARCHAR(30) | NO | UK | - | No PO (PO-YYYYMMDD-XXXX) |
| `supplier_id` | INT | NO | FK | - | Relasi ke `supplier.id` |
| `unit_usaha_id` | INT | NO | FK | - | Unit yang memesan |
| `tanggal_pengadaan` | DATE | NO | IDX | - | Tanggal PO dibuat |
| `total_biaya` | DECIMAL(15,2) | NO | - | 0.00 | Total nilai order (CHECK >= 0) |
| `status` | ENUM('draft','dipesan','diterima','dibatalkan') | NO | IDX | 'draft' | Status pengadaan |
| `catatan` | TEXT | YES | - | NULL | Catatan pemesanan |
| `dibuat_oleh` | INT | NO | FK | - | Petugas order (`users.id`) |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input |

#### 11. Tabel: `detail_pengadaan`
Rincian kuantitas, harga kulakan, dan tanggal kedaluwarsa barang yang dibeli.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key detail pengadaan |
| `pengadaan_id` | INT | NO | FK | - | Relasi ke `pengadaan.id` |
| `produk_id` | INT | NO | FK | - | Relasi ke `produk.id` |
| `jumlah_dipesan` | INT | NO | - | - | Jumlah dipesan (> 0) |
| `jumlah_diterima` | INT | NO | - | 0 | Jumlah diterima fisik (>= 0) |
| `harga_satuan` | DECIMAL(15,2) | NO | - | 0.00 | Harga beli satuan (>= 0) |
| `subtotal` | DECIMAL(15,2) | NO | - | 0.00 | Total item (>= 0) |
| `tanggal_kadaluarsa` | DATE | YES | - | NULL | Kedaluwarsa barang (FEFO) |

#### 12. Tabel: `retur_pembelian`
Pengembalian barang cacat/rusak kembali ke pihak supplier.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key retur beli |
| `nomor_retur` | VARCHAR(30) | NO | UK | - | No dokumen retur beli |
| `pengadaan_id` | INT | NO | FK | - | Relasi ke transaksi pengadaan |
| `produk_id` | INT | NO | FK | - | Barang yang diretur |
| `tanggal_retur` | DATE | NO | - | - | Tanggal barang dikembalikan |
| `jumlah` | INT | NO | - | - | Jumlah unit barang retur |
| `harga_satuan` | DECIMAL(15,2) | NO | - | 0.00 | Harga satuan beli |
| `total_retur` | DECIMAL(15,2) | NO | - | 0.00 | Nilai nominal retur |
| `alasan` | TEXT | NO | - | - | Alasan pengembalian barang |
| `status` | ENUM('menunggu','selesai','ditolak') | NO | - | 'menunggu' | Status penyelesaian retur |
| `petugas_id` | INT | NO | FK | - | Petugas input (`users.id`) |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pencatatan |

---

### 2.3 Modul Pesanan, POS/Kasir, Transaksi & Pembayaran

#### 13. Tabel: `pesanan`
Pemesanan mandiri oleh anggota melalui aplikasi online (Pre-Order / Click & Collect).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key pesanan |
| `nomor_pesanan` | VARCHAR(30) | NO | UK | - | No Pesanan (ORD-YYYYMMDD-XXXX) |
| `anggota_id` | INT | NO | FK | - | Mahasiswa pemesan (`anggota.id`) |
| `unit_usaha_id` | INT | NO | FK | - | Unit tujuan pemesanan |
| `tanggal_pesanan` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pesanan diajukan |
| `total_harga` | DECIMAL(15,2) | NO | - | 0.00 | Total kotor pesanan (>= 0) |
| `diskon` | DECIMAL(15,2) | NO | - | 0.00 | Potongan voucher |
| `total_akhir` | DECIMAL(15,2) | NO | - | 0.00 | Total wajib bayar (>= 0) |
| `metode_pembayaran` | ENUM('tunai','transfer_qris','simpanan_sukarela') | NO | - | - | Pilihan metode bayar |
| `status_pesanan` | ENUM('menunggu','diproses','siap_diambil','selesai','dibatalkan') | NO | IDX | 'menunggu' | Alur status pemrosesan |
| `kode_pengambilan` | VARCHAR(20) | NO | UK, IDX | - | Token verifikasi saat ambil |
| `catatan` | TEXT | YES | - | NULL | Pesan khusus pemesan |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pembuatan |

#### 14. Tabel: `detail_pesanan`
Rincian item barang pada pesanan anggota.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key detail pesanan |
| `pesanan_id` | INT | NO | FK | - | Relasi ke `pesanan.id` |
| `produk_id` | INT | NO | FK | - | Relasi ke `produk.id` |
| `jumlah` | INT | NO | - | - | Kuantitas order (> 0) |
| `harga_satuan` | DECIMAL(15,2) | NO | - | 0.00 | Tarif anggota saat pesan |
| `subtotal` | DECIMAL(15,2) | NO | - | 0.00 | Subtotal item (>= 0) |
| `catatan_item` | VARCHAR(255) | YES | - | NULL | Catatan per barang |

#### 15. Tabel: `shift_kasir`
Pengawasan akuntabilitas kasir fisik per sesi kerja untuk mencegah selisih kas.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key shift |
| `nomor_shift` | VARCHAR(30) | NO | UK | - | No shift unik |
| `kasir_id` | INT | NO | FK | - | Pengguna kasir aktif |
| `unit_usaha_id` | INT | NO | FK | - | Unit kasir berada |
| `waktu_buka` | DATETIME | NO | - | CURRENT_TIMESTAMP | Jam buka kasir |
| `waktu_tutup` | DATETIME | YES | - | NULL | Jam tutup kasir |
| `saldo_awal_kas` | DECIMAL(15,2) | NO | - | 0.00 | Modal awal kembalian laci |
| `total_penjualan_tunai` | DECIMAL(15,2) | NO | - | 0.00 | Akumulasi kas masuk tunai |
| `total_penjualan_nontunai`| DECIMAL(15,2) | NO | - | 0.00 | QRIS & Simpanan Sukarela |
| `saldo_akhir_sistem` | DECIMAL(15,2) | NO | - | 0.00 | Saldo kas laci menurut sistem |
| `saldo_akhir_fisik` | DECIMAL(15,2) | YES | - | NULL | Hitungan uang fisik riil laci |
| `selisih_kas` | DECIMAL(15,2) | YES | - | NULL | `fisik - sistem` |
| `status` | ENUM('aktif','ditutup') | NO | IDX | 'aktif' | Status sesi kasir |
| `catatan` | TEXT | YES | - | NULL | Keterangan selisih/catatan kasir |

#### 16. Tabel: `promo`
Diskon berjangka waktu (persentase atau nominal).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key promo |
| `kode_promo` | VARCHAR(30) | NO | UK | - | Kode voucher (e.g. MABAKOPMA) |
| `nama_promo` | VARCHAR(100) | NO | - | - | Nama program promo |
| `tipe_diskon` | ENUM('persen','nominal') | NO | - | - | Jenis potongan |
| `nilai_diskon` | DECIMAL(15,2) | NO | - | 0.00 | Besar persen / rupiah |
| `minimal_belanja` | DECIMAL(15,2) | NO | - | 0.00 | Syarat belanja minimum |
| `maksimal_potongan` | DECIMAL(15,2) | NO | - | 0.00 | Batas maksimal potongan |
| `tanggal_mulai` | DATE | NO | - | - | Tanggal promo aktif |
| `tanggal_selesai` | DATE | NO | - | - | Batas akhir promo |
| `is_aktif` | TINYINT(1) | NO | - | 1 | Status aktif promo |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input promo |

#### 17. Tabel: `transaksi`
Header transaksi penjualan langsung di POS Kasir dan pemenuhan pesanan online.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key transaksi |
| `nomor_transaksi` | VARCHAR(30) | NO | UK, IDX | - | No TRX (TRX-YYYYMMDD-XXXX) |
| `unit_usaha_id` | INT | NO | FK | - | Unit usaha terjadinya penjualan |
| `kasir_id` | INT | NO | FK | - | Petugas kasir (`users.id`) |
| `shift_id` | INT | YES | FK | NULL | Sesi shift kerja kasir |
| `anggota_id` | INT | YES | FK | NULL | Anggota (NULL jika umum) |
| `pesanan_id` | INT | YES | FK | NULL | Terhubung ke pesanan online |
| `promo_id` | INT | YES | FK | NULL | Promo yang digunakan |
| `tanggal_transaksi` | DATETIME | NO | IDX | CURRENT_TIMESTAMP | Waktu transaksi terjadi |
| `subtotal` | DECIMAL(15,2) | NO | - | 0.00 | Total kotor item |
| `diskon` | DECIMAL(15,2) | NO | - | 0.00 | Nilai potongan diskon |
| `total_akhir` | DECIMAL(15,2) | NO | - | 0.00 | Total bersih yang dibayar |
| `total_hpp` | DECIMAL(15,2) | NO | - | 0.00 | Total akumulasi HPP item |
| `status_transaksi` | ENUM('selesai','dibatalkan') | NO | IDX | 'selesai' | Status transaksi |
| `alasan_batal` | TEXT | YES | - | NULL | Alasan jika dibatalkan |
| `dibatalkan_oleh` | INT | YES | FK | NULL | Pengawas pembatalan |
| `waktu_batal` | DATETIME | YES | - | NULL | Waktu pembatalan |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu penyimpanan |

#### 18. Tabel: `detail_transaksi`
Rincian item barang yang terjual. Harga jual dan HPP disalin permanen sehingga perubahan harga di kemudian hari tidak mengubah riwayat masa lalu.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key detail transaksi |
| `transaksi_id` | INT | NO | FK | - | Relasi ke `transaksi.id` |
| `produk_id` | INT | NO | FK | - | Relasi ke `produk.id` |
| `harga_satuan` | DECIMAL(15,2) | NO | - | 0.00 | Harga satuan saat kejadian |
| `hpp_satuan` | DECIMAL(15,2) | NO | - | 0.00 | HPP satuan saat kejadian |
| `jumlah` | INT | NO | - | - | Jumlah unit terjual (> 0) |
| `subtotal` | DECIMAL(15,2) | NO | - | 0.00 | `harga_satuan * jumlah` |
| `subtotal_hpp` | DECIMAL(15,2) | NO | - | 0.00 | `hpp_satuan * jumlah` |

#### 19. Tabel: `pembayaran`
Pencatatan pelunasan transaksi secara sah (Tunai, QRIS, Potong Simpanan Sukarela). Tidak ada piutang atau bayar nanti.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key pembayaran |
| `nomor_pembayaran` | VARCHAR(30) | NO | UK | - | No pelunasan unik |
| `transaksi_id` | INT | YES | FK | NULL | Relasi ke transaksi POS |
| `pesanan_id` | INT | YES | FK | NULL | Relasi ke pesanan online |
| `metode_pembayaran` | ENUM('tunai','transfer_qris','simpanan_sukarela') | NO | IDX | - | Metode pelunasan |
| `jumlah_bayar` | DECIMAL(15,2) | NO | - | 0.00 | Nilai tagihan transaksi |
| `jumlah_diterima` | DECIMAL(15,2) | NO | - | 0.00 | Uang kas diserahkan |
| `kembalian` | DECIMAL(15,2) | NO | - | 0.00 | Uang kembalian ke pembeli |
| `bukti_transfer` | VARCHAR(255) | YES | - | NULL | Foto struk bukti transfer/QRIS |
| `status_verifikasi` | ENUM('menunggu','terverifikasi','ditolak') | NO | IDX | 'terverifikasi' | Verifikasi pelunasan |
| `diverifikasi_oleh` | INT | YES | FK | NULL | Petugas yang memeriksa |
| `waktu_verifikasi` | DATETIME | YES | - | NULL | Jam konfirmasi verifikasi |
| `catatan` | TEXT | YES | - | NULL | Catatan pembayaran |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pembayaran |

#### 20. Tabel: `retur_penjualan`
Pengembalian barang rusak dari pembeli dengan pengembalian tunai atau saldo simpanan sukarela.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key retur jual |
| `nomor_retur` | VARCHAR(30) | NO | UK | - | No dokumen retur penjualan |
| `transaksi_id` | INT | NO | FK | - | Relasi ke transaksi awal |
| `produk_id` | INT | NO | FK | - | Barang yang diretur |
| `jumlah` | INT | NO | - | - | Jumlah unit diretur |
| `harga_satuan` | DECIMAL(15,2) | NO | - | 0.00 | Harga jual awal |
| `total_retur` | DECIMAL(15,2) | NO | - | 0.00 | Dana yang dikembalikan |
| `metode_pengembalian` | ENUM('tunai','simpanan_sukarela') | NO | - | - | Cara pengembalian uang |
| `alasan` | TEXT | NO | - | - | Alasan pembeli meretur barang |
| `petugas_id` | INT | NO | FK | - | Kasir pelaksana |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input retur |

---

### 2.4 Modul Simpanan Anggota

#### 21. Tabel: `simpanan`
Buku mutasi keuangan anggota untuk Simpanan Pokok, Wajib, dan Sukarela.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key mutasi simpanan |
| `nomor_transaksi_simpanan` | VARCHAR(30) | NO | UK | - | No mutasi (SMP-YYYYMMDD-XXXX) |
| `anggota_id` | INT | NO | FK, IDX | - | Anggota pemilik tabungan |
| `jenis_simpanan` | ENUM('pokok','wajib','sukarela') | NO | IDX | - | Jenis tabungan koperasi |
| `tipe_transaksi` | ENUM('setor','tarik','pengembalian_keluar','koreksi') | NO | - | - | Arah mutasi saldo |
| `jumlah` | DECIMAL(15,2) | NO | - | 0.00 | Nominal mutasi (>= 0) |
| `saldo_sebelumnya` | DECIMAL(15,2) | NO | - | 0.00 | Saldo sebelum mutasi (>= 0) |
| `saldo_setelahnya` | DECIMAL(15,2) | NO | - | 0.00 | Saldo setelah mutasi (>= 0) |
| `metode_pembayaran` | ENUM('tunai','transfer_qris') | NO | - | 'tunai' | Metode penyetoran |
| `bukti_transfer` | VARCHAR(255) | YES | - | NULL | Lampiran transfer jika via bank |
| `status` | ENUM('menunggu','disetujui','ditolak') | NO | IDX | 'disetujui' | Status validasi |
| `keterangan` | VARCHAR(255) | YES | - | NULL | Berita mutasi simpanan |
| `petugas_id` | INT | NO | FK | - | Petugas yang menginput |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pencatatan |

#### 22. Tabel: `penarikan_simpanan`
Pengajuan penarikan dana tabungan sukarela oleh anggota dengan persetujuan admin.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key penarikan |
| `nomor_penarikan` | VARCHAR(30) | NO | UK | - | No penarikan (WD-YYYYMMDD-XXXX) |
| `anggota_id` | INT | NO | FK | - | Anggota pemohon penarikan |
| `jumlah` | DECIMAL(15,2) | NO | - | 0.00 | Dana yang ditarik (> 0) |
| `metode_pencairan` | ENUM('tunai','transfer') | NO | - | 'tunai' | Cara penerimaan dana |
| `info_rekening` | VARCHAR(255) | YES | - | NULL | Bank dan Nomor Rekening |
| `status` | ENUM('menunggu','disetujui','ditolak') | NO | IDX | 'menunggu' | Status persetujuan pengurus |
| `alasan_penolakan` | TEXT | YES | - | NULL | Catatan jika ditolak |
| `disetujui_oleh` | INT | YES | FK | NULL | Pengurus yang menyetujui |
| `tanggal_persetujuan` | DATETIME | YES | - | NULL | Jam approval pengurus |
| `simpanan_id` | INT | YES | FK | NULL | Relasi ke baris mutasi simpanan |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pengajuan penarikan |

---

### 2.5 Modul Akuntansi & Keuangan Double-Entry

#### 23. Tabel: `akun`
Bagan Akun Standar (Chart of Accounts / COA) Koperasi.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key akun |
| `kode_akun` | VARCHAR(20) | NO | UK | - | Kode baku (e.g. 1-1010) |
| `nama_akun` | VARCHAR(100) | NO | - | - | Nama akun akuntansi |
| `kategori_akun` | ENUM('aset','kewajiban','ekuitas','pendapatan','beban') | NO | IDX | - | Kategori laporan keuangan |
| `saldo_normal` | ENUM('debit','kredit') | NO | - | - | Posisi saldo normal |
| `is_aktif` | TINYINT(1) | NO | - | 1 | Status aktif akun |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input akun |

#### 24. Tabel: `periode_buku`
Tahun buku akuntansi koperasi.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key periode |
| `kode_periode` | VARCHAR(20) | NO | UK | - | Kode unik (e.g. PRD-2026) |
| `nama_periode` | VARCHAR(100) | NO | - | - | Judul tahun buku |
| `tanggal_mulai` | DATE | NO | - | - | Awal periode (01 Jan) |
| `tanggal_selesai` | DATE | NO | - | - | Akhir periode (31 Des) |
| `is_ditutup` | TINYINT(1) | NO | IDX | 0 | 1 = Terkunci permanen |
| `ditutup_oleh` | INT | YES | FK | NULL | Pengurus yang menutup buku |
| `tanggal_tutup` | DATETIME | YES | - | NULL | Jam penutupan buku |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu inisiasi periode |

#### 25. Tabel: `jurnal`
Header transaksi jurnal umum double-entry berpasangan seimbang (`total_debit` = `total_kredit`).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key jurnal |
| `nomor_jurnal` | VARCHAR(30) | NO | UK | - | No jurnal (JRN-YYYYMMDD-XXXX) |
| `periode_id` | INT | NO | FK | - | Periode akuntansi aktif |
| `tanggal` | DATE | NO | IDX | - | Tanggal kejadian transaksi |
| `sumber_transaksi` | VARCHAR(50) | NO | - | - | Asal transaksi (Penjualan/Beban/dll) |
| `nomor_referensi` | VARCHAR(50) | NO | IDX | - | Nomor dokumen sumber |
| `keterangan` | TEXT | NO | - | - | Keterangan deskripsi jurnal |
| `total_debit` | DECIMAL(15,2) | NO | - | 0.00 | Total debit (CHECK = kredit) |
| `total_kredit` | DECIMAL(15,2) | NO | - | 0.00 | Total kredit (CHECK = debit) |
| `is_pembalik` | TINYINT(1) | NO | - | 0 | 1 jika jurnal koreksi pembalik |
| `referensi_jurnal_id` | INT | YES | FK | NULL | ID jurnal asli yang dikoreksi |
| `dibuat_oleh` | INT | NO | FK | - | Petugas pembuat (`users.id`) |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu posting jurnal |

#### 26. Tabel: `jurnal_detail`
Baris pencatatan akun debit dan kredit.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key jurnal detail |
| `jurnal_id` | INT | NO | FK | - | Relasi ke `jurnal.id` |
| `akun_id` | INT | NO | FK | - | Relasi ke `akun.id` |
| `posisi` | ENUM('debit','kredit') | NO | IDX | - | Posisi pembukuan |
| `jumlah` | DECIMAL(15,2) | NO | - | 0.00 | Nominal transaksi (>= 0) |
| `memo` | VARCHAR(255) | YES | - | NULL | Catatan baris per akun |

#### 27. Tabel: `beban`
Pencatatan beban operasional non-produk (Gaji, Listrik, Air, Internet, dsb).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key beban |
| `nomor_beban` | VARCHAR(30) | NO | UK | - | No dokumen pengeluaran biaya |
| `unit_usaha_id` | INT | YES | FK | NULL | Unit yang membebankan biaya |
| `akun_id` | INT | NO | FK | - | Akun beban di COA |
| `tanggal` | DATE | NO | IDX | - | Tanggal pengeluaran kas |
| `jumlah` | DECIMAL(15,2) | NO | - | 0.00 | Nominal pengeluaran (> 0) |
| `dibayar_dari_akun_id` | INT | NO | FK | - | Sumber kas/bank yang berkurang |
| `keterangan` | TEXT | NO | - | - | Rincian keperluan operasional |
| `bukti_transaksi` | VARCHAR(255) | YES | - | NULL | Nota kuitansi pembayaran |
| `petugas_id` | INT | NO | FK | - | Petugas kasir/keuangan |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu input beban |

---

### 2.6 Modul Sisa Hasil Usaha (SHU)

#### 28. Tabel: `shu_periode`
Master kalkulasi dan persentase pembagian alokasi SHU tahunan.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key SHU periode |
| `periode_id` | INT | NO | FK, UK | - | Periode buku yang dihitung |
| `total_pendapatan` | DECIMAL(15,2) | NO | - | 0.00 | Akumulasi pendapatan kotor |
| `total_hpp` | DECIMAL(15,2) | NO | - | 0.00 | Total HPP penjualan |
| `total_beban` | DECIMAL(15,2) | NO | - | 0.00 | Total biaya operasional |
| `total_laba_bersih` | DECIMAL(15,2) | NO | - | 0.00 | SHU Bersih Koperasi |
| `persen_cadangan` | DECIMAL(5,2) | NO | - | 40.00 | Porsi dana cadangan (40%) |
| `persen_jasa_anggota` | DECIMAL(5,2) | NO | - | 40.00 | Porsi jasa anggota (40%) |
| `persen_dana_pengurus`| DECIMAL(5,2) | NO | - | 5.00 | Porsi pengurus (5%) |
| `persen_dana_karyawan`| DECIMAL(5,2) | NO | - | 5.00 | Porsi karyawan kasir (5%) |
| `persen_dana_pendidikan`| DECIMAL(5,2) | NO | - | 5.00 | Porsi pendidikan (5%) |
| `persen_dana_sosial` | DECIMAL(5,2) | NO | - | 5.00 | Porsi sosial kampus (5%) |
| `alokasi_cadangan` | DECIMAL(15,2) | NO | - | 0.00 | Rupiah dana cadangan |
| `alokasi_jasa_anggota`| DECIMAL(15,2) | NO | - | 0.00 | Rupiah jasa anggota |
| `alokasi_dana_pengurus`| DECIMAL(15,2)| NO | - | 0.00 | Rupiah pengurus |
| `alokasi_dana_karyawan`| DECIMAL(15,2)| NO | - | 0.00 | Rupiah karyawan |
| `alokasi_dana_pendidikan`| DECIMAL(15,2)| NO | - | 0.00 | Rupiah pendidikan |
| `alokasi_dana_sosial` | DECIMAL(15,2) | NO | - | 0.00 | Rupiah sosial |
| `porsi_jasa_simpanan_persen`| DECIMAL(5,2)| NO | - | 50.00 | Porsi modal dari jasa anggota |
| `porsi_jasa_transaksi_persen`| DECIMAL(5,2)| NO | - | 50.00 | Porsi usaha dari jasa anggota |
| `alokasi_jasa_simpanan`| DECIMAL(15,2)| NO | - | 0.00 | Rupiah jasa modal |
| `alokasi_jasa_transaksi`| DECIMAL(15,2)| NO | - | 0.00 | Rupiah jasa usaha |
| `status` | ENUM('draft','final') | NO | - | 'draft' | Draft preview vs Final Terkunci |
| `difinalisasi_oleh` | INT | YES | FK | NULL | Pengurus pengetuk palu |
| `tanggal_finalisasi` | DATETIME | YES | - | NULL | Waktu finalisasi SHU |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu kalkulasi |

#### 29. Tabel: `shu_anggota`
Rincian perolehan pembagian SHU individual untuk setiap anggota berdasarkan rumus resmi koperasi.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key SHU anggota |
| `shu_periode_id` | INT | NO | FK, UK | - | Relasi ke `shu_periode.id` |
| `anggota_id` | INT | NO | FK, UK | - | Relasi ke `anggota.id` |
| `simpanan_anggota` | DECIMAL(15,2) | NO | - | 0.00 | Total tabungan aktif anggota |
| `total_simpanan_koperasi`| DECIMAL(15,2)| NO | - | 0.00 | Total tabungan seluruh anggota |
| `transaksi_anggota`| DECIMAL(15,2) | NO | - | 0.00 | Total belanja belanja anggota |
| `total_transaksi_koperasi`| DECIMAL(15,2)| NO | - | 0.00 | Total belanja seluruh anggota |
| `shu_jasa_simpanan` | DECIMAL(15,2) | NO | - | 0.00 | `(Simp / Total Simp) * Alokasi Modal` |
| `shu_jasa_transaksi`| DECIMAL(15,2) | NO | - | 0.00 | `(Trx / Total Trx) * Alokasi Usaha` |
| `total_shu_diterima`| DECIMAL(15,2) | NO | - | 0.00 | `Jasa Simpanan + Jasa Transaksi` |
| `status_pencairan` | ENUM('belum_cair','masuk_simpanan_sukarela','cair_tunai') | NO | - | 'belum_cair' | Status pencairan SHU |
| `tanggal_cair` | DATETIME | YES | - | NULL | Tanggal pencairan dana |

---

### 2.7 Modul Komunikasi, Tata Kelola & Audit

#### 30. Tabel: `notifikasi`
Notifikasi personal pengguna sistem (status pesanan, approval tabungan, pengumuman).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key notifikasi |
| `user_id` | INT | NO | FK, IDX | - | Penerima pemberitahuan |
| `judul` | VARCHAR(150) | NO | - | - | Judul notifikasi |
| `pesan` | TEXT | NO | - | - | Isi pesan detail |
| `tautan` | VARCHAR(255) | YES | - | NULL | Link halaman terkait |
| `is_dibaca` | TINYINT(1) | NO | IDX | 0 | 1 jika sudah dibaca |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu dikirimkan |

#### 31. Tabel: `pengumuman`
Papan informasi resmi pengurus koperasi untuk anggota dan umum.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key pengumuman |
| `judul` | VARCHAR(200) | NO | - | - | Judul pengumuman |
| `isi` | TEXT | NO | - | - | Isi berita pengumuman |
| `lampiran` | VARCHAR(255) | YES | - | NULL | File PDF/gambar lampiran |
| `target_role` | ENUM('semua','anggota','admin') | NO | - | 'semua' | Sasaran pembaca |
| `is_aktif` | TINYINT(1) | NO | - | 1 | Status tayang |
| `dibuat_oleh` | INT | NO | FK | - | Pembuat (`users.id`) |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu publikasi |

#### 32. Tabel: `ulasan`
Ulasan mutu produk, kepuasan kasir, dan pengaduan layanan oleh anggota.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key ulasan |
| `anggota_id` | INT | NO | FK | - | Mahasiswa pengirim |
| `tipe` | ENUM('ulasan_produk','pengaduan_layanan','saran') | NO | - | - | Jenis pesan |
| `produk_id` | INT | YES | FK | NULL | Produk diulas |
| `unit_usaha_id` | INT | YES | FK | NULL | Unit diulas |
| `rating` | TINYINT | YES | - | NULL | Bintang nilai (1-5) |
| `isi` | TEXT | NO | - | - | Ulasan pengaduan |
| `tanggapan` | TEXT | YES | - | NULL | Respon admin koperasi |
| `status` | ENUM('menunggu','ditanggapi','selesai') | NO | - | 'menunggu' | Status penanganan |
| `ditanggapi_oleh` | INT | YES | FK | NULL | Admin penanggap |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pengiriman |

#### 33. Tabel: `rat`
Jadwal, materi pertanggungjawaban, dan notulen Rapat Anggota Tahunan Koperasi.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key RAT |
| `periode_id` | INT | NO | FK | - | Periode laporan RAT |
| `judul_rat` | VARCHAR(200) | NO | - | - | Judul agenda RAT |
| `tanggal_pelaksanaan`| DATE | NO | - | - | Tanggal sidang RAT |
| `waktu_mulai` | TIME | NO | - | - | Jam dimulainya sidang |
| `tempat` | VARCHAR(200) | NO | - | - | Ruangan / Aula sidang |
| `agenda` | TEXT | NO | - | - | Susunan acara |
| `dokumen_laporan` | VARCHAR(255) | YES | - | NULL | File buku laporan RAT (PDF) |
| `notulen_hasil` | TEXT | YES | - | NULL | Ringkasan keputusan sidang |
| `status` | ENUM('rencana','berlangsung','selesai') | NO | - | 'rencana' | Status pelaksanaan |
| `created_at` | DATETIME | NO | - | CURRENT_TIMESTAMP | Waktu pencatatan |

#### 34. Tabel: `pengaturan`
Parameter operasional koperasi global (Nama, Alamat, Kontak, Besaran Simpanan Pokok & Wajib).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key pengaturan |
| `kunci` | VARCHAR(50) | NO | UK | - | Nama parameter sistem unik |
| `nilai` | TEXT | NO | - | - | Nilai konfigurasi |
| `kategori` | VARCHAR(50) | NO | - | 'umum' | Klaster setting (profil, keuangan, dsb) |
| `keterangan` | VARCHAR(255) | YES | - | NULL | Deskripsi maksud pengaturan |

#### 35. Tabel: `penomoran`
Mesin penghasil nomor dokumen berurutan otomatis (Auto-numbering generator).
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key penomoran |
| `kode` | VARCHAR(30) | NO | UK | - | Jenis dokumen (TRANSAKSI, ANGGOTA, dll) |
| `awalan` | VARCHAR(20) | NO | - | - | Prefiks singkatan (TRX, KOPMA, PO) |
| `format_tanggal` | VARCHAR(20) | NO | - | - | Format tanggal (`Ymd` atau `Y`) |
| `panjang_angka` | INT | NO | - | 4 | Digit angka counter (e.g. 4 -> 0001) |
| `angka_terakhir` | INT | NO | - | 0 | Nomor urut berjalan saat ini |
| `periode_terakhir` | VARCHAR(20) | NO | - | - | Tanggal pencatatan terakhir counter |
| `keterangan` | VARCHAR(100) | YES | - | NULL | Keterangan peruntukan dokumen |

#### 36. Tabel: `login_attempt`
Proteksi keamanan dari serangan brute-force login.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key attempt |
| `ip_address` | VARCHAR(45) | NO | IDX | - | Alamat IP penyerang/pengguna |
| `username` | VARCHAR(50) | NO | IDX | - | Username yang dicoba |
| `attempt_time` | DATETIME | NO | IDX | CURRENT_TIMESTAMP | Waktu percobaan login |
| `is_success` | TINYINT(1) | NO | - | 0 | 1 jika berhasil login |

#### 37. Tabel: `aktivitas_log`
Jejak audit (audit trail) lengkap seluruh operasi data dengan snapshot JSON `data_sebelum` dan `data_sesudah`.
| Kolom | Tipe Data | Nullable | Key | Default | Keterangan |
|---|---|---|---|---|---|
| `id` | INT | NO | PK | Auto Inc | Primary key audit log |
| `user_id` | INT | YES | FK | NULL | Pengguna yang bertindak (`users.id`) |
| `tipe_aktivitas` | VARCHAR(50) | NO | - | - | LOGIN, INSERT, UPDATE, BATAL |
| `modul` | VARCHAR(50) | NO | IDX | - | Modul yang diakses |
| `data_id` | VARCHAR(50) | YES | - | NULL | Nomor dokumen atau ID objek |
| `data_sebelum` | JSON | YES | - | NULL | Keadaan data sebelum diubah (JSON) |
| `data_sesudah` | JSON | YES | - | NULL | Keadaan data sesudah diubah (JSON) |
| `ip_address` | VARCHAR(45) | YES | - | NULL | IP address klien |
| `user_agent` | TEXT | YES | - | NULL | Browser / OS klien |
| `created_at` | DATETIME | NO | IDX | CURRENT_TIMESTAMP | Waktu kejadian operasi |

---

## 3. Database Views, Triggers & Stored Procedures

### 3.1 Database Views
1. **`view_laporan_penjualan`**: Menyajikan rekapitulasi harian per unit usaha meliputi total transaksi, perolehan omzet kotor, total diskon, pendapatan bersih, akumulasi HPP, dan laba kotor operasional.
2. **`view_saldo_simpanan`**: Menghitung secara otomatis posisi saldo riil terkini per anggota untuk masing-masing Simpanan Pokok, Simpanan Wajib, Simpanan Sukarela, dan total saldo simpanan keseluruhan.
3. **`view_stok_kritis`**: Menampilkan daftar barang yang kuantitas stoknya telah berada pada atau di bawah batas `stok_minimum` sebagai sistem peringatan dini pengadaan kembali.

### 3.2 Database Triggers
1. **`trg_cegah_stok_negatif`** (`BEFORE UPDATE ON stok`): Memvalidasi setiap pengurangan stok. Jika menghasilkan angka di bawah nol, trigger langsung melempar `SIGNAL SQLSTATE '45000'` untuk membatalkan transaksi.
2. **`trg_audit_simpanan`** (`AFTER INSERT ON simpanan`): Mencatat secara otomatis ke dalam tabel `aktivitas_log` format JSON setiap mutasi tabungan yang terjadi.
3. **`trg_audit_transaksi_batal`** (`AFTER UPDATE ON transaksi`): Mengamankan jejak audit jika ada kasir/admin yang membatalkan transaksi yang telah selesai lengkap dengan alasan pembatalan.

### 3.3 Stored Procedures
1. **`sp_checkout`**:
   - Menjalankan transaksi penjualan POS atomik menggunakan locking baris (`SELECT ... FOR UPDATE`).
   - Mencegah race condition ketika multi-kasir mengakses barang yang sama.
   - Mendukung pembayaran Tunai, QRIS, dan Potong Simpanan Sukarela.
   - Mengurangi stok fisik, menerbitkan mutasi `kartu_stok`, menyalin detail harga transaksi, dan langsung memposting jurnal umum double-entry berpasangan seimbang secara otomatis.
2. **`sp_tutup_kasir`**:
   - Menutup sesi shift kasir, menghitung akumulasi penerimaan kas riil dan non-tunai, serta menghitung selisih uang fisik laci kasir vs saldo sistem secara objektif.
3. **`sp_hitung_shu`**:
   - Menghitung laba bersih koperasi periode buku aktif (Pendapatan - HPP - Beban).
   - Membagi alokasi sesuai AD/ART: Dana Cadangan (40%), Jasa Anggota (40%), Dana Pengurus (5%), Karyawan (5%), Pendidikan (5%), Sosial (5%).
   - Mendistribusikan porsi Jasa Simpanan (Modal) dan Jasa Transaksi (Usaha) secara akurat kepada setiap anggota aktif.

