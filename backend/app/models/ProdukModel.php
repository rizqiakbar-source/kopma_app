<?php
/**
 * Model Pengelolaan Produk, Kategori & Unit Usaha KOPMA
 * Proyek: KOPMA Multi-Unit Layanan (UKM Kopma Mandiri Polinela)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';

class ProdukModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    // =========================================================================
    // 1. MODUL MASTER PRODUK
    // =========================================================================

    /**
     * Dapatkan daftar produk dengan filter, pagination, dan total stok seluruh unit
     */
    public function getProdukList(array $filter = [], int $limit = 20, int $offset = 0): array
    {
        $where = ['p.is_deleted = 0'];
        $params = [];

        if (!empty($filter['kategori_id'])) {
            $where[] = 'p.kategori_id = :cat';
            $params[':cat'] = (int)$filter['kategori_id'];
        }

        if (isset($filter['is_aktif']) && $filter['is_aktif'] !== '') {
            $where[] = 'p.is_aktif = :akt';
            $params[':akt'] = (int)$filter['is_aktif'];
        }

        if (!empty($filter['unit_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM stok su WHERE su.produk_id = p.id AND su.unit_usaha_id = :uid AND su.jumlah_stok > 0)';
            $params[':uid'] = (int)$filter['unit_id'];
        }

        if (!empty($filter['cari'])) {
            $where[] = '(p.nama_produk LIKE :q OR p.kode_produk LIKE :q2)';
            $params[':q']  = '%' . $filter['cari'] . '%';
            $params[':q2'] = '%' . $filter['cari'] . '%';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT 
                p.id, p.kategori_id, p.kode_produk, p.nama_produk, p.deskripsi, p.satuan,
                p.harga_beli, p.harga_jual_umum, p.harga_jual_anggota, p.stok_minimum,
                p.foto, p.is_aktif, p.created_at,
                k.nama_kategori, k.kode_kategori,
                COALESCE(SUM(s.jumlah_stok), 0) AS total_stok
            FROM produk p
            LEFT JOIN kategori k ON p.kategori_id = k.id
            LEFT JOIN stok s ON p.id = s.produk_id
            WHERE {$whereClause}
            GROUP BY p.id
            ORDER BY p.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();

        // Tambahkan rincian stok per unit usaha untuk setiap produk
        foreach ($rows as &$item) {
            $item['stok_units'] = $this->getStokByProdukId((int)$item['id']);
        }

        return $rows;
    }

    /**
     * Hitung total produk sesuai filter
     */
    public function countProduk(array $filter = []): int
    {
        $where = ['p.is_deleted = 0'];
        $params = [];

        if (!empty($filter['kategori_id'])) {
            $where[] = 'p.kategori_id = :cat';
            $params[':cat'] = (int)$filter['kategori_id'];
        }

        if (isset($filter['is_aktif']) && $filter['is_aktif'] !== '') {
            $where[] = 'p.is_aktif = :akt';
            $params[':akt'] = (int)$filter['is_aktif'];
        }

        if (!empty($filter['unit_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM stok su WHERE su.produk_id = p.id AND su.unit_usaha_id = :uid AND su.jumlah_stok > 0)';
            $params[':uid'] = (int)$filter['unit_id'];
        }

        if (!empty($filter['cari'])) {
            $where[] = '(p.nama_produk LIKE :q OR p.kode_produk LIKE :q2)';
            $params[':q']  = '%' . $filter['cari'] . '%';
            $params[':q2'] = '%' . $filter['cari'] . '%';
        }

        $sql = "SELECT COUNT(*) FROM produk p WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Dapatkan detail 1 produk berdasarkan ID
     */
    public function getProdukById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT 
                p.*, k.nama_kategori, k.kode_kategori,
                COALESCE(SUM(s.jumlah_stok), 0) AS total_stok
            FROM produk p
            LEFT JOIN kategori k ON p.kategori_id = k.id
            LEFT JOIN stok s ON p.id = s.produk_id
            WHERE p.id = :id
            GROUP BY p.id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $prod = $stmt->fetch();
        if ($prod) {
            $prod['stok_units'] = $this->getStokByProdukId($id);
        }
        return $prod ?: null;
    }

    /**
     * Dapatkan rincian stok per unit usaha untuk 1 produk
     */
    public function getStokByProdukId(int $produkId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                u.id AS unit_id, u.kode_unit, u.nama_unit,
                COALESCE(s.jumlah_stok, 0) AS stok
            FROM unit_usaha u
            LEFT JOIN stok s ON u.id = s.unit_usaha_id AND s.produk_id = :pid
            WHERE u.is_aktif = 1
            ORDER BY u.id ASC
        ");
        $stmt->execute([':pid' => $produkId]);
        return $stmt->fetchAll();
    }

    /**
     * Tambah Produk Baru
     */
    public function createProduk(array $data, int $adminId): array
    {
        $nama   = trim($data['nama_produk'] ?? '');
        $catId  = (int)($data['kategori_id'] ?? 0);
        $satuan = trim($data['satuan'] ?? 'pcs');
        $beli   = (float)($data['harga_beli'] ?? 0);
        $umum   = (float)($data['harga_jual_umum'] ?? 0);
        $anggota= (float)($data['harga_jual_anggota'] ?? $umum);
        $min    = (int)($data['stok_minimum'] ?? 5);
        $desk   = trim($data['deskripsi'] ?? '');
        $foto   = $data['foto'] ?? null;

        if (empty($nama) || $catId <= 0 || $umum <= 0) {
            return ['status' => false, 'pesan' => 'Nama produk, kategori, dan harga jual wajib diisi secara valid.'];
        }

        // Generate Kode Produk Otomatis jika kosong (misal: PRD-202611-XXXX)
        $kode = trim($data['kode_produk'] ?? '');
        if (empty($kode)) {
            $kode = 'PRD-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(2)));
        }

        // Cek kode unik
        $stmtCek = $this->db->prepare("SELECT id FROM produk WHERE kode_produk = :k LIMIT 1");
        $stmtCek->execute([':k' => $kode]);
        if ($stmtCek->fetch()) {
            return ['status' => false, 'pesan' => "Kode produk '{$kode}' sudah digunakan oleh produk lain."];
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO produk (
                    kategori_id, kode_produk, nama_produk, deskripsi, satuan,
                    harga_beli, harga_jual_umum, harga_jual_anggota, stok_minimum,
                    foto, is_aktif, is_deleted, created_at
                ) VALUES (
                    :cat, :kode, :nama, :desk, :sat,
                    :beli, :umum, :ang, :min,
                    :foto, 1, 0, NOW()
                )
            ");
            $stmt->execute([
                ':cat'  => $catId,
                ':kode' => $kode,
                ':nama' => $nama,
                ':desk' => $desk,
                ':sat'  => $satuan,
                ':beli' => $beli,
                ':umum' => $umum,
                ':ang'  => $anggota,
                ':min'  => $min,
                ':foto' => $foto
            ]);
            $newId = (int)$this->db->lastInsertId();

            // Inisialisasi stok 0 di setiap unit usaha aktif
            $units = $this->db->query("SELECT id FROM unit_usaha WHERE is_aktif = 1")->fetchAll();
            $stmtStk = $this->db->prepare("INSERT INTO stok (produk_id, unit_usaha_id, jumlah_stok) VALUES (:pid, :uid, :stk)");
            
            $stokInput = $data['stok_unit'] ?? []; // format: [unit_id => jumlah_stok]
            foreach ($units as $u) {
                $uid = (int)$u['id'];
                $initStok = max(0, (int)($stokInput[$uid] ?? 0));
                $stmtStk->execute([':pid' => $newId, ':uid' => $uid, ':stk' => $initStok]);

                if ($initStok > 0) {
                    // Catat mutasi awal
                    $this->db->prepare("
                        INSERT INTO kartu_stok (
                            produk_id, unit_usaha_id, tipe_mutasi, jumlah,
                            stok_awal, stok_akhir, hpp_satuan, nomor_referensi, keterangan, created_by
                        ) VALUES (
                            :pid, :uid, 'masuk', :jml,
                            0, :jml_akhir, :hpp, 'STOK-AWAL', 'Saldo stok awal saat produk didaftarkan', :by
                        )
                    ")->execute([
                        ':pid'       => $newId,
                        ':uid'       => $uid,
                        ':jml'       => $initStok,
                        ':jml_akhir' => $initStok,
                        ':hpp'       => $beli,
                        ':by'        => $adminId
                    ]);
                }
            }

            log_activity($adminId, 'TAMBAH_PRODUK', 'produk', (string)$newId, null, [
                'kode' => $kode, 'nama' => $nama, 'harga_umum' => $umum, 'harga_anggota' => $anggota
            ]);

            $this->db->commit();
            return ['status' => true, 'pesan' => "Produk '{$nama}' berhasil ditambahkan ke katalog KOPMA.", 'produk_id' => $newId];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal menambahkan produk: ' . $e->getMessage()];
        }
    }

    /**
     * Update Data Produk
     */
    public function updateProduk(int $id, array $data, int $adminId): array
    {
        $old = $this->getProdukById($id);
        if (!$old) {
            return ['status' => false, 'pesan' => 'Produk tidak ditemukan.'];
        }

        $nama   = trim($data['nama_produk'] ?? $old['nama_produk']);
        $catId  = (int)($data['kategori_id'] ?? $old['kategori_id']);
        $satuan = trim($data['satuan'] ?? $old['satuan']);
        $beli   = (float)($data['harga_beli'] ?? $old['harga_beli']);
        $umum   = (float)($data['harga_jual_umum'] ?? $old['harga_jual_umum']);
        $anggota= (float)($data['harga_jual_anggota'] ?? $old['harga_jual_anggota']);
        $min    = (int)($data['stok_minimum'] ?? $old['stok_minimum']);
        $desk   = trim($data['deskripsi'] ?? $old['deskripsi']);
        $isAktif= isset($data['is_aktif']) ? (int)$data['is_aktif'] : (int)$old['is_aktif'];
        $foto   = $data['foto'] ?? $old['foto'];

        $stmt = $this->db->prepare("
            UPDATE produk SET 
                kategori_id = :cat, nama_produk = :nama, deskripsi = :desk, satuan = :sat,
                harga_beli = :beli, harga_jual_umum = :umum, harga_jual_anggota = :ang,
                stok_minimum = :min, foto = :foto, is_aktif = :akt, updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            ':cat'  => $catId,
            ':nama' => $nama,
            ':desk' => $desk,
            ':sat'  => $satuan,
            ':beli' => $beli,
            ':umum' => $umum,
            ':ang'  => $anggota,
            ':min'  => $min,
            ':foto' => $foto,
            ':akt'  => $isAktif,
            ':id'   => $id
        ]);

        log_activity($adminId, 'UBAH_PRODUK', 'produk', (string)$id, $old, [
            'nama' => $nama, 'harga_umum' => $umum, 'harga_anggota' => $anggota
        ]);

        return ['status' => true, 'pesan' => "Data produk '{$nama}' berhasil diperbarui."];
    }

    /**
     * Soft Delete Produk
     */
    public function deleteProduk(int $id, int $adminId): array
    {
        $prod = $this->getProdukById($id);
        if (!$prod) {
            return ['status' => false, 'pesan' => 'Produk tidak ditemukan.'];
        }

        $stmt = $this->db->prepare("UPDATE produk SET is_deleted = 1, is_aktif = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);

        log_activity($adminId, 'HAPUS_PRODUK', 'produk', (string)$id, ['nama' => $prod['nama_produk']], null);

        return ['status' => true, 'pesan' => "Produk '{$prod['nama_produk']}' berhasil dihapus (dapat dipulihkan sewaktu-waktu)."];
    }

    // =========================================================================
    // 2. MODUL KATEGORI PRODUK
    // =========================================================================

    public function getCategories(): array
    {
        return $this->db->query("
            SELECT k.*, COUNT(p.id) AS total_produk
            FROM kategori k
            LEFT JOIN produk p ON k.id = p.kategori_id AND p.is_deleted = 0
            WHERE k.is_deleted = 0
            GROUP BY k.id
            ORDER BY k.nama_kategori ASC
        ")->fetchAll();
    }

    public function createCategory(array $data): array
    {
        $nama = trim($data['nama_kategori'] ?? '');
        $kode = trim($data['kode_kategori'] ?? '');
        $desk = trim($data['deskripsi'] ?? '');

        if (empty($nama)) {
            return ['status' => false, 'pesan' => 'Nama kategori wajib diisi.'];
        }
        if (empty($kode)) {
            $kode = 'KAT-' . strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nama), 0, 5));
        }

        $stmt = $this->db->prepare("
            INSERT INTO kategori (kode_kategori, nama_kategori, deskripsi, is_deleted)
            VALUES (:k, :n, :d, 0)
        ");
        try {
            $stmt->execute([':k' => $kode, ':n' => $nama, ':d' => $desk]);
            return ['status' => true, 'pesan' => "Kategori '{$nama}' berhasil ditambahkan."];
        } catch (\Throwable $e) {
            return ['status' => false, 'pesan' => 'Kode atau nama kategori sudah ada.'];
        }
    }

    public function updateCategory(int $id, array $data): array
    {
        $nama = trim($data['nama_kategori'] ?? '');
        $desk = trim($data['deskripsi'] ?? '');

        if (empty($nama)) {
            return ['status' => false, 'pesan' => 'Nama kategori tidak boleh kosong.'];
        }

        $stmt = $this->db->prepare("UPDATE kategori SET nama_kategori = :n, deskripsi = :d WHERE id = :id");
        $stmt->execute([':n' => $nama, ':d' => $desk, ':id' => $id]);
        return ['status' => true, 'pesan' => 'Kategori berhasil diperbarui.'];
    }

    public function deleteCategory(int $id): array
    {
        // Cek apakah masih ada produk yang menggunakan kategori ini
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM produk WHERE kategori_id = :id AND is_deleted = 0");
        $stmt->execute([':id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            return ['status' => false, 'pesan' => 'Kategori tidak dapat dihapus karena masih memiliki produk aktif.'];
        }

        $this->db->prepare("UPDATE kategori SET is_deleted = 1 WHERE id = :id")->execute([':id' => $id]);
        return ['status' => true, 'pesan' => 'Kategori berhasil dihapus.'];
    }

    // =========================================================================
    // 3. MODUL UNIT USAHA
    // =========================================================================

    public function getProduk(int $limit = 20): array
    {
        return $this->getProdukList([], $limit);
    }

    public function getUnitUsaha(): array
    {
        return $this->getUnitUsahaList();
    }

    public function getUnitUsahaList(): array
    {
        return $this->db->query("
            SELECT 
                u.*,
                COUNT(DISTINCT s.produk_id) AS total_item_produk,
                COALESCE(SUM(s.jumlah_stok), 0) AS total_unit_stok
            FROM unit_usaha u
            LEFT JOIN stok s ON u.id = s.unit_usaha_id
            GROUP BY u.id
            ORDER BY u.id ASC
        ")->fetchAll();
    }

    public function createUnitUsaha(array $data): array
    {
        $kode  = trim($data['kode_unit'] ?? '');
        $nama  = trim($data['nama_unit'] ?? '');
        $jenis = in_array($data['jenis_usaha'] ?? '', ['barang', 'jasa']) ? $data['jenis_usaha'] : 'barang';
        $lokasi= trim($data['lokasi'] ?? '');
        $pj    = trim($data['penanggung_jawab'] ?? '');

        if (empty($nama)) {
            return ['status' => false, 'pesan' => 'Nama unit usaha wajib diisi.'];
        }
        if (empty($kode)) {
            $kode = 'UNIT-' . strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nama), 0, 5));
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO unit_usaha (kode_unit, nama_unit, jenis_usaha, lokasi, penanggung_jawab, is_aktif)
                VALUES (:k, :n, :j, :l, :p, 1)
            ");
            $stmt->execute([':k' => $kode, ':n' => $nama, ':j' => $jenis, ':l' => $lokasi, ':p' => $pj]);
            $newUnitId = (int)$this->db->lastInsertId();

            // Inisialisasi entri stok 0 untuk semua produk aktif
            $prods = $this->db->query("SELECT id FROM produk WHERE is_deleted = 0")->fetchAll();
            $stmtStk = $this->db->prepare("INSERT INTO stok (produk_id, unit_usaha_id, jumlah_stok) VALUES (:pid, :uid, 0)");
            foreach ($prods as $p) {
                $stmtStk->execute([':pid' => $p['id'], ':uid' => $newUnitId]);
            }

            $this->db->commit();
            return ['status' => true, 'pesan' => "Unit usaha '{$nama}' berhasil dibuat."];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['status' => false, 'pesan' => 'Gagal membuat unit usaha: ' . $e->getMessage()];
        }
    }

    public function updateUnitUsaha(int $id, array $data): array
    {
        $nama  = trim($data['nama_unit'] ?? '');
        $jenis = in_array($data['jenis_usaha'] ?? '', ['barang', 'jasa']) ? $data['jenis_usaha'] : 'barang';
        $lokasi= trim($data['lokasi'] ?? '');
        $pj    = trim($data['penanggung_jawab'] ?? '');
        $aktif = isset($data['is_aktif']) ? (int)$data['is_aktif'] : 1;

        if (empty($nama)) {
            return ['status' => false, 'pesan' => 'Nama unit usaha wajib diisi.'];
        }

        $stmt = $this->db->prepare("
            UPDATE unit_usaha SET 
                nama_unit = :n, jenis_usaha = :j, lokasi = :l, penanggung_jawab = :p, is_aktif = :a
            WHERE id = :id
        ");
        $stmt->execute([':n' => $nama, ':j' => $jenis, ':l' => $lokasi, ':p' => $pj, ':a' => $aktif, ':id' => $id]);
        return ['status' => true, 'pesan' => "Data unit usaha '{$nama}' berhasil diperbarui."];
    }
}
