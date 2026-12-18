<?php
class PemeriksaanDokter {
    private $conn;
    private $table_name = "pemeriksaan_dokter";

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTableExists();
    }

    private function ensureTableExists() {
        $sql = "CREATE TABLE IF NOT EXISTS " . $this->table_name . " (
            id_pemeriksaan INT AUTO_INCREMENT PRIMARY KEY,
            id_hewan INT NOT NULL,
            id_user_dokter INT NULL,
            tgl_pemeriksaan DATETIME NOT NULL,
            keluhan TEXT NOT NULL,
            diagnosa TEXT NULL,
            tindakan_terapi TEXT NULL,
            resep_obat TEXT NULL,
            berat_badan_terkini DECIMAL(5,2) NULL,
            suhu_tubuh DECIMAL(4,1) NULL,
            biaya_pemeriksaan DECIMAL(12,2) DEFAULT 0.00,
            status_pemeriksaan ENUM('Menunggu', 'Pemeriksaan', 'Selesai') NOT NULL DEFAULT 'Menunggu',
            id_penjualan INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_hewan) REFERENCES hewan_peliharaan(id_hewan) ON DELETE RESTRICT,
            FOREIGN KEY (id_user_dokter) REFERENCES users(id_user) ON DELETE SET NULL
        ) ENGINE=InnoDB;";
        
        try {
            $this->conn->exec($sql);
        } catch (Exception $e) {
            // Ignore if foreign key or already created
        }
    }

    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . "
                  SET id_hewan = :id_hewan,
                      id_user_dokter = :id_user_dokter,
                      tgl_pemeriksaan = :tgl_pemeriksaan,
                      keluhan = :keluhan,
                      diagnosa = :diagnosa,
                      tindakan_terapi = :tindakan_terapi,
                      resep_obat = :resep_obat,
                      berat_badan_terkini = :berat_badan,
                      suhu_tubuh = :suhu_tubuh,
                      biaya_pemeriksaan = :biaya,
                      status_pemeriksaan = :status";

        $stmt = $this->conn->prepare($query);

        $tgl = !empty($data['tgl_pemeriksaan']) ? $data['tgl_pemeriksaan'] : date('Y-m-d H:i:s');
        $id_dokter = !empty($data['id_user_dokter']) ? $data['id_user_dokter'] : null;
        $diagnosa = $data['diagnosa'] ?? null;
        $tindakan = $data['tindakan_terapi'] ?? null;
        $resep = $data['resep_obat'] ?? null;
        $berat = !empty($data['berat_badan_terkini']) ? (float)$data['berat_badan_terkini'] : null;
        $suhu = !empty($data['suhu_tubuh']) ? (float)$data['suhu_tubuh'] : null;
        $biaya = !empty($data['biaya_pemeriksaan']) ? (float)$data['biaya_pemeriksaan'] : 0.00;
        $status = $data['status_pemeriksaan'] ?? 'Menunggu';

        $stmt->bindParam(':id_hewan', $data['id_hewan']);
        $stmt->bindParam(':id_user_dokter', $id_dokter);
        $stmt->bindParam(':tgl_pemeriksaan', $tgl);
        $stmt->bindParam(':keluhan', $data['keluhan']);
        $stmt->bindParam(':diagnosa', $diagnosa);
        $stmt->bindParam(':tindakan_terapi', $tindakan);
        $stmt->bindParam(':resep_obat', $resep);
        $stmt->bindParam(':berat_badan', $berat);
        $stmt->bindParam(':suhu_tubuh', $suhu);
        $stmt->bindParam(':biaya', $biaya);
        $stmt->bindParam(':status', $status);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll($status = null) {
        $query = "SELECT p.*, h.nama_hewan, h.spesies, h.ras, h.catatan_alergi,
                         c.id_customer, c.nama_customer, c.telepon as customer_telepon,
                         u.nama as nama_dokter
                  FROM " . $this->table_name . " p
                  JOIN hewan_peliharaan h ON p.id_hewan = h.id_hewan
                  JOIN customer c ON h.id_customer = c.id_customer
                  LEFT JOIN users u ON p.id_user_dokter = u.id_user ";

        if ($status) {
            $query .= " WHERE p.status_pemeriksaan = :status ";
        }
        $query .= " ORDER BY p.id_pemeriksaan DESC";

        $stmt = $this->conn->prepare($query);
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        $query = "SELECT p.*, h.nama_hewan, h.spesies, h.ras, h.catatan_alergi, h.catatan_kebiasaan,
                         c.id_customer, c.nama_customer, c.telepon as customer_telepon,
                         u.nama as nama_dokter
                  FROM " . $this->table_name . " p
                  JOIN hewan_peliharaan h ON p.id_hewan = h.id_hewan
                  JOIN customer c ON h.id_customer = c.id_customer
                  LEFT JOIN users u ON p.id_user_dokter = u.id_user
                  WHERE p.id_pemeriksaan = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        $query = "UPDATE " . $this->table_name . "
                  SET id_user_dokter = :id_user_dokter,
                      diagnosa = :diagnosa,
                      tindakan_terapi = :tindakan_terapi,
                      resep_obat = :resep_obat,
                      berat_badan_terkini = :berat_badan,
                      suhu_tubuh = :suhu_tubuh,
                      biaya_pemeriksaan = :biaya,
                      status_pemeriksaan = :status
                  WHERE id_pemeriksaan = :id";

        $stmt = $this->conn->prepare($query);

        $id_dokter = !empty($data['id_user_dokter']) ? $data['id_user_dokter'] : null;
        $berat = !empty($data['berat_badan_terkini']) ? (float)$data['berat_badan_terkini'] : null;
        $suhu = !empty($data['suhu_tubuh']) ? (float)$data['suhu_tubuh'] : null;
        $biaya = !empty($data['biaya_pemeriksaan']) ? (float)$data['biaya_pemeriksaan'] : 0.00;

        $stmt->bindParam(':id_user_dokter', $id_dokter);
        $stmt->bindParam(':diagnosa', $data['diagnosa']);
        $stmt->bindParam(':tindakan_terapi', $data['tindakan_terapi']);
        $stmt->bindParam(':resep_obat', $data['resep_obat']);
        $stmt->bindParam(':berat_badan', $berat);
        $stmt->bindParam(':suhu_tubuh', $suhu);
        $stmt->bindParam(':biaya', $biaya);
        $stmt->bindParam(':status', $data['status_pemeriksaan']);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table_name . " SET status_pemeriksaan = :status WHERE id_pemeriksaan = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function getByPet($id_hewan) {
        $query = "SELECT p.*, u.nama as nama_dokter
                  FROM " . $this->table_name . " p
                  LEFT JOIN users u ON p.id_user_dokter = u.id_user
                  WHERE p.id_hewan = :id_hewan
                  ORDER BY p.id_pemeriksaan DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_hewan', $id_hewan);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id_pemeriksaan = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
