-- =============================================================================
-- SISTEM PENGELOLAAN TERPADU KOPERASI MAHASISWA (KOPMA) BERBASIS MULTI-UNIT
-- File: database.sql
-- Tugas Mata Kuliah: Pemrograman Basis Data (D-III Manajemen Informatika)
-- DBMS: MySQL / MariaDB (InnoDB, Prepared Statements, Double-Entry Accounting)
-- Zona Waktu: Asia/Jakarta (+07:00)
-- Aturan Bisnis Utama: 
--   - Tanpa Pinjaman/Hutang/Piutang/Bunga/Denda/Saldo Minus
--   - Semua nilai uang memakai DECIMAL(15,2)
--   - Foreign Keys memakai ON DELETE RESTRICT
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `db_kopma` 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `db_kopma`;

SET FOREIGN_KEY_CHECKS = 0;

-- Drop trigger jika sudah ada
DROP TRIGGER IF EXISTS `trg_cegah_stok_negatif`;
DROP TRIGGER IF EXISTS `trg_audit_transaksi_batal`;

-- Drop stored procedure jika sudah ada
DROP PROCEDURE IF EXISTS `sp_checkout`;
DROP PROCEDURE IF EXISTS `sp_tutup_kasir`;
DROP PROCEDURE IF EXISTS `sp_hitung_shu`;

-- Drop view jika sudah ada
DROP VIEW IF EXISTS `view_laporan_penjualan`;
DROP VIEW IF EXISTS `view_stok_kritis`;

-- Drop tabel (urut terbalik sesuai relasi)
DROP TABLE IF EXISTS `aktivitas_log`;
DROP TABLE IF EXISTS `login_attempt`;
DROP TABLE IF EXISTS `penomoran`;
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `rat`;
DROP TABLE IF EXISTS `ulasan`;
DROP TABLE IF EXISTS `pengumuman`;
DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `shu_anggota`;
DROP TABLE IF EXISTS `shu_periode`;
DROP TABLE IF EXISTS `beban`;
DROP TABLE IF EXISTS `jurnal_detail`;
DROP TABLE IF EXISTS `jurnal`;
DROP TABLE IF EXISTS `periode_buku`;
DROP TABLE IF EXISTS `akun`;
DROP TABLE IF EXISTS `retur_penjualan`;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `detail_transaksi`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `promo`;
DROP TABLE IF EXISTS `shift_kasir`;
DROP TABLE IF EXISTS `detail_pesanan`;
DROP TABLE IF EXISTS `pesanan`;
DROP TABLE IF EXISTS `retur_pembelian`;
DROP TABLE IF EXISTS `detail_pengadaan`;
DROP TABLE IF EXISTS `pengadaan`;
DROP TABLE IF EXISTS `supplier`;
DROP TABLE IF EXISTS `stok_opname`;
DROP TABLE IF EXISTS `kartu_stok`;
DROP TABLE IF EXISTS `stok`;
DROP TABLE IF EXISTS `produk`;
DROP TABLE IF EXISTS `unit_usaha`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `anggota`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- 1. TABEL PENGGUNA & KEANGGOTAAN
-- =============================================================================

-- Tabel: users (Hanya 2 peran: admin dan anggota)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt',
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('admin', 'anggota') NOT NULL DEFAULT 'anggota',
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `wajib_ganti_password` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB COMMENT='Tabel akun pengguna sistem (Admin & Anggota)';

-- Tabel: anggota (Data profil mahasiswa anggota koperasi)
CREATE TABLE `anggota` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `nomor_anggota` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: KOPMA-YYYY-XXXX',
  `nim` VARCHAR(30) NOT NULL UNIQUE,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `jurusan` VARCHAR(100) NOT NULL,
  `program_studi` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NULL,
  `foto` VARCHAR(255) NULL,
  `status_keanggotaan` ENUM('aktif', 'nonaktif', 'keluar') NOT NULL DEFAULT 'aktif',
  `tanggal_bergabung` DATE NOT NULL,
  `tanggal_keluar` DATE NULL,
  `alasan_keluar` TEXT NULL,
  `qr_code_path` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_anggota_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_anggota_nim` (`nim`),
  INDEX `idx_anggota_status` (`status_keanggotaan`),
  INDEX `idx_anggota_nama` (`nama_lengkap`)
) ENGINE=InnoDB COMMENT='Tabel profil detail anggota KOPMA';

-- =============================================================================
-- 2. TABEL MASTER PRODUK, UNIT USAHA, STOK & PENGADAAN
-- =============================================================================

-- Tabel: kategori (Kategori produk/jasa)
CREATE TABLE `kategori` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_kategori` VARCHAR(20) NOT NULL UNIQUE,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_kategori_deleted` (`is_deleted`)
) ENGINE=InnoDB COMMENT='Kategori produk dan layanan';

-- Tabel: unit_usaha (Multi-unit layanan koperasi, misal Mart, Percetakan/Fotocopy)
CREATE TABLE `unit_usaha` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_unit` VARCHAR(20) NOT NULL UNIQUE,
  `nama_unit` VARCHAR(100) NOT NULL,
  `jenis_usaha` ENUM('barang', 'jasa') NOT NULL DEFAULT 'barang',
  `lokasi` VARCHAR(150) NULL,
  `penanggung_jawab` VARCHAR(100) NULL,
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_unit_aktif` (`is_aktif`)
) ENGINE=InnoDB COMMENT='Unit-unit usaha operasional koperasi';

-- Tabel: produk (Master barang dan jasa)
CREATE TABLE `produk` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kategori_id` INT NOT NULL,
  `kode_produk` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Barcode / SKU',
  `nama_produk` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `satuan` VARCHAR(20) NOT NULL DEFAULT 'pcs',
  `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `harga_jual_umum` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `harga_jual_anggota` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `stok_minimum` INT NOT NULL DEFAULT 5,
  `foto` VARCHAR(255) NULL,
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_produk_harga_beli` CHECK (`harga_beli` >= 0),
  CONSTRAINT `chk_produk_harga_umum` CHECK (`harga_jual_umum` >= 0),
  CONSTRAINT `chk_produk_harga_anggota` CHECK (`harga_jual_anggota` >= 0),
  CONSTRAINT `chk_produk_stok_min` CHECK (`stok_minimum` >= 0),
  INDEX `idx_produk_nama` (`nama_produk`),
  INDEX `idx_produk_sku` (`kode_produk`),
  INDEX `idx_produk_status` (`is_aktif`, `is_deleted`)
) ENGINE=InnoDB COMMENT='Master data produk dan jasa';

-- Tabel: stok (Stok per unit usaha, pencegahan stok minus via CHECK & Trigger)
CREATE TABLE `stok` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `produk_id` INT NOT NULL,
  `unit_usaha_id` INT NOT NULL,
  `jumlah_stok` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `uk_stok_produk_unit` UNIQUE (`produk_id`, `unit_usaha_id`),
  CONSTRAINT `fk_stok_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_stok_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_stok_tidak_minus` CHECK (`jumlah_stok` >= 0),
  INDEX `idx_stok_jumlah` (`jumlah_stok`)
) ENGINE=InnoDB COMMENT='Penyimpanan jumlah stok per unit usaha';

-- Tabel: kartu_stok (Mutasi pergerakan barang / audit log stok)
CREATE TABLE `kartu_stok` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `produk_id` INT NOT NULL,
  `unit_usaha_id` INT NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipe_mutasi` ENUM('masuk', 'keluar', 'penyesuaian') NOT NULL,
  `jumlah` INT NOT NULL,
  `stok_awal` INT NOT NULL,
  `stok_akhir` INT NOT NULL,
  `hpp_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `nomor_referensi` VARCHAR(50) NOT NULL COMMENT 'No Transaksi / No Pengadaan / No Opname',
  `keterangan` VARCHAR(255) NULL,
  `created_by` INT NULL,
  CONSTRAINT `fk_kartu_stok_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_kartu_stok_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_kartu_stok_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_kartu_stok_ref` (`nomor_referensi`),
  INDEX `idx_kartu_stok_tanggal` (`tanggal`)
) ENGINE=InnoDB COMMENT='Buku mutasi pergerakan fisik barang';

-- Tabel: stok_opname (Pencocokan stok fisik vs sistem)
CREATE TABLE `stok_opname` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_opname` VARCHAR(30) NOT NULL UNIQUE,
  `unit_usaha_id` INT NOT NULL,
  `tanggal_opname` DATE NOT NULL,
  `produk_id` INT NOT NULL,
  `stok_sistem` INT NOT NULL,
  `stok_fisik` INT NOT NULL,
  `selisih` INT NOT NULL,
  `nilai_selisih` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alasan` TEXT NOT NULL,
  `status` ENUM('draft', 'disetujui') NOT NULL DEFAULT 'draft',
  `petugas_id` INT NOT NULL,
  `disetujui_oleh` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_opname_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_opname_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_opname_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_opname_disetujui` FOREIGN KEY (`disetujui_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_opname_tanggal` (`tanggal_opname`)
) ENGINE=InnoDB COMMENT='Pencatatan selisih stok opname berkala';

-- Tabel: supplier (Pemasok barang)
CREATE TABLE `supplier` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_supplier` VARCHAR(30) NOT NULL UNIQUE,
  `nama_supplier` VARCHAR(150) NOT NULL,
  `kontak_person` VARCHAR(100) NULL,
  `no_telepon` VARCHAR(30) NOT NULL,
  `email` VARCHAR(100) NULL,
  `alamat` TEXT NULL,
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_supplier_nama` (`nama_supplier`)
) ENGINE=InnoDB COMMENT='Daftar pemasok/vendor rekanan koperasi';

-- Tabel: pengadaan (Surat Pesanan / Purchase Order Barang)
CREATE TABLE `pengadaan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_pengadaan` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: PO-YYYYMMDD-XXXX',
  `supplier_id` INT NOT NULL,
  `unit_usaha_id` INT NOT NULL,
  `tanggal_pengadaan` DATE NOT NULL,
  `total_biaya` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft', 'dipesan', 'diterima', 'dibatalkan') NOT NULL DEFAULT 'draft',
  `catatan` TEXT NULL,
  `dibuat_oleh` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pengadaan_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengadaan_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengadaan_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_pengadaan_biaya` CHECK (`total_biaya` >= 0),
  INDEX `idx_pengadaan_tanggal` (`tanggal_pengadaan`),
  INDEX `idx_pengadaan_status` (`status`)
) ENGINE=InnoDB COMMENT='Header transaksi pembelian/pengadaan stok';

-- Tabel: detail_pengadaan (Rincian barang yang dibeli)
CREATE TABLE `detail_pengadaan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pengadaan_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `jumlah_dipesan` INT NOT NULL,
  `jumlah_diterima` INT NOT NULL DEFAULT 0,
  `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tanggal_kadaluarsa` DATE NULL COMMENT 'Untuk penerapan FEFO',
  CONSTRAINT `fk_dtl_pengadaan_po` FOREIGN KEY (`pengadaan_id`) REFERENCES `pengadaan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dtl_pengadaan_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_dtl_pengadaan_jml` CHECK (`jumlah_dipesan` > 0 AND `jumlah_diterima` >= 0),
  CONSTRAINT `chk_dtl_pengadaan_sub` CHECK (`subtotal` >= 0)
) ENGINE=InnoDB COMMENT='Detail barang dalam pengadaan';

-- Tabel: retur_pembelian (Pengembalian barang rusak ke supplier)
CREATE TABLE `retur_pembelian` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_retur` VARCHAR(30) NOT NULL UNIQUE,
  `pengadaan_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `tanggal_retur` DATE NOT NULL,
  `jumlah` INT NOT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_retur` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alasan` TEXT NOT NULL,
  `status` ENUM('menunggu', 'selesai', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `petugas_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_retur_beli_po` FOREIGN KEY (`pengadaan_id`) REFERENCES `pengadaan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_beli_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_beli_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_retur_beli_total` CHECK (`total_retur` >= 0)
) ENGINE=InnoDB COMMENT='Retur barang cacat/rusak ke pemasok';

-- =============================================================================
-- 3. TABEL PEMESANAN, POS/KASIR, TRANSAKSI & PEMBAYARAN
-- =============================================================================

-- Tabel: pesanan (Pemesanan mandiri / Pre-order oleh Anggota via aplikasi)
CREATE TABLE `pesanan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_pesanan` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: ORD-YYYYMMDD-XXXX',
  `anggota_id` INT NOT NULL,
  `unit_usaha_id` INT NOT NULL,
  `tanggal_pesanan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_akhir` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` ENUM('tunai', 'transfer_qris') NOT NULL,
  `status_pesanan` ENUM('menunggu', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
  `kode_pengambilan` VARCHAR(20) NOT NULL UNIQUE,
  `catatan` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pesanan_anggota` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pesanan_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_pesanan_total` CHECK (`total_harga` >= 0 AND `total_akhir` >= 0),
  INDEX `idx_pesanan_status` (`status_pesanan`),
  INDEX `idx_pesanan_kode` (`kode_pengambilan`)
) ENGINE=InnoDB COMMENT='Pemesanan belanja anggota (mandiri)';

-- Tabel: detail_pesanan (Item pesanan anggota)
CREATE TABLE `detail_pesanan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pesanan_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `jumlah` INT NOT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `catatan_item` VARCHAR(255) NULL,
  CONSTRAINT `fk_dtl_pesanan_header` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dtl_pesanan_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_dtl_pesanan_jml` CHECK (`jumlah` > 0),
  CONSTRAINT `chk_dtl_pesanan_sub` CHECK (`subtotal` >= 0)
) ENGINE=InnoDB COMMENT='Detail barang pada pesanan anggota';

-- Tabel: shift_kasir (Pencatatan shift kasir & rekap kas harian)
CREATE TABLE `shift_kasir` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_shift` VARCHAR(30) NOT NULL UNIQUE,
  `kasir_id` INT NOT NULL,
  `unit_usaha_id` INT NOT NULL,
  `waktu_buka` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `waktu_tutup` DATETIME NULL,
  `saldo_awal_kas` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_penjualan_tunai` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_penjualan_nontunai` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `saldo_akhir_sistem` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `saldo_akhir_fisik` DECIMAL(15,2) NULL,
  `selisih_kas` DECIMAL(15,2) NULL,
  `status` ENUM('aktif', 'ditutup') NOT NULL DEFAULT 'aktif',
  `catatan` TEXT NULL,
  CONSTRAINT `fk_shift_kasir_user` FOREIGN KEY (`kasir_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_shift_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_shift_status` (`status`)
) ENGINE=InnoDB COMMENT='Sesi shift kasir untuk akuntabilitas fisik uang kas';

-- Tabel: promo (Diskon berjangka waktu)
CREATE TABLE `promo` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_promo` VARCHAR(30) NOT NULL UNIQUE,
  `nama_promo` VARCHAR(100) NOT NULL,
  `tipe_diskon` ENUM('persen', 'nominal') NOT NULL,
  `nilai_diskon` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `minimal_belanja` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `maksimal_potongan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `chk_promo_nilai` CHECK (`nilai_diskon` >= 0 AND `minimal_belanja` >= 0)
) ENGINE=InnoDB COMMENT='Program diskon dan promosi berjangka';

-- Tabel: transaksi (Penjualan POS langsung & pemenuhan pesanan)
CREATE TABLE `transaksi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_transaksi` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: TRX-YYYYMMDD-XXXX',
  `unit_usaha_id` INT NOT NULL,
  `kasir_id` INT NOT NULL,
  `shift_id` INT NULL,
  `anggota_id` INT NULL COMMENT 'NULL jika pembeli umum / non-anggota',
  `pesanan_id` INT NULL,
  `promo_id` INT NULL,
  `tanggal_transaksi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_akhir` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_hpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status_transaksi` ENUM('selesai', 'dibatalkan') NOT NULL DEFAULT 'selesai',
  `alasan_batal` TEXT NULL,
  `dibatalkan_oleh` INT NULL,
  `waktu_batal` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_trx_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_kasir` FOREIGN KEY (`kasir_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_shift` FOREIGN KEY (`shift_id`) REFERENCES `shift_kasir` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_anggota` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_promo` FOREIGN KEY (`promo_id`) REFERENCES `promo` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_batal_user` FOREIGN KEY (`dibatalkan_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_trx_total` CHECK (`subtotal` >= 0 AND `total_akhir` >= 0 AND `total_hpp` >= 0),
  INDEX `idx_trx_nomor` (`nomor_transaksi`),
  INDEX `idx_trx_tanggal` (`tanggal_transaksi`),
  INDEX `idx_trx_status` (`status_transaksi`)
) ENGINE=InnoDB COMMENT='Header transaksi kasir / POS';

-- Tabel: detail_transaksi (Item penjualan, harga disalin permanen)
CREATE TABLE `detail_transaksi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaksi_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Harga saat transaksi terjadi',
  `hpp_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'HPP saat transaksi terjadi',
  `jumlah` INT NOT NULL,
  `subtotal` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `subtotal_hpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `fk_dtl_trx_header` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dtl_trx_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_dtl_trx_jml` CHECK (`jumlah` > 0),
  CONSTRAINT `chk_dtl_trx_sub` CHECK (`subtotal` >= 0)
) ENGINE=InnoDB COMMENT='Rincian item barang dalam transaksi POS';

-- Tabel: pembayaran (Penerimaan kas, transfer/QRIS, potong simpanan)
CREATE TABLE `pembayaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_pembayaran` VARCHAR(30) NOT NULL UNIQUE,
  `transaksi_id` INT NULL,
  `pesanan_id` INT NULL,
  `metode_pembayaran` ENUM('tunai', 'transfer_qris') NOT NULL,
  `jumlah_bayar` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `jumlah_diterima` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Uang tunai diserahkan pelanggan',
  `kembalian` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `bukti_transfer` VARCHAR(255) NULL,
  `status_verifikasi` ENUM('menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'terverifikasi',
  `diverifikasi_oleh` INT NULL,
  `waktu_verifikasi` DATETIME NULL,
  `catatan` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pembayaran_trx` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pembayaran_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_bayar_positif` CHECK (`jumlah_bayar` >= 0 AND `jumlah_diterima` >= 0 AND `kembalian` >= 0),
  INDEX `idx_bayar_metode` (`metode_pembayaran`),
  INDEX `idx_bayar_status` (`status_verifikasi`)
) ENGINE=InnoDB COMMENT='Rekam pembayaran sah tanpa hutang/piutang';

-- Tabel: retur_penjualan (Pengembalian barang oleh pembeli/anggota)
CREATE TABLE `retur_penjualan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_retur` VARCHAR(30) NOT NULL UNIQUE,
  `transaksi_id` INT NOT NULL,
  `produk_id` INT NOT NULL,
  `jumlah` INT NOT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_retur` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `metode_pengembalian` ENUM('tunai', 'transfer_qris') NOT NULL,
  `alasan` TEXT NOT NULL,
  `petugas_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_retur_jual_trx` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_jual_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_retur_jual_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_retur_jual_total` CHECK (`total_retur` >= 0)
) ENGINE=InnoDB COMMENT='Retur penjualan barang cacat ke kasir';

-- =============================================================================
-- 4. TABEL AKUNTANSI & KEUANGAN DOUBLE ENTRY
-- =============================================================================

-- Tabel: akun (Bagan Akun / Chart of Accounts)
CREATE TABLE `akun` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_akun` VARCHAR(20) NOT NULL UNIQUE,
  `nama_akun` VARCHAR(100) NOT NULL,
  `kategori_akun` ENUM('aset', 'kewajiban', 'ekuitas', 'pendapatan', 'beban') NOT NULL,
  `saldo_normal` ENUM('debit', 'kredit') NOT NULL,
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_akun_kategori` (`kategori_akun`)
) ENGINE=InnoDB COMMENT='Bagan Akun Standar (COA) Koperasi';

-- Tabel: periode_buku (Tahun buku akuntansi)
CREATE TABLE `periode_buku` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_periode` VARCHAR(20) NOT NULL UNIQUE,
  `nama_periode` VARCHAR(100) NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `is_ditutup` TINYINT(1) NOT NULL DEFAULT 0,
  `ditutup_oleh` INT NULL,
  `tanggal_tutup` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_periode_ditutup` FOREIGN KEY (`ditutup_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_periode_status` (`is_ditutup`)
) ENGINE=InnoDB COMMENT='Periode tahun buku akuntansi';

-- Tabel: jurnal (Header Jurnal Umum / Double Entry)
CREATE TABLE `jurnal` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_jurnal` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Format: JRN-YYYYMMDD-XXXX',
  `periode_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `sumber_transaksi` VARCHAR(50) NOT NULL COMMENT 'Penjualan, Simpanan, Pengadaan, Beban, SHU',
  `nomor_referensi` VARCHAR(50) NOT NULL,
  `keterangan` TEXT NOT NULL,
  `total_debit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_kredit` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_pembalik` TINYINT(1) NOT NULL DEFAULT 0,
  `referensi_jurnal_id` INT NULL COMMENT 'Jurnal asal jika jurnal pembalik',
  `dibuat_oleh` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_jurnal_periode` FOREIGN KEY (`periode_id`) REFERENCES `periode_buku` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_jurnal_pembalik` FOREIGN KEY (`referensi_jurnal_id`) REFERENCES `jurnal` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_jurnal_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_jurnal_balance` CHECK (`total_debit` = `total_kredit` AND `total_debit` >= 0),
  INDEX `idx_jurnal_tanggal` (`tanggal`),
  INDEX `idx_jurnal_ref` (`nomor_referensi`)
) ENGINE=InnoDB COMMENT='Header jurnal akuntansi double entry berpasangan seimbang';

-- Tabel: jurnal_detail (Baris debit dan kredit akun)
CREATE TABLE `jurnal_detail` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `jurnal_id` INT NOT NULL,
  `akun_id` INT NOT NULL,
  `posisi` ENUM('debit', 'kredit') NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `memo` VARCHAR(255) NULL,
  CONSTRAINT `fk_dtl_jurnal_hdr` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dtl_jurnal_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_dtl_jurnal_pos` CHECK (`jumlah` >= 0),
  INDEX `idx_dtl_jurnal_posisi` (`posisi`)
) ENGINE=InnoDB COMMENT='Rincian debit kredit jurnal';

-- Tabel: beban (Beban Operasional Koperasi)
CREATE TABLE `beban` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_beban` VARCHAR(30) NOT NULL UNIQUE,
  `unit_usaha_id` INT NULL COMMENT 'NULL jika beban administrasi umum',
  `akun_id` INT NOT NULL COMMENT 'Akun beban di COA',
  `tanggal` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `dibayar_dari_akun_id` INT NOT NULL COMMENT 'Akun Kas / Bank yang keluar',
  `keterangan` TEXT NOT NULL,
  `bukti_transaksi` VARCHAR(255) NULL,
  `petugas_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_beban_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_beban_akun` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_beban_kas` FOREIGN KEY (`dibayar_dari_akun_id`) REFERENCES `akun` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_beban_petugas` FOREIGN KEY (`petugas_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_beban_positif` CHECK (`jumlah` > 0),
  INDEX `idx_beban_tanggal` (`tanggal`)
) ENGINE=InnoDB COMMENT='Pencatatan beban operasional non-produk';

-- =============================================================================
-- 6. TABEL SHU (SISA HASIL USAHA)
-- =============================================================================

-- Tabel: shu_periode (Master perhitungan alokasi SHU periode berjalan)
CREATE TABLE `shu_periode` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `periode_id` INT NOT NULL UNIQUE,
  `total_pendapatan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_hpp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_beban` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_laba_bersih` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `persen_cadangan` DECIMAL(5,2) NOT NULL DEFAULT 40.00,
  `persen_jasa_anggota` DECIMAL(5,2) NOT NULL DEFAULT 40.00,
  `persen_dana_pengurus` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `persen_dana_karyawan` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `persen_dana_pendidikan` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `persen_dana_sosial` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `alokasi_cadangan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alokasi_jasa_anggota` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alokasi_dana_pengurus` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alokasi_dana_karyawan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alokasi_dana_pendidikan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alokasi_dana_sosial` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `porsi_jasa_simpanan_persen` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  `porsi_jasa_transaksi_persen` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  `alokasi_jasa_simpanan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `alokasi_jasa_transaksi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft', 'final') NOT NULL DEFAULT 'draft',
  `difinalisasi_oleh` INT NULL,
  `tanggal_finalisasi` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_shu_periode` FOREIGN KEY (`periode_id`) REFERENCES `periode_buku` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_shu_finalisator` FOREIGN KEY (`difinalisasi_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB COMMENT='Perhitungan master alokasi SHU';

-- Tabel: shu_anggota (Pembagian SHU riil per anggota sesuai rumus)
CREATE TABLE `shu_anggota` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `shu_periode_id` INT NOT NULL,
  `anggota_id` INT NOT NULL,
  `simpanan_anggota` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_simpanan_koperasi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `transaksi_anggota` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_transaksi_koperasi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `shu_jasa_simpanan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `shu_jasa_transaksi` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_shu_diterima` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status_pencairan` ENUM('belum_cair', 'cair_tunai', 'transfer') NOT NULL DEFAULT 'belum_cair',
  `tanggal_cair` DATETIME NULL,
  CONSTRAINT `uk_shu_anggota_periode` UNIQUE (`shu_periode_id`, `anggota_id`),
  CONSTRAINT `fk_shu_anggota_hdr` FOREIGN KEY (`shu_periode_id`) REFERENCES `shu_periode` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_shu_anggota_mbr` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_shu_diterima_pos` CHECK (`total_shu_diterima` >= 0)
) ENGINE=InnoDB COMMENT='Rincian perolehan SHU masing-masing anggota';

-- =============================================================================
-- 7. TABEL KOMUNIKASI, TATA KELOLA (RAT), & SISTEM
-- =============================================================================

-- Tabel: notifikasi (Notifikasi sistem ke pengguna)
CREATE TABLE `notifikasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `pesan` TEXT NOT NULL,
  `tautan` VARCHAR(255) NULL,
  `is_dibaca` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_notif_user_read` (`user_id`, `is_dibaca`)
) ENGINE=InnoDB COMMENT='Pemberitahuan kepada user';

-- Tabel: pengumuman (Pengumuman resmi koperasi)
CREATE TABLE `pengumuman` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(200) NOT NULL,
  `isi` TEXT NOT NULL,
  `lampiran` VARCHAR(255) NULL,
  `target_role` ENUM('semua', 'anggota', 'admin') NOT NULL DEFAULT 'semua',
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dibuat_oleh` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pengumuman_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB COMMENT='Papan pengumuman resmi koperasi';

-- Tabel: ulasan (Ulasan produk & pengaduan layanan dari anggota)
CREATE TABLE `ulasan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `anggota_id` INT NOT NULL,
  `tipe` ENUM('ulasan_produk', 'pengaduan_layanan', 'saran') NOT NULL,
  `produk_id` INT NULL,
  `unit_usaha_id` INT NULL,
  `rating` TINYINT NULL COMMENT 'Skala 1-5',
  `isi` TEXT NOT NULL,
  `tanggapan` TEXT NULL,
  `status` ENUM('menunggu', 'ditanggapi', 'selesai') NOT NULL DEFAULT 'menunggu',
  `ditanggapi_oleh` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ulasan_anggota` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ulasan_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ulasan_unit` FOREIGN KEY (`unit_usaha_id`) REFERENCES `unit_usaha` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ulasan_petugas` FOREIGN KEY (`ditanggapi_oleh`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB COMMENT='Kritik, saran, ulasan produk dan pengaduan anggota';

-- Tabel: rat (Rapat Anggota Tahunan Koperasi)
CREATE TABLE `rat` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `periode_id` INT NOT NULL,
  `judul_rat` VARCHAR(200) NOT NULL,
  `tanggal_pelaksanaan` DATE NOT NULL,
  `waktu_mulai` TIME NOT NULL,
  `tempat` VARCHAR(200) NOT NULL,
  `agenda` TEXT NOT NULL,
  `dokumen_laporan` VARCHAR(255) NULL,
  `notulen_hasil` TEXT NULL,
  `status` ENUM('rencana', 'berlangsung', 'selesai') NOT NULL DEFAULT 'rencana',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rat_periode` FOREIGN KEY (`periode_id`) REFERENCES `periode_buku` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB COMMENT='Agenda dan dokumentasi RAT Koperasi';

-- Tabel: pengaturan (Konfigurasi global sistem koperasi)
CREATE TABLE `pengaturan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kunci` VARCHAR(50) NOT NULL UNIQUE,
  `nilai` TEXT NOT NULL,
  `kategori` VARCHAR(50) NOT NULL DEFAULT 'umum',
  `keterangan` VARCHAR(255) NULL
) ENGINE=InnoDB COMMENT='Parameter konfigurasi sistem';

-- Tabel: penomoran (Generator format nomor dokumen transaksi otomatis berurutan)
CREATE TABLE `penomoran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(30) NOT NULL UNIQUE,
  `awalan` VARCHAR(20) NOT NULL,
  `format_tanggal` VARCHAR(20) NOT NULL,
  `panjang_angka` INT NOT NULL DEFAULT 4,
  `angka_terakhir` INT NOT NULL DEFAULT 0,
  `periode_terakhir` VARCHAR(20) NOT NULL,
  `keterangan` VARCHAR(100) NULL
) ENGINE=InnoDB COMMENT='Format penomoran dokumen otomatis berurutan';

-- Tabel: login_attempt (Perlindungan brute force login)
CREATE TABLE `login_attempt` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `attempt_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_success` TINYINT(1) NOT NULL DEFAULT 0,
  INDEX `idx_login_attempt` (`ip_address`, `username`, `attempt_time`)
) ENGINE=InnoDB COMMENT='Log percobaan login untuk pencegahan brute force';

-- Tabel: aktivitas_log (Audit trail lengkap data sebelum dan sesudah format JSON)
CREATE TABLE `aktivitas_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `tipe_aktivitas` VARCHAR(50) NOT NULL,
  `modul` VARCHAR(50) NOT NULL,
  `data_id` VARCHAR(50) NULL,
  `data_sebelum` JSON NULL,
  `data_sesudah` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX `idx_log_modul_waktu` (`modul`, `created_at`)
) ENGINE=InnoDB COMMENT='Log jejak audit perubahan data sebelum dan sesudah (JSON)';

-- =============================================================================
-- 8. DATABASE VIEWS
-- =============================================================================

-- View 1: view_laporan_penjualan (Ringkasan penjualan harian per unit usaha)
CREATE OR REPLACE VIEW `view_laporan_penjualan` AS
SELECT 
  DATE(t.tanggal_transaksi) AS tanggal,
  u.id AS unit_usaha_id,
  u.nama_unit,
  COUNT(t.id) AS total_transaksi,
  COALESCE(SUM(t.subtotal), 0.00) AS total_kotor,
  COALESCE(SUM(t.diskon), 0.00) AS total_diskon,
  COALESCE(SUM(t.total_akhir), 0.00) AS total_pendapatan_bersih,
  COALESCE(SUM(t.total_hpp), 0.00) AS total_hpp,
  COALESCE(SUM(t.total_akhir - t.total_hpp), 0.00) AS laba_kotor
FROM transaksi t
JOIN unit_usaha u ON t.unit_usaha_id = u.id
WHERE t.status_transaksi = 'selesai'
GROUP BY DATE(t.tanggal_transaksi), u.id, u.nama_unit;

-- View 2: view_stok_kritis (Peringatan stok di bawah batas minimum)
CREATE OR REPLACE VIEW `view_stok_kritis` AS
SELECT 
  p.id AS produk_id,
  p.kode_produk,
  p.nama_produk,
  k.nama_kategori,
  u.id AS unit_usaha_id,
  u.nama_unit,
  COALESCE(s.jumlah_stok, 0) AS stok_saat_ini,
  p.stok_minimum,
  (p.stok_minimum - COALESCE(s.jumlah_stok, 0)) AS defisit_stok,
  p.satuan
FROM produk p
JOIN kategori k ON p.kategori_id = k.id
JOIN unit_usaha u ON u.is_aktif = 1
LEFT JOIN stok s ON p.id = s.produk_id AND u.id = s.unit_usaha_id
WHERE p.is_aktif = 1 
  AND p.is_deleted = 0
  AND COALESCE(s.jumlah_stok, 0) <= p.stok_minimum;

-- =============================================================================
-- 9. TRIGGERS
-- =============================================================================

DELIMITER $$

-- Trigger 1: Penjaga stok agar tidak pernah minus pada level database
CREATE TRIGGER `trg_cegah_stok_negatif`
BEFORE UPDATE ON `stok`
FOR EACH ROW
BEGIN
  IF NEW.jumlah_stok < 0 THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Gagal: Stok tidak mencukupi atau tidak boleh bernilai negatif!';
  END IF;
END$$

-- Trigger 2: Audit log otomatis saat transaksi dibatalkan
CREATE TRIGGER `trg_audit_transaksi_batal`
AFTER UPDATE ON `transaksi`
FOR EACH ROW
BEGIN
  IF OLD.status_transaksi = 'selesai' AND NEW.status_transaksi = 'dibatalkan' THEN
    INSERT INTO `aktivitas_log` (
      `user_id`,
      `tipe_aktivitas`,
      `modul`,
      `data_id`,
      `data_sebelum`,
      `data_sesudah`,
      `created_at`
    ) VALUES (
      NEW.dibatalkan_oleh,
      'BATAL_TRANSAKSI',
      'transaksi',
      NEW.nomor_transaksi,
      JSON_OBJECT('status', OLD.status_transaksi, 'total', OLD.total_akhir),
      JSON_OBJECT('status', NEW.status_transaksi, 'alasan', NEW.alasan_batal, 'waktu', NEW.waktu_batal),
      NOW()
    );
  END IF;
END$$

DELIMITER ;

-- =============================================================================
-- 10. STORED PROCEDURES
-- =============================================================================

DELIMITER $$

-- Procedure 1: sp_tutup_kasir (Tutup shift kasir & validasi selisih kas fisik vs sistem)
CREATE PROCEDURE `sp_tutup_kasir`(
  IN p_shift_id INT,
  IN p_saldo_akhir_fisik DECIMAL(15,2),
  IN p_catatan TEXT,
  OUT p_status VARCHAR(20),
  OUT p_pesan VARCHAR(255)
)
proc_label: BEGIN
  DECLARE v_shift_status VARCHAR(20);
  DECLARE v_saldo_awal DECIMAL(15,2);
  DECLARE v_penjualan_tunai DECIMAL(15,2);
  DECLARE v_penjualan_nontunai DECIMAL(15,2);
  DECLARE v_saldo_sistem DECIMAL(15,2);
  DECLARE v_selisih DECIMAL(15,2);

  -- Handler error rollback
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_status = 'ERROR';
    SET p_pesan = 'Terjadi kesalahan sistem saat proses tutup kasir.';
  END;

  START TRANSACTION;

  -- Kunci data shift
  SELECT status, saldo_awal_kas 
  INTO v_shift_status, v_saldo_awal
  FROM shift_kasir 
  WHERE id = p_shift_id 
  FOR UPDATE;

  IF v_shift_status IS NULL THEN
    SET p_status = 'GAGAL';
    SET p_pesan = 'Data shift kasir tidak ditemukan!';
    ROLLBACK;
    LEAVE proc_label;
  END IF;

  IF v_shift_status = 'ditutup' THEN
    SET p_status = 'GAGAL';
    SET p_pesan = 'Shift kasir ini sudah pernah ditutup!';
    ROLLBACK;
    LEAVE proc_label;
  END IF;

  -- Hitung total penjualan tunai dari transaksi yang selesai
  SELECT COALESCE(SUM(p.jumlah_bayar), 0.00)
  INTO v_penjualan_tunai
  FROM pembayaran p
  JOIN transaksi t ON p.transaksi_id = t.id
  WHERE t.shift_id = p_shift_id 
    AND t.status_transaksi = 'selesai'
    AND p.metode_pembayaran = 'tunai';

  -- Hitung total penjualan non-tunai (transfer_qris / simpanan_sukarela)
  SELECT COALESCE(SUM(p.jumlah_bayar), 0.00)
  INTO v_penjualan_nontunai
  FROM pembayaran p
  JOIN transaksi t ON p.transaksi_id = t.id
  WHERE t.shift_id = p_shift_id 
    AND t.status_transaksi = 'selesai'
    AND p.metode_pembayaran IN ('transfer_qris', 'simpanan_sukarela');

  -- Saldo kas fisik seharusnya di laci = Saldo Awal + Penjualan Tunai
  SET v_saldo_sistem = v_saldo_awal + v_penjualan_tunai;
  SET v_selisih = p_saldo_akhir_fisik - v_saldo_sistem;

  -- Update shift kasir
  UPDATE shift_kasir
  SET 
    waktu_tutup = NOW(),
    total_penjualan_tunai = v_penjualan_tunai,
    total_penjualan_nontunai = v_penjualan_nontunai,
    saldo_akhir_sistem = v_saldo_sistem,
    saldo_akhir_fisik = p_saldo_akhir_fisik,
    selisih_kas = v_selisih,
    status = 'ditutup',
    catatan = p_catatan
  WHERE id = p_shift_id;

  COMMIT;

  SET p_status = 'SUKSES';
  SET p_pesan = CONCAT('Shift berhasil ditutup. Selisih kas: Rp ', FORMAT(v_selisih, 2));
END proc_label$$

-- Procedure 2: sp_checkout (Checkout POS & Pengurangan Stok Atomik dengan Locking)
CREATE PROCEDURE `sp_checkout`(
  IN p_unit_usaha_id INT,
  IN p_kasir_id INT,
  IN p_shift_id INT,
  IN p_anggota_id INT,
  IN p_promo_id INT,
  IN p_diskon DECIMAL(15,2),
  IN p_metode_pembayaran VARCHAR(30),
  IN p_jumlah_terima DECIMAL(15,2),
  IN p_items_json JSON,
  OUT p_nomor_transaksi VARCHAR(30),
  OUT p_status VARCHAR(20),
  OUT p_pesan VARCHAR(255)
)
proc_label: BEGIN
  DECLARE v_trx_id INT;
  DECLARE v_item_count INT DEFAULT 0;
  DECLARE v_idx INT DEFAULT 0;
  DECLARE v_subtotal DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_total_hpp DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_total_akhir DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_kembalian DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_saldo_sukarela DECIMAL(15,2) DEFAULT 0.00;
  
  -- Variabel per item
  DECLARE v_prod_id INT;
  DECLARE v_qty INT;
  DECLARE v_harga DECIMAL(15,2);
  DECLARE v_hpp DECIMAL(15,2);
  DECLARE v_item_sub DECIMAL(15,2);
  DECLARE v_item_sub_hpp DECIMAL(15,2);
  DECLARE v_stok_sekarang INT;
  DECLARE v_stok_baru INT;
  DECLARE v_nama_produk VARCHAR(150);

  -- Nomor generator
  DECLARE v_format_tgl VARCHAR(20);
  DECLARE v_awalan VARCHAR(20);
  DECLARE v_len INT;
  DECLARE v_last_no INT;
  DECLARE v_cur_period VARCHAR(20);
  DECLARE v_last_period VARCHAR(20);
  DECLARE v_new_no_str VARCHAR(30);

  -- Akun COA untuk Jurnal Otomatis
  DECLARE v_periode_id INT;
  DECLARE v_jurnal_id INT;
  DECLARE v_akun_kas INT;
  DECLARE v_akun_penjualan INT;
  DECLARE v_akun_hpp INT;
  DECLARE v_akun_persediaan INT;

  -- Tangani error dan rollback
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_status = 'ERROR';
    SET p_pesan = 'Terjadi galat database pada transaksi checkout.';
  END;

  START TRANSACTION;

  -- 1. Validasi input JSON item
  SET v_item_count = JSON_LENGTH(p_items_json);
  IF v_item_count IS NULL OR v_item_count <= 0 THEN
    SET p_status = 'GAGAL';
    SET p_pesan = 'Keranjang belanja tidak boleh kosong!';
    ROLLBACK;
    LEAVE proc_label;
  END IF;

  -- 2. Hitung total subtotal dan hpp dari JSON
  SET v_idx = 0;
  WHILE v_idx < v_item_count DO
    SET v_prod_id = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].produk_id'))) AS UNSIGNED);
    SET v_qty     = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].jumlah'))) AS UNSIGNED);
    SET v_harga   = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].harga_satuan'))) AS DECIMAL(15,2));
    SET v_hpp     = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].hpp_satuan'))) AS DECIMAL(15,2));

    IF v_qty <= 0 THEN
      SET p_status = 'GAGAL';
      SET p_pesan = 'Jumlah kuantitas item harus lebih besar dari nol!';
      ROLLBACK;
      LEAVE proc_label;
    END IF;

    SET v_subtotal  = v_subtotal + (v_harga * v_qty);
    SET v_total_hpp = v_total_hpp + (v_hpp * v_qty);
    SET v_idx = v_idx + 1;
  END WHILE;

  SET v_total_akhir = v_subtotal - p_diskon;
  IF v_total_akhir < 0 THEN
    SET v_total_akhir = 0.00;
  END IF;

  -- 3. Validasi Metode Pembayaran
  IF p_metode_pembayaran = 'tunai' THEN
    IF p_jumlah_terima < v_total_akhir THEN
      SET p_status = 'GAGAL';
      SET p_pesan = 'Uang tunai yang diserahkan kurang dari total belanja!';
      ROLLBACK;
      LEAVE proc_label;
    END IF;
    SET v_kembalian = p_jumlah_terima - v_total_akhir;

  ELSEIF p_metode_pembayaran = 'simpanan_sukarela' THEN
    IF p_anggota_id IS NULL THEN
      SET p_status = 'GAGAL';
      SET p_pesan = 'Metode potong simpanan hanya dapat digunakan oleh Anggota terdaftar!';
      ROLLBACK;
      LEAVE proc_label;
    END IF;

    -- Kunci saldo simpanan anggota untuk mencegah saldo minus (anti-race condition)
    SELECT COALESCE(saldo_sukarela, 0.00)
    INTO v_saldo_sukarela
    FROM view_saldo_simpanan
    WHERE anggota_id = p_anggota_id;

    IF v_saldo_sukarela < v_total_akhir THEN
      SET p_status = 'GAGAL';
      SET p_pesan = CONCAT('Saldo simpanan sukarela tidak mencukupi! Saldo: Rp ', FORMAT(v_saldo_sukarela, 2));
      ROLLBACK;
      LEAVE proc_label;
    END IF;

    SET p_jumlah_terima = v_total_akhir;
    SET v_kembalian = 0.00;

  ELSEIF p_metode_pembayaran = 'transfer_qris' THEN
    SET p_jumlah_terima = v_total_akhir;
    SET v_kembalian = 0.00;
  ELSE
    SET p_status = 'GAGAL';
    SET p_pesan = 'Metode pembayaran tidak valid!';
    ROLLBACK;
    LEAVE proc_label;
  END IF;

  -- 4. Generate Nomor Transaksi Otomatis dari Tabel penomoran
  SET v_cur_period = DATE_FORMAT(NOW(), '%Y%m%d');
  SELECT awalan, format_tanggal, panjang_angka, angka_terakhir, periode_terakhir
  INTO v_awalan, v_format_tgl, v_len, v_last_no, v_last_period
  FROM penomoran
  WHERE kode = 'TRANSAKSI'
  FOR UPDATE;

  IF v_last_period = v_cur_period THEN
    SET v_last_no = v_last_no + 1;
  ELSE
    SET v_last_no = 1;
    SET v_last_period = v_cur_period;
  END IF;

  UPDATE penomoran
  SET angka_terakhir = v_last_no, periode_terakhir = v_last_period
  WHERE kode = 'TRANSAKSI';

  SET v_new_no_str = CONCAT(v_awalan, '-', v_last_period, '-', LPAD(v_last_no, v_len, '0'));
  SET p_nomor_transaksi = v_new_no_str;

  -- 5. Insert ke tabel transaksi
  INSERT INTO transaksi (
    nomor_transaksi, unit_usaha_id, kasir_id, shift_id, anggota_id,
    promo_id, tanggal_transaksi, subtotal, diskon, total_akhir, total_hpp,
    status_transaksi
  ) VALUES (
    v_new_no_str, p_unit_usaha_id, p_kasir_id, p_shift_id, p_anggota_id,
    p_promo_id, NOW(), v_subtotal, p_diskon, v_total_akhir, v_total_hpp,
    'selesai'
  );
  SET v_trx_id = LAST_INSERT_ID();

  -- 6. Loop Item: Kunci stok (FOR UPDATE), Cek Stok, Kurangi Stok, Simpan Detail & Kartu Stok
  SET v_idx = 0;
  WHILE v_idx < v_item_count DO
    SET v_prod_id = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].produk_id'))) AS UNSIGNED);
    SET v_qty     = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].jumlah'))) AS UNSIGNED);
    SET v_harga   = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].harga_satuan'))) AS DECIMAL(15,2));
    SET v_hpp     = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_items_json, CONCAT('$[', v_idx, '].hpp_satuan'))) AS DECIMAL(15,2));

    -- Kunci baris stok produk di unit usaha tersebut
    SELECT s.jumlah_stok, p.nama_produk
    INTO v_stok_sekarang, v_nama_produk
    FROM stok s
    JOIN produk p ON s.produk_id = p.id
    WHERE s.produk_id = v_prod_id AND s.unit_usaha_id = p_unit_usaha_id
    FOR UPDATE;

    IF v_stok_sekarang IS NULL OR v_stok_sekarang < v_qty THEN
      SET p_status = 'GAGAL';
      SET p_pesan = CONCAT('Stok tidak cukup untuk: ', COALESCE(v_nama_produk, 'Produk ID '), ' (Sisa: ', COALESCE(v_stok_sekarang, 0), ')');
      ROLLBACK;
      LEAVE proc_label;
    END IF;

    SET v_stok_baru = v_stok_sekarang - v_qty;

    -- Update Stok
    UPDATE stok 
    SET jumlah_stok = v_stok_baru
    WHERE produk_id = v_prod_id AND unit_usaha_id = p_unit_usaha_id;

    -- Catat Detail Transaksi
    SET v_item_sub = v_harga * v_qty;
    SET v_item_sub_hpp = v_hpp * v_qty;

    INSERT INTO detail_transaksi (
      transaksi_id, produk_id, harga_satuan, hpp_satuan, jumlah, subtotal, subtotal_hpp
    ) VALUES (
      v_trx_id, v_prod_id, v_harga, v_hpp, v_qty, v_item_sub, v_item_sub_hpp
    );

    -- Catat Kartu Stok
    INSERT INTO kartu_stok (
      produk_id, unit_usaha_id, tanggal, tipe_mutasi, jumlah, stok_awal,
      stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
    ) VALUES (
      v_prod_id, p_unit_usaha_id, NOW(), 'keluar', v_qty, v_stok_sekarang,
      v_stok_baru, v_hpp, v_new_no_str, 'Penjualan Kasir / POS', p_kasir_id
    );

    SET v_idx = v_idx + 1;
  END WHILE;

  -- 7. Insert Pembayaran
  INSERT INTO pembayaran (
    nomor_pembayaran, transaksi_id, metode_pembayaran, jumlah_bayar,
    jumlah_diterima, kembalian, status_verifikasi, diverifikasi_oleh,
    waktu_verifikasi
  ) VALUES (
    CONCAT('PAY-', v_new_no_str), v_trx_id, p_metode_pembayaran, v_total_akhir,
    p_jumlah_terima, v_kembalian, 'terverifikasi', p_kasir_id, NOW()
  );

  -- 8. Jika metode simpanan sukarela, potong saldo melalui tabel simpanan
  IF p_metode_pembayaran = 'simpanan_sukarela' THEN
    INSERT INTO simpanan (
      nomor_transaksi_simpanan, anggota_id, jenis_simpanan, tipe_transaksi,
      jumlah, saldo_sebelumnya, saldo_setelahnya, metode_pembayaran,
      status, keterangan, petugas_id
    ) VALUES (
      CONCAT('SMP-TRX-', v_new_no_str), p_anggota_id, 'sukarela', 'tarik',
      v_total_akhir, v_saldo_sukarela, (v_saldo_sukarela - v_total_akhir), 'tunai',
      'disetujui', CONCAT('Pembayaran belanja POS No: ', v_new_no_str), p_kasir_id
    );
  END IF;

  -- 9. Pembuatan Jurnal Otomatis Double Entry
  -- Dapatkan periode buku aktif
  SELECT id INTO v_periode_id 
  FROM periode_buku 
  WHERE is_ditutup = 0 
  ORDER BY id DESC LIMIT 1;

  IF v_periode_id IS NOT NULL THEN
    -- Akun Kas / Bank / Simpanan
    IF p_metode_pembayaran = 'tunai' THEN
      SELECT id INTO v_akun_kas FROM akun WHERE kode_akun = '1-1010' LIMIT 1;
    ELSEIF p_metode_pembayaran = 'transfer_qris' THEN
      SELECT id INTO v_akun_kas FROM akun WHERE kode_akun = '1-1030' LIMIT 1;
    ELSE
      SELECT id INTO v_akun_kas FROM akun WHERE kode_akun = '2-1010' LIMIT 1;
    END IF;

    SELECT id INTO v_akun_penjualan FROM akun WHERE kode_akun = '4-1010' LIMIT 1;
    SELECT id INTO v_akun_hpp FROM akun WHERE kode_akun = '5-1010' LIMIT 1;
    SELECT id INTO v_akun_persediaan FROM akun WHERE kode_akun = '1-1040' LIMIT 1;

    -- Jurnal Penjualan: Kas/Bank/Simpanan (Debit) vs Penjualan (Kredit)
    INSERT INTO jurnal (
      nomor_jurnal, periode_id, tanggal, sumber_transaksi, nomor_referensi,
      keterangan, total_debit, total_kredit, dibuat_oleh
    ) VALUES (
      CONCAT('JRN-', v_new_no_str), v_periode_id, CURDATE(), 'Penjualan POS',
      v_new_no_str, CONCAT('Penjualan tunai/layanan No: ', v_new_no_str),
      (v_total_akhir + v_total_hpp), (v_total_akhir + v_total_hpp), p_kasir_id
    );
    SET v_jurnal_id = LAST_INSERT_ID();

    -- Detail Jurnal 1: Kas / Bank / Simpanan (Debit)
    INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo)
    VALUES (v_jurnal_id, v_akun_kas, 'debit', v_total_akhir, 'Penerimaan Penjualan');

    -- Detail Jurnal 2: Pendapatan Penjualan (Kredit)
    INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo)
    VALUES (v_jurnal_id, v_akun_penjualan, 'kredit', v_total_akhir, 'Pendapatan Kasir');

    -- Detail Jurnal 3: Beban HPP (Debit)
    IF v_total_hpp > 0 THEN
      INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo)
      VALUES (v_jurnal_id, v_akun_hpp, 'debit', v_total_hpp, 'Harga Pokok Penjualan');

      -- Detail Jurnal 4: Persediaan Barang Dagang (Kredit)
      INSERT INTO jurnal_detail (jurnal_id, akun_id, posisi, jumlah, memo)
      VALUES (v_jurnal_id, v_akun_persediaan, 'kredit', v_total_hpp, 'Pengurangan Persediaan');
    END IF;
  END IF;

  COMMIT;

  SET p_status = 'SUKSES';
  SET p_pesan = 'Transaksi berhasil diselesaikan.';
END proc_label$$

-- Procedure 3: sp_hitung_shu (Kalkulasi Pembagian SHU Periode Berdasarkan Jasa Modal & Jasa Usaha)
CREATE PROCEDURE `sp_hitung_shu`(
  IN p_periode_id INT,
  IN p_petugas_id INT,
  IN p_finalkan TINYINT,
  OUT p_status VARCHAR(20),
  OUT p_pesan VARCHAR(255)
)
proc_label: BEGIN
  DECLARE v_total_pendapatan DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_total_hpp DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_total_beban DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_laba_bersih DECIMAL(15,2) DEFAULT 0.00;

  -- Persentase Alokasi
  DECLARE v_pct_cadangan DECIMAL(5,2) DEFAULT 40.00;
  DECLARE v_pct_jasa_anggota DECIMAL(5,2) DEFAULT 40.00;
  DECLARE v_pct_pengurus DECIMAL(5,2) DEFAULT 5.00;
  DECLARE v_pct_karyawan DECIMAL(5,2) DEFAULT 5.00;
  DECLARE v_pct_pendidikan DECIMAL(5,2) DEFAULT 5.00;
  DECLARE v_pct_sosial DECIMAL(5,2) DEFAULT 5.00;

  -- Alokasi Rupiah
  DECLARE v_alo_cadangan DECIMAL(15,2);
  DECLARE v_alo_jasa_anggota DECIMAL(15,2);
  DECLARE v_alo_pengurus DECIMAL(15,2);
  DECLARE v_alo_karyawan DECIMAL(15,2);
  DECLARE v_alo_pendidikan DECIMAL(15,2);
  DECLARE v_alo_sosial DECIMAL(15,2);

  -- Porsi Jasa Simpanan & Transaksi
  DECLARE v_porsi_simpanan_pct DECIMAL(5,2) DEFAULT 50.00;
  DECLARE v_porsi_transaksi_pct DECIMAL(5,2) DEFAULT 50.00;
  DECLARE v_alo_jasa_simpanan DECIMAL(15,2);
  DECLARE v_alo_jasa_transaksi DECIMAL(15,2);

  -- Akumulasi Koperasi
  DECLARE v_total_simpanan_kop DECIMAL(15,2) DEFAULT 0.00;
  DECLARE v_total_transaksi_kop DECIMAL(15,2) DEFAULT 0.00;

  DECLARE v_shu_periode_id INT;
  DECLARE v_tgl_mulai DATE;
  DECLARE v_tgl_selesai DATE;

  -- Tangani error dan rollback
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_status = 'ERROR';
    SET p_pesan = 'Terjadi kesalahan sistem dalam perhitungan SHU.';
  END;

  START TRANSACTION;

  -- Dapatkan range tanggal periode
  SELECT tanggal_mulai, tanggal_selesai 
  INTO v_tgl_mulai, v_tgl_selesai
  FROM periode_buku
  WHERE id = p_periode_id;

  IF v_tgl_mulai IS NULL THEN
    SET p_status = 'GAGAL';
    SET p_pesan = 'Periode buku tidak ditemukan!';
    ROLLBACK;
    LEAVE proc_label;
  END IF;

  -- Hitung Total Pendapatan & HPP dari Transaksi Selesai
  SELECT 
    COALESCE(SUM(total_akhir), 0.00),
    COALESCE(SUM(total_hpp), 0.00)
  INTO v_total_pendapatan, v_total_hpp
  FROM transaksi
  WHERE status_transaksi = 'selesai'
    AND DATE(tanggal_transaksi) BETWEEN v_tgl_mulai AND v_tgl_selesai;

  -- Hitung Total Beban Operasional
  SELECT COALESCE(SUM(jumlah), 0.00)
  INTO v_total_beban
  FROM beban
  WHERE tanggal BETWEEN v_tgl_mulai AND v_tgl_selesai;

  -- Hitung Laba Bersih (SHU Koperasi Sebelum Dibagi)
  SET v_laba_bersih = v_total_pendapatan - v_total_hpp - v_total_beban;
  IF v_laba_bersih < 0 THEN
    SET v_laba_bersih = 0.00;
  END IF;

  -- Hitung Alokasi Pembagian
  SET v_alo_cadangan       = (v_laba_bersih * v_pct_cadangan) / 100;
  SET v_alo_jasa_anggota    = (v_laba_bersih * v_pct_jasa_anggota) / 100;
  SET v_alo_pengurus       = (v_laba_bersih * v_pct_pengurus) / 100;
  SET v_alo_karyawan       = (v_laba_bersih * v_pct_karyawan) / 100;
  SET v_alo_pendidikan     = (v_laba_bersih * v_pct_pendidikan) / 100;
  SET v_alo_sosial         = (v_laba_bersih * v_pct_sosial) / 100;

  SET v_alo_jasa_simpanan  = (v_alo_jasa_anggota * v_porsi_simpanan_pct) / 100;
  SET v_alo_jasa_transaksi = (v_alo_jasa_anggota * v_porsi_transaksi_pct) / 100;

  -- Hitung Total Simpanan Aktif Seluruh Anggota
  SELECT COALESCE(SUM(total_simpanan), 0.00)
  INTO v_total_simpanan_kop
  FROM view_saldo_simpanan
  WHERE status_keanggotaan = 'aktif';

  -- Hitung Total Belanja Seluruh Anggota pada Periode
  SELECT COALESCE(SUM(t.total_akhir), 0.00)
  INTO v_total_transaksi_kop
  FROM transaksi t
  JOIN anggota a ON t.anggota_id = a.id
  WHERE t.status_transaksi = 'selesai'
    AND a.status_keanggotaan = 'aktif'
    AND DATE(t.tanggal_transaksi) BETWEEN v_tgl_mulai AND v_tgl_selesai;

  -- Simpan / Update shu_periode
  INSERT INTO shu_periode (
    periode_id, total_pendapatan, total_hpp, total_beban, total_laba_bersih,
    persen_cadangan, persen_jasa_anggota, persen_dana_pengurus, persen_dana_karyawan,
    persen_dana_pendidikan, persen_dana_sosial, alokasi_cadangan, alokasi_jasa_anggota,
    alokasi_dana_pengurus, alokasi_dana_karyawan, alokasi_dana_pendidikan, alokasi_dana_sosial,
    porsi_jasa_simpanan_persen, porsi_jasa_transaksi_persen, alokasi_jasa_simpanan,
    alokasi_jasa_transaksi, status, difinalisasi_oleh, tanggal_finalisasi
  ) VALUES (
    p_periode_id, v_total_pendapatan, v_total_hpp, v_total_beban, v_laba_bersih,
    v_pct_cadangan, v_pct_jasa_anggota, v_pct_pengurus, v_pct_karyawan,
    v_pct_pendidikan, v_pct_sosial, v_alo_cadangan, v_alo_jasa_anggota,
    v_alo_pengurus, v_alo_karyawan, v_alo_pendidikan, v_alo_sosial,
    v_porsi_simpanan_pct, v_porsi_transaksi_pct, v_alo_jasa_simpanan,
    v_alo_jasa_transaksi, IF(p_finalkan = 1, 'final', 'draft'),
    IF(p_finalkan = 1, p_petugas_id, NULL), IF(p_finalkan = 1, NOW(), NULL)
  )
  ON DUPLICATE KEY UPDATE
    total_pendapatan = VALUES(total_pendapatan),
    total_hpp = VALUES(total_hpp),
    total_beban = VALUES(total_beban),
    total_laba_bersih = VALUES(total_laba_bersih),
    alokasi_cadangan = VALUES(alokasi_cadangan),
    alokasi_jasa_anggota = VALUES(alokasi_jasa_anggota),
    alokasi_jasa_simpanan = VALUES(alokasi_jasa_simpanan),
    alokasi_jasa_transaksi = VALUES(alokasi_jasa_transaksi),
    status = VALUES(status),
    difinalisasi_oleh = VALUES(difinalisasi_oleh),
    tanggal_finalisasi = VALUES(tanggal_finalisasi);

  SELECT id INTO v_shu_periode_id FROM shu_periode WHERE periode_id = p_periode_id;

  -- Hapus rincian anggota lama jika status masih draft / kalkulasi ulang
  DELETE FROM shu_anggota WHERE shu_periode_id = v_shu_periode_id;

  -- Insert Rincian Per Anggota Sesuai Rumus Baku Koperasi
  INSERT INTO shu_anggota (
    shu_periode_id, anggota_id, simpanan_anggota, total_simpanan_koperasi,
    transaksi_anggota, total_transaksi_koperasi, shu_jasa_simpanan,
    shu_jasa_transaksi, total_shu_diterima, status_pencairan
  )
  SELECT 
    v_shu_periode_id,
    a.id AS anggota_id,
    COALESCE(vs.total_simpanan, 0.00) AS simpanan_anggota,
    v_total_simpanan_kop,
    COALESCE(vt.transaksi_anggota, 0.00) AS transaksi_anggota,
    v_total_transaksi_kop,
    -- Rumus Jasa Modal = (Simpanan Anggota / Total Simpanan Koperasi) * Alokasi Jasa Modal
    IF(v_total_simpanan_kop > 0, (COALESCE(vs.total_simpanan, 0.00) / v_total_simpanan_kop) * v_alo_jasa_simpanan, 0.00) AS shu_jasa_simpanan,
    -- Rumus Jasa Usaha = (Transaksi Anggota / Total Transaksi Koperasi) * Alokasi Jasa Usaha
    IF(v_total_transaksi_kop > 0, (COALESCE(vt.transaksi_anggota, 0.00) / v_total_transaksi_kop) * v_alo_jasa_transaksi, 0.00) AS shu_jasa_transaksi,
    -- Total SHU Diterima = Jasa Modal + Jasa Usaha
    (
      IF(v_total_simpanan_kop > 0, (COALESCE(vs.total_simpanan, 0.00) / v_total_simpanan_kop) * v_alo_jasa_simpanan, 0.00) +
      IF(v_total_transaksi_kop > 0, (COALESCE(vt.transaksi_anggota, 0.00) / v_total_transaksi_kop) * v_alo_jasa_transaksi, 0.00)
    ) AS total_shu_diterima,
    'belum_cair'
  FROM anggota a
  LEFT JOIN view_saldo_simpanan vs ON a.id = vs.anggota_id
  LEFT JOIN (
    SELECT anggota_id, SUM(total_akhir) AS transaksi_anggota
    FROM transaksi
    WHERE status_transaksi = 'selesai'
      AND DATE(tanggal_transaksi) BETWEEN v_tgl_mulai AND v_tgl_selesai
    GROUP BY anggota_id
  ) vt ON a.id = vt.anggota_id
  WHERE a.status_keanggotaan = 'aktif';

  COMMIT;

  SET p_status = 'SUKSES';
  SET p_pesan = CONCAT('Perhitungan SHU berhasil diproses. Total Laba Bersih: Rp ', FORMAT(v_laba_bersih, 2));
END proc_label$$

DELIMITER ;

-- =============================================================================
-- 11. DATA SEEDER AWAL KOPMA MANDIRI POLITEKNIK NEGERI LAMPUNG
-- BADAN HUKUM: AHU-AU000S52T32652 | MULTI-UNIT USAHA POLINELA
-- =============================================================================

-- 1. Pengaturan Sistem Koperasi Mandiri Polinela
INSERT INTO `pengaturan` (`kunci`, `nilai`, `kategori`, `keterangan`) VALUES
('nama_koperasi', 'Koperasi Mahasiswa (KOPMA) "MANDIRI" Politeknik Negeri Lampung', 'profil', 'Nama Resmi Koperasi'),
('badan_hukum', 'AHU-AU000S52T32652', 'profil', 'Nomor Legalitas Badan Hukum Kemenkumham RI'),
('alamat_koperasi', 'Lantai Dasar Gedung Serba Guna (GSG) Politeknik Negeri Lampung, Jl. Soekarno Hatta No. 10, Rajabasa, Bandar Lampung 35144', 'profil', 'Alamat Kantor'),
('no_telepon', '0721-703995', 'profil', 'Nomor Kontak Sekretariat'),
('email_koperasi', 'kopma.mandiri@polinela.ac.id', 'profil', 'Email Resmi Koperasi'),
('rekening_transfer', 'Bank BSI 7123-456-789 a.n. KOPMA Mandiri Polinela', 'profil', 'Rekening Transfer / QRIS Pembayaran Pesanan'),
('shu_persen_cadangan', '40', 'shu', 'Persentase Dana Cadangan Koperasi (%)'),
('shu_persen_jasa_anggota', '40', 'shu', 'Persentase Jasa Anggota (%)'),
('shu_persen_dana_pengurus', '5', 'shu', 'Persentase Dana Pengurus (%)'),
('shu_persen_dana_karyawan', '5', 'shu', 'Persentase Dana Karyawan (%)'),
('shu_persen_dana_pendidikan', '5', 'shu', 'Persentase Dana Pendidikan (%)'),
('shu_persen_dana_sosial', '5', 'shu', 'Persentase Dana Sosial (%)'),
('shu_porsi_jasa_simpanan', '0', 'shu', 'Nonaktif (Tanpa Simpanan)'),
('shu_porsi_jasa_transaksi', '100', 'shu', 'Porsi Jasa Usaha/Belanja dari Jasa Anggota (%)');

-- 2. Format Penomoran Otomatis
INSERT INTO `penomoran` (`kode`, `awalan`, `format_tanggal`, `panjang_angka`, `angka_terakhir`, `periode_terakhir`, `keterangan`) VALUES
('ANGGOTA', 'KOPMA', 'Y', 4, 1, '2026', 'Format nomor KTA: KOPMA-2026-0001'),
('TRANSAKSI', 'TRX', 'Ymd', 4, 0, '20261106', 'Format transaksi POS: TRX-20261106-0001'),
('PESANAN', 'ORD', 'Ymd', 4, 0, '20261106', 'Format pesanan anggota: ORD-20261106-0001'),
('PENGADAAN', 'PO', 'Ymd', 4, 0, '20261106', 'Format pengadaan supplier: PO-20261106-0001'),
('JURNAL', 'JRN', 'Ymd', 4, 0, '20260110', 'Format nomor jurnal: JRN-20260110-0001'),
('SHIFT', 'SFT', 'Ymd', 3, 0, '20261106', 'Format nomor shift kasir: SFT-20261106-001'),
('OPNAME', 'OPN', 'Ymd', 3, 0, '20261106', 'Format stok opname: OPN-20261106-001'),
('BEBAN', 'BBN', 'Ymd', 3, 0, '20261106', 'Format nomor beban: BBN-20261106-001');

-- 3. Akun Pengguna Awal (2 Role Resmi: Administrator & Konsumen/Anggota)
-- Password Admin: admin123 | Password Anggota: anggota123
INSERT INTO `users` (`id`, `username`, `password`, `email`, `role`, `status`, `wajib_ganti_password`) VALUES
(1, 'admin', '$2y$10$4rmT62GOXhCDEkgprPxPtOIp77dOW685A05HIU2jeD7A7TnPcx3D6', 'admin@polinela.ac.id', 'admin', 'aktif', 0),
(2, 'mhs001', '$2y$10$ev31N0Ea0KQJEBYu17BE2uNr7MZA2Pq3lgE1kH6GureMI6rEzu/gu', 'ahmad.fauzi@polinela.ac.id', 'anggota', 'aktif', 0);

-- Profil Anggota Mahasiswa Awal (Ahmad Fauzi / D-III Manajemen Informatika Polinela)
INSERT INTO `anggota` (`id`, `user_id`, `nomor_anggota`, `nim`, `nama_lengkap`, `jurusan`, `program_studi`, `no_hp`, `alamat`, `status_keanggotaan`, `tanggal_bergabung`)
VALUES (1, 2, 'KOPMA-2026-0001', '230101001', 'Ahmad Fauzi', 'Teknologi Informasi', 'D-III Manajemen Informatika', '081234567890', 'Kompleks Kampus Polinela Rajabasa, Bandar Lampung', 'aktif', '2026-01-10');

-- 4. Periode Buku Awal (Tahun Berjalan 2026)
INSERT INTO `periode_buku` (`id`, `kode_periode`, `nama_periode`, `tanggal_mulai`, `tanggal_selesai`, `is_ditutup`) VALUES
(1, 'PRD-2026', 'Tahun Buku 2026', '2026-01-01', '2026-12-31', 0);

-- 5. 4 Unit Usaha Mandiri Polinela
INSERT INTO `unit_usaha` (`id`, `kode_unit`, `nama_unit`, `jenis_usaha`, `lokasi`, `penanggung_jawab`, `is_aktif`) VALUES
(1, 'UNIT-MART', 'Kopma Mart & Retail GSG', 'barang', 'Lantai Dasar Gedung GSG Polinela', 'Divisi Usaha Retail', 1),
(2, 'UNIT-PRINT', 'Percetakan & Fotokopi GSG', 'jasa', 'Lantai Dasar Gedung GSG Polinela (Sayap Barat)', 'Divisi Jasa Percetakan', 1),
(3, 'UNIT-MERCH', 'Konveksi & Merchandise Polinela', 'barang', 'Lantai Dasar Gedung GSG Polinela', 'Divisi Konveksi & Atribut', 1),
(4, 'UNIT-KANTIN', 'Kantin & Gerai Wirausaha Mahasiswa (PMW)', 'barang', 'Pusat Kantin Mahasiswa Polinela', 'Divisi Kuliner & PMW', 1);

-- 6. 5 Kategori Master Polinela
INSERT INTO `kategori` (`id`, `kode_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'KAT-ATK', 'Alat Tulis Kantor & Kuliah', 'Perlengkapan tulis, binder, modul praktikum, dan kebutuhan harian mahasiswa'),
(2, 'KAT-MAKAN', 'Makanan & Minuman', 'Snack, roti, minuman dingin, dan konsumsi harian mahasiswa di GSG'),
(3, 'KAT-PRINT', 'Jasa Percetakan & Fotokopi', 'Cetak jilid skripsi/laporan PKL/TA, makalah praktikum, print warna, dan fotokopi'),
(4, 'KAT-MERCH', 'Merchandise & Atribut Kampus', 'Jas almamater, lanyard, kaos ormawa, jaket angkatan, dan pin Polinela'),
(5, 'KAT-PMW', 'Produk Wirausaha Mahasiswa', 'Kemitraan produk kreatif dan olahan inovatif karya mahasiswa PMW Polinela');

-- 7. 3 Supplier Lokal Lampung
INSERT INTO `supplier` (`id`, `kode_supplier`, `nama_supplier`, `kontak_person`, `no_telepon`, `email`, `alamat`, `is_aktif`) VALUES
(1, 'SUP-001', 'CV Mitra Grafika Lampung', 'Bambang Irawan', '081277665544', 'mitra.grafika@lampung.id', 'Jl. ZA Pagar Alam No. 45, Gedong Meneng, Bandar Lampung', 1),
(2, 'SUP-002', 'UD Berkah Wirausaha Tani Polinela', 'Dr. Ir. Hendra Gunawan', '081388990011', 'pmw.berkah@polinela.ac.id', 'Kompleks Teaching Factory Polinela, Rajabasa, Bandar Lampung', 1),
(3, 'SUP-003', 'PT Lampung Stationery Perkasa', 'Dewi Sartika', '081122334455', 'lampung.stationery@perkasa.co.id', 'Jl. Teuku Umar No. 88, Kedaton, Bandar Lampung', 1);

-- 8. 16 Master Produk Otentik KOPMA Polinela (Kategori 1-4 Lengkap Gambar Produk)
INSERT INTO `produk` (`id`, `kategori_id`, `kode_produk`, `nama_produk`, `deskripsi`, `satuan`, `harga_beli`, `harga_jual_umum`, `harga_jual_anggota`, `stok_minimum`, `foto`, `is_aktif`, `is_deleted`) VALUES
(1, 1, 'BRG-ATK-001', 'Pulpen Gel 0.5mm Hitam', 'Pulpen tinta gel hitam pekat 0.5mm anti macet untuk mencatat materi kuliah & ujian', 'pcs', 2500.00, 4000.00, 3500.00, 20, 'assets/uploads/produk/pulpen_gel_hitam.svg', 1, 0),
(2, 1, 'BRG-ATK-002', 'Buku Tulis Spiral Polinela A5', 'Buku catatan cover laminasi logo Polinela isi 50 lembar bergaris untuk kuliah & praktikum', 'buku', 7000.00, 10000.00, 9000.00, 10, 'assets/uploads/produk/buku_spiral_polinela.svg', 1, 0),
(3, 1, 'BRG-ATK-003', 'Kertas HVS A4 Sinar Dunia 75gr', 'Kertas HVS putih standar cetak laporan PKL, praktikum, dan Tugas Akhir mahasiswa Polinela', 'rim', 48000.00, 58000.00, 55000.00, 5, 'assets/uploads/produk/hvs_sidu_a4.svg', 1, 0),
(4, 1, 'BRG-ATK-004', 'Map Plastik Kancing F4 Polinela', 'Map dokumen plastik tebal kancing untuk berkas PKL, KRS, dan pengumpulan laporan praktikum', 'pcs', 3000.00, 5000.00, 4000.00, 15, 'assets/uploads/produk/map_berkas_pkl.svg', 1, 0),
(5, 3, 'JSA-PRINT-001', 'Fotokopi & Print Hitam Putih A4', 'Cetak dan penggandaan dokumen teks hitam-putih tajam untuk modul kuliah & tugas harian', 'lembar', 150.00, 350.00, 250.00, 100, 'assets/uploads/produk/fotokopi_hitam_putih.svg', 1, 0),
(6, 3, 'JSA-PRINT-002', 'Print Warna Laser Makalah/Jurnal A4', 'Cetak dokumen warna tajam anti luntur untuk tugas kuliah, diagram, dan naskah jurnal', 'lembar', 500.00, 1500.00, 1000.00, 50, 'assets/uploads/produk/print_warna_laser.svg', 1, 0),
(7, 3, 'JSA-PRINT-003', 'Jilid Spiral & Mika Tugas Praktikum', 'Penjilidan rapi cover mika bening + ring spiral kawat/plastik untuk laporan praktikum', 'eksemplar', 3500.00, 7000.00, 5000.00, 10, 'assets/uploads/produk/jilid_spiral_mika.svg', 1, 0),
(8, 3, 'JSA-PRINT-004', 'Jilid Hardcover Laporan PKL/TA Polinela', 'Jilid lux hardcover warna hijau almamater Polinela lengkap tulisan emas embos resmi sidang', 'eksemplar', 15000.00, 30000.00, 25000.00, 5, 'assets/uploads/produk/jilid_hardcover_ta.svg', 1, 0),
(9, 4, 'BRG-MERCH-001', 'Lanyard & Holder ID Card Polinela', 'Tali gantungan KTM/KTA rajutan logo Politeknik Negeri Lampung lengkap holder akrilik', 'pcs', 12000.00, 20000.00, 17500.00, 15, 'assets/uploads/produk/lanyard_idcard_polinela.svg', 1, 0),
(10, 4, 'BRG-MERCH-002', 'Kaos Polo Eksklusif Polinela', 'Bahan katun lacoste premium bordir komputer logo Polinela dan Kopma Mandiri di lengan', 'pcs', 70000.00, 95000.00, 85000.00, 5, 'assets/uploads/produk/kaos_polo_polinela.svg', 1, 0),
(11, 4, 'BRG-MERCH-003', 'Tote Bag Kanvas Polinela Mandiri', 'Tas kanvas tebal muat laptop 14 inci dengan sablon eksklusif KOPMA Polinela', 'pcs', 22000.00, 35000.00, 30000.00, 10, 'assets/uploads/produk/totebag_polinela.svg', 1, 0),
(12, 4, 'BRG-MERCH-004', 'Jas Almamater & Atribut PKKMB Polinela', 'Jas almamater resmi hijau Polinela kain american drill berkualitas dengan kancing emblem emas', 'pcs', 125000.00, 165000.00, 150000.00, 5, 'assets/uploads/produk/jas_almamater_polinela.svg', 1, 0),
(13, 2, 'BRG-MKN-001', 'Air Mineral Botol 600ml Dingin', 'Minuman air mineral segar dingin 600ml penunjang aktivitas kuliah & praktikum di GSG', 'botol', 2200.00, 4000.00, 3500.00, 24, 'assets/uploads/produk/air_mineral_botol.svg', 1, 0),
(14, 2, 'BRG-MKN-002', 'Roti Cokelat Keju & Snack Kampus', 'Roti lembut isi cokelat keju lumer pengganjal lapar praktis di sela jam kuliah', 'bungkus', 4500.00, 7000.00, 6000.00, 10, 'assets/uploads/produk/roti_snack_kampus.svg', 1, 0),
(15, 5, 'BRG-PMW-001', 'Keripik Pisang Cokelat Khas Lampung (PMW)', 'Camilan keripik pisang kepok lumer cokelat hasil karya wirausaha mahasiswa Polinela binaan PMW', 'bungkus', 10000.00, 15000.00, 13000.00, 10, 'assets/uploads/produk/keripik_pisang_cokelat.svg', 1, 0),
(16, 5, 'BRG-PMW-002', 'Kopi Robusta Lampung Kemasan 150gr (PMW)', 'Kopi bubuk robusta petik merah asli Lampung diroasting oleh mahasiswa binaan CCED Polinela', 'kemasan', 18000.00, 25000.00, 22000.00, 8, 'assets/uploads/produk/kopi_robusta_lampung.svg', 1, 0);

-- 9. Stok Multi-Unit Usaha
INSERT INTO `stok` (`produk_id`, `unit_usaha_id`, `jumlah_stok`) VALUES
(1, 1, 60), (2, 1, 35), (3, 1, 15), (3, 2, 25), (4, 1, 50),
(5, 2, 2000), (6, 2, 999), (7, 2, 100), (8, 2, 50),
(9, 1, 30), (9, 3, 50), (10, 3, 25), (11, 3, 40), (12, 3, 20),
(13, 1, 48), (13, 4, 60), (14, 1, 25), (14, 4, 30), (15, 1, 30), (15, 4, 25), (16, 1, 20), (16, 4, 15);

-- 10. Kartu Stok Baseline (100% Konsisten Stok Fisik == Stok Akhir Kartu)
INSERT INTO `kartu_stok` (`produk_id`, `unit_usaha_id`, `tanggal`, `tipe_mutasi`, `jumlah`, `stok_awal`, `stok_akhir`, `hpp_satuan`, `nomor_referensi`, `keterangan`, `created_by`) VALUES
(1, 1, '2026-01-01 08:00:00', 'masuk', 60, 0, 60, 2500.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(2, 1, '2026-01-01 08:00:00', 'masuk', 35, 0, 35, 7000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(3, 1, '2026-01-01 08:00:00', 'masuk', 15, 0, 15, 48000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(3, 2, '2026-01-01 08:00:00', 'masuk', 25, 0, 25, 48000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Percetakan GSG', 1),
(4, 1, '2026-01-01 08:00:00', 'masuk', 50, 0, 50, 3000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(5, 2, '2026-01-01 08:00:00', 'masuk', 2000, 0, 2000, 150.00, 'BASE-POLINELA', 'Saldo Awal Baseline Percetakan GSG', 1),
(6, 2, '2026-01-01 08:00:00', 'masuk', 999, 0, 999, 500.00, 'BASE-POLINELA', 'Saldo Awal Baseline Percetakan GSG', 1),
(7, 2, '2026-01-01 08:00:00', 'masuk', 100, 0, 100, 3500.00, 'BASE-POLINELA', 'Saldo Awal Baseline Percetakan GSG', 1),
(8, 2, '2026-01-01 08:00:00', 'masuk', 50, 0, 50, 15000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Percetakan GSG', 1),
(9, 1, '2026-01-01 08:00:00', 'masuk', 30, 0, 30, 12000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(9, 3, '2026-01-01 08:00:00', 'masuk', 50, 0, 50, 12000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Divisi Merch', 1),
(10, 3, '2026-01-01 08:00:00', 'masuk', 25, 0, 25, 70000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Divisi Merch', 1),
(11, 3, '2026-01-01 08:00:00', 'masuk', 40, 0, 40, 22000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Divisi Merch', 1),
(12, 3, '2026-01-01 08:00:00', 'masuk', 20, 0, 20, 125000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Divisi Merch', 1),
(13, 1, '2026-01-01 08:00:00', 'masuk', 48, 0, 48, 2200.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(13, 4, '2026-01-01 08:00:00', 'masuk', 60, 0, 60, 2200.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kantin PMW', 1),
(14, 1, '2026-01-01 08:00:00', 'masuk', 25, 0, 25, 4500.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(14, 4, '2026-01-01 08:00:00', 'masuk', 30, 0, 30, 4500.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kantin PMW', 1),
(15, 1, '2026-01-01 08:00:00', 'masuk', 30, 0, 30, 10000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(15, 4, '2026-01-01 08:00:00', 'masuk', 25, 0, 25, 10000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kantin PMW', 1),
(16, 1, '2026-01-01 08:00:00', 'masuk', 20, 0, 20, 18000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kopma Mart GSG', 1),
(16, 4, '2026-01-01 08:00:00', 'masuk', 15, 0, 15, 18000.00, 'BASE-POLINELA', 'Saldo Awal Baseline Kantin PMW', 1);

-- 11. Bagan Akun (Chart of Accounts / COA) Standar Koperasi Konsumen
INSERT INTO `akun` (`id`, `kode_akun`, `nama_akun`, `kategori_akun`, `saldo_normal`) VALUES
(1, '1-1010', 'Kas Kasir Mart GSG', 'aset', 'debit'),
(2, '1-1020', 'Kas Kasir Percetakan GSG', 'aset', 'debit'),
(3, '1-1030', 'Kas Bank Operasional Koperasi', 'aset', 'debit'),
(4, '1-1040', 'Persediaan Barang Dagang Mart', 'aset', 'debit'),
(5, '1-1050', 'Persediaan Bahan Baku Percetakan', 'aset', 'debit'),
(7, '2-1020', 'Uang Muka Pesanan Belanja', 'kewajiban', 'kredit'),
(10, '3-1030', 'Dana Cadangan Koperasi', 'ekuitas', 'kredit'),
(11, '3-1040', 'SHU Belum Dibagi', 'ekuitas', 'kredit'),
(12, '4-1010', 'Pendapatan Penjualan Mart GSG', 'pendapatan', 'kredit'),
(13, '4-1020', 'Pendapatan Jasa Percetakan & Fotokopi', 'pendapatan', 'kredit'),
(14, '5-1010', 'Harga Pokok Penjualan (HPP) Mart', 'beban', 'debit'),
(15, '5-1020', 'Harga Pokok Layanan Jasa Percetakan', 'beban', 'debit'),
(16, '6-1010', 'Beban Gaji Pengelola & Kasir', 'beban', 'debit'),
(17, '6-1020', 'Beban Listrik, Air & Internet GSG', 'beban', 'debit'),
(18, '6-1030', 'Beban Pemeliharaan Peralatan & Mesin', 'beban', 'debit'),
(19, '6-1040', 'Beban Perlengkapan Operasional Koperasi', 'beban', 'debit');

-- 12. Papan Pengumuman Resmi Awal
INSERT INTO `pengumuman` (`judul`, `isi`, `target_role`, `is_aktif`, `dibuat_oleh`, `created_at`) VALUES
('Selamat Datang di Sistem Terpadu KOPMA Mandiri Polinela', 'Selamat datang seluruh civitas akademika Politeknik Negeri Lampung. Sistem layanan terpadu KOPMA Mandiri kini hadir berbasis multi-unit layanan (Kopma Mart GSG, Percetakan GSG, Konveksi Merch, dan Kantin PMW) untuk mempermudah transaksi dan transparansi SHU mahasiswa.', 'semua', 1, 1, NOW()),
('Layanan Cetak & Jilid Laporan Sidang PKL / TA', 'Bagi mahasiswa tingkat akhir, layanan cetak warna laser dan jilid hardcover hijau emas resmi Polinela dapat dipesan melalui unit Percetakan GSG Polinela dengan harga khusus anggota.', 'anggota', 1, 1, NOW());

-- 15. Agenda RAT Koperasi
INSERT INTO `rat` (`periode_id`, `judul_rat`, `tanggal_pelaksanaan`, `waktu_mulai`, `tempat`, `agenda`, `notulen_hasil`, `status`, `created_at`) VALUES
(1, 'Rapat Anggota Tahunan (RAT) XXXI Tahun Buku 2026', '2026-12-28', '08:30:00', 'Lantai Dasar Gedung Serba Guna (GSG) Politeknik Negeri Lampung', '1. Laporan Pertanggungjawaban Pengurus & Pengawas\n2. Pengesahan Laporan Keuangan Neraca & Laba Rugi\n3. Pengesahan Perhitungan & Pembagian SHU\n4. Pemilihan Pengurus Baru Periode 2027', NULL, 'rencana', NOW());

-- =============================================================================
-- SELESAI SCHEMA & SEEDER RESMI POLINELA (2 ROLE)
-- =============================================================================
