# SISTEM PENGELOLAAN TERPADU KOPERASI MAHASISWA (KOPMA) BERBASIS MULTI-UNIT LAYANAN
## Studi Kasus: UKM Koperasi Mahasiswa "MANDIRI" Politeknik Negeri Lampung (Polinela)
**Badan Hukum Nomor: AHU-AU000S52T32652**  
*Tugas Mata Kuliah: Pemrograman Basis Data | Program Studi D-III Manajemen Informatika*

---

## 📌 Ringkasan Proyek
Aplikasi web sistem informasi koperasi mahasiswa modern berbasis **PHP Native** (arsitektur rapi menyerupai MVC sederhana) dan **MySQL / MariaDB** dengan koneksi **PDO Prepared Statements**. Dirancang khusus untuk memfasilitasi 4 unit layanan usaha di Kampus Politeknik Negeri Lampung:
1. **UNIT-MART**: Kopma Mart & Retail Gedung Serba Guna (GSG) Polinela
2. **UNIT-PRINT**: Percetakan & Fotokopi Laporan PKL / Tugas Akhir GSG Polinela
3. **UNIT-MERCH**: Konveksi & Atribut Resmi Kampus (Almamater, Kaos, Lanyard Polinela)
4. **UNIT-KANTIN**: Kantin & Gerai Produk Mahasiswa Wirausaha (PMW)

---

## ⚖️ Aturan Bisnis Mutlak (Strict Business Rules)
1. **BUKAN KOPERASI SIMPAN PINJAM (ZERO SIMPANAN & PINJAMAN)**: Sistem **TIDAK MEMILIKI** fitur simpanan, pinjaman, hutang, piutang, bayar nanti (paylater), bunga, denda, tagihan, maupun saldo minus. Murni koperasi konsumen multi-unit layanan retail & jasa kampus.
2. **METODE PEMBAYARAN HANYA 2 (TUNAI & QRIS)**:
   - **Tunai (Cash)**: Pembayaran fisik di kasir POS dengan hitung kembalian otomatis.
   - **Transfer / QRIS**: Pembayaran non-tunai melalui rekening resmi koperasi dengan unggah bukti dan verifikasi status.
3. **MATA UANG & PRESISI TINGGI**: Semua nilai moneter memakai tipe data `DECIMAL(15,2)`, bukan FLOAT.
4. **ZONA WAKTU**: Asia/Jakarta (`+07:00`) pada PHP dan MySQL.
5. **BAHASA**: Seluruh antarmuka memakai Bahasa Indonesia yang baku dan komunikatif.

---

## 👥 Dua Role Pengguna (RBAC Sempurna)
| Role | Antarmuka | Hak Akses Utama |
|---|---|---|
| **Administrator** | Sidebar Biru Navy (Panel Manajemen & POS) | Operasional kasir POS terintegrasi scanner barcode/SKU, pembukuan shift kasir, master produk & kategori, stok fisik inventaris multi-unit, pengadaan supplier, manajemen keanggotaan/KTA, verifikasi pesanan online, laporan keuangan (neraca, laba rugi, buku besar), perhitungan SHU, RAT, audit trail (JSON diff), dan 4 Pilar Cek Konsistensi Data. |
| **Konsumen / Anggota** | Navbar Mobile-Friendly Emas-Kuning (Portal Mahasiswa) | Dashboard profil mahasiswa, Kartu Anggota Digital (KTA) dengan QR Code SVG mandiri offline, verifikasi KTA publik, katalog produk multi-unit, keranjang & pre-order belanja mandiri, kode pengambilan (`AMBIL-XXXX`), riwayat pesanan & transaksi, transparansi rumus matematis SHU (100% Jasa Usaha Belanja Anggota), serta ulasan & pengaduan layanan. |

---

## 📂 Struktur Folder Proyek (Pemisahan Eksplisit Backend & Frontend)

Aplikasi dirancang dengan arsitektur yang memisahkan secara tegas dan rapi antara **Backend** (server-side, data layer, model, controller, database) dan **Frontend** (client-side, user interface, templates, dan asset visual), memudahkan penilaian akademik dan pengujian skripsi/sidang tugas akhir:

```text
kopma_app/ (atau kopma/)
├── backend/                         # === SERVER-SIDE & BUSINESS LOGIC LAYER ===
│   ├── app/
│   │   ├── controllers/             # Controller logika aplikasi
│   │   ├── helpers/
│   │   │   ├── auth_helper.php      # Session guard & data autentikasi pengguna
│   │   │   ├── csrf_helper.php      # Proteksi Anti-CSRF token sekali pakai
│   │   │   ├── flash_helper.php     # Flash notification Bootstrap
│   │   │   ├── format_helper.php    # format_rupiah() & tanggal_indo()
│   │   │   └── qrcode_helper.php    # Generator QR Code SVG murni (offline)
│   │   ├── middleware/
│   │   │   └── auth_middleware.php  # Guard require_admin(), require_anggota()
│   │   └── models/
│   │       ├── AnggotaModel.php     # CRUD anggota atomik, KTA, user, reset password
│   │       ├── DashboardModel.php   # Agregasi metrik riil dashboard admin & anggota
│   │       ├── InventarisModel.php  # Multi-unit stok, kartu stok, opname, pengadaan
│   │       ├── KeuanganModel.php    # Jurnal double-entry, buku besar, neraca saldo, LR, neraca
│   │       ├── PesananModel.php     # Pre-order online anggota, kode ambil, verifikasi
│   │       ├── PosModel.php         # Kasir POS, shift kasir, retur penjualan
│   │       ├── ProdukModel.php      # CRUD produk, kategori, unit usaha, soft delete
│   │       ├── ShuModel.php         # Rumus statutoris SHU, simulasi, finalisasi & auto-deposit
│   │       └── SistemModel.php      # Pengumuman, ulasan, RAT, 4 pilar konsistensi, backup
│   ├── config/
│   │   ├── app.php                  # BASE_URL dinamis, session hardening HttpOnly/Lax
│   │   └── database.php             # Singleton PDO, UTF8MB4, Asia/Jakarta (+07:00)
│   └── database/
│       ├── database.sql             # DDL 37 tabel, 3 view, 3 trigger, 3 SP, seeder
│       ├── kamus_data_dan_erd.md    # Kamus data lengkap 37 tabel & Diagram ERD Mermaid
│       └── migrate_polinela.php     # Migrasi master data otentik Polinela
│
├── frontend/                        # === CLIENT-SIDE & USER INTERFACE LAYER ===
│   ├── assets/
│   │   ├── css/
│   │   │   └── app.css              # Desain responsif, mobile layout, tema Polinela
│   │   ├── js/
│   │   │   └── app.js               # Validasi client-side, SweetAlert2, demo login helper
│   │   ├── backups/                 # Direktori penyimpanan unduhan cadangan SQL
│   │   └── uploads/
│   │       └── produk/              # 8 Asset gambar SVG produk otentik Polinela
│   └── views/
│       ├── admin/                   # Seluruh panel backoffice administrator
│       │   ├── dashboard.php, pos.php, anggota.php, simpanan.php, produk.php,
│       │   ├── unit_usaha.php, stok.php, pengadaan.php, transaksi.php, promo.php,
│       │   ├── keuangan.php, cetak_keuangan.php, ekspor_keuangan.php, shu.php,
│       │   ├── pengumuman.php, rat.php, ulasan.php, pengguna.php, konsistensi.php,
│       │   ├── audit.php, pengaturan.php, struk.php
│       ├── anggota/                 # Seluruh portal mandiri anggota mahasiswa
│       │   ├── dashboard.php, katalog.php, pesanan.php, simpanan.php, shu.php,
│       │   ├── kta.php, profil.php, ulasan.php
│       ├── auth/                    # login.php (1-click Demo), logout.php, ganti_password.php
│       ├── errors/                  # 403.php (Dilarang), 404.php (Tidak Ditemukan)
│       └── layouts/                 # header.php, footer.php, sidebar_admin.php, navbar_anggota.php
│
├── vendor/                          # Dependensi Composer (bacon-qr-code, dll.)
├── composer.json & composer.lock    # Konfigurasi dependensi Composer
├── index.php                        # Front router gateway (redirect cerdas ke frontend)
├── verifikasi_kta.php               # Halaman publik pemindaian QR KTA digital
├── test_master_end_to_end.php       # Suite otomatis pengujian 22 poin E2E (100% PASS)
└── README.md                        # Dokumentasi komprehensif sistem
```

### 🏛️ Diagram Arsitektur Pemisahan Backend & Frontend
```mermaid
flowchart TD
    subgraph Client ["Client Browser (Mahasiswa & Pengurus)"]
        Browser["Web Browser / Smartphone"]
    end

    subgraph FrontendLayer ["Frontend Layer (frontend/)"]
        AuthUI["frontend/views/auth/ (Login & Demo)"]
        AdminUI["frontend/views/admin/ (Dashboard & POS)"]
        AnggotaUI["frontend/views/anggota/ (Portal & Katalog)"]
        Assets["frontend/assets/ (CSS, JS, SVG Produk)"]
    end

    subgraph BackendLayer ["Backend Layer (backend/)"]
        Config["backend/config/ (app.php, database.php)"]
        Middleware["backend/app/middleware/ (RBAC Guard)"]
        Helpers["backend/app/helpers/ (CSRF, Auth, Format)"]
        Models["backend/app/models/ (Data & Business Logic)"]
    end

    subgraph DatabaseLayer ["Database Layer (MariaDB / MySQL)"]
        DB[(db_kopma / db_kopma_polinela)]
    end

    Browser -->|HTTP Request| FrontendLayer
    FrontendLayer -->|Include Config| Config
    FrontendLayer -->|Verify Access| Middleware
    FrontendLayer -->|Use Utilities| Helpers
    FrontendLayer -->|Invoke Query & Logic| Models
    Models -->|PDO Prepared Statements| DB
    DB -->|Relational Data Rows| Models
    Models -->|Structured Array Data| FrontendLayer
    FrontendLayer -->|Render HTML5 + Bootstrap 5.3| Browser
```

---

## 🚀 Panduan Instalasi & Menjalankan di XAMPP

### 1. Prasyarat Sistem
- **Web Server**: Apache (XAMPP for Windows)
- **Database**: MariaDB / MySQL versi 10.4 atau lebih baru
- **PHP**: Versi 8.1, 8.2, atau 8.3
- **Lokasi Folder**: `C:\xampp\htdocs\kopma`

### 2. Import Database MySQL
1. Buka browser menuju `http://localhost/phpmyadmin/`.
2. Klik tab **Import**.
3. Pilih berkas: `C:\xampp\htdocs\kopma\database\database.sql`.
4. Klik tombol **Import / Kirim**. Basis data `db_kopma` akan terbentuk dengan 37 tabel, 3 view, 3 trigger, 3 stored procedure, dan data seeder awal.

### 3. Akun Bawaan Sistem
| Akun | Username | Password Default | Keterangan |
|---|---|---|---|
| **Administrator** | `admin` | `admin123` | Akses penuh seluruh unit & laporan |
| **Anggota Polinela** | `mhs001` | `anggota123` | Mahasiswa D-III MI Polinela (Ahmad Fauzi) |

---

## 🧪 Eksekusi Pengujian Otomatis (Automation Tests)
Buka terminal / PowerShell pada folder proyek:
```powershell
cd c:\xampp\htdocs\kopma

# 1. Jalankan Master End-to-End Suite (Tahap 1 - Tahap 9)
php test_master_end_to_end.php

# 2. Jalankan Pengujian Modul Tertentu
php test_tahap2.php   # Autentikasi, Middleware & Layout
php test_tahap3.php   # Dashboard & Grafik Chart.js
php test_tahap4.php   # Keanggotaan, Simpanan & QR KTA
php test_tahap5.php   # Produk, Inventaris & Pengadaan
php test_tahap6.php   # Kasir POS & Pre-Order Anggota
php test_tahap7.php   # Jurnal Double-Entry & Laporan Keuangan
php test_tahap8.php   # Perhitungan & Transparansi SHU
php test_tahap9.php   # Tata Kelola RAT, 4 Pilar Konsistensi & Backup
```

---

## 🏆 Fitur Unggulan untuk Presentasi Akademik
1. **4 Pilar Cek Konsistensi Basis Data** (`/frontend/views/admin/konsistensi.php`):
   - **Pilar 1**: Double-Entry Integrity (`SUM(Debit) == SUM(Kredit)`).
   - **Pilar 2**: Stock Ledger Integrity (`Stok Fisik == Mutasi Kartu Stok`).
   - **Pilar 3**: Zero-Debt POS Integrity (`Total Transaksi == Pembayaran Terverifikasi`).
   - **Pilar 4**: Surplus Allocation Integrity (`Alokasi SHU Tersedia == Total SHU Dibagikan`).
2. **KTA Digital dengan QR Code Offline** (`/frontend/views/anggota/kta.php` & `/verifikasi_kta.php`):
   - QR code dihasilkan secara native dalam format SVG tanpa membutuhkan koneksi internet pihak ketiga.
3. **Transparansi Statutoris Rumus SHU** (`/frontend/views/anggota/shu.php`):
   - Mahasiswa dapat membedah perolehan SHU secara matematis berdasarkan 100% partisipasi transaksi belanja mereka di unit usaha Koperasi.
4. **Audit Trail JSON Diff** (`/views/admin/audit.php`):
   - Setiap perubahan data penting tersimpan dengan struktur JSON sebelum dan sesudah untuk kejelasan jejak forensik data.
