<?php
class KategoriBarang {
    private $conn;
    private $table_name = "kategori_barang";

    public $id_kategori;
    public $id; // alias
    public $nama_kategori;
    public $deskripsi;

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureColumns();
    }

    private function ensureColumns() {
        if (!$this->conn) return;
        try {
            $colDesc = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'deskripsi'")->fetch();
            if (!$colDesc) {
                $this->conn->exec("ALTER TABLE " . $this->table_name . " ADD COLUMN deskripsi TEXT NULL AFTER nama_kategori");
            }
            $colCreated = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'created_at'")->fetch();
            if (!$colCreated) {
                $this->conn->exec("ALTER TABLE " . $this->table_name . " ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            }
        } catch (Exception $e) {
            // Toleransi jika user database tidak memiliki hak akses ALTER TABLE
        }
    }

    public function create() {
        try {
            $query = "INSERT INTO " . $this->table_name . " (nama_kategori, deskripsi) VALUES (:nama_kategori, :deskripsi)";
            $stmt = $this->conn->prepare($query);

            $name = htmlspecialchars(strip_tags($this->nama_kategori ?? ''));
            $desc = htmlspecialchars(strip_tags($this->deskripsi ?? ''));
            $stmt->bindParam(':nama_kategori', $name);
            $stmt->bindParam(':deskripsi', $desc);

            if ($stmt->execute()) {
                $this->id_kategori = $this->conn->lastInsertId();
                $this->id = $this->id_kategori;
                return true;
            }
        } catch (PDOException $e) {
            // Fallback jika kolom deskripsi belum ada
            $query = "INSERT INTO " . $this->table_name . " (nama_kategori) VALUES (:nama_kategori)";
            $stmt = $this->conn->prepare($query);
            $name = htmlspecialchars(strip_tags($this->nama_kategori ?? ''));
            $stmt->bindParam(':nama_kategori', $name);
            if ($stmt->execute()) {
                $this->id_kategori = $this->conn->lastInsertId();
                $this->id = $this->id_kategori;
                return true;
            }
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT id_kategori, id_kategori as id, nama_kategori,
                  COALESCE(deskripsi, '-') as deskripsi,
                  created_at,
                  (SELECT COUNT(*) FROM barang b WHERE b.id_kategori = k.id_kategori) as total_barang
                  FROM " . $this->table_name . " k ORDER BY nama_kategori ASC";

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt;
        } catch (PDOException $e) {
            $fallback = "SELECT id_kategori, id_kategori as id, nama_kategori,
                         '-' as deskripsi, NULL as created_at,
                         (SELECT COUNT(*) FROM barang b WHERE b.id_kategori = k.id_kategori) as total_barang
                         FROM " . $this->table_name . " k ORDER BY nama_kategori ASC";
            $stmt = $this->conn->prepare($fallback);
            $stmt->execute();
            return $stmt;
        }
    }

    public function readOne($id = null) {
        $targetId = $id ?? $this->id_kategori ?? $this->id;
        $query = "SELECT id_kategori, id_kategori as id, nama_kategori, deskripsi, created_at FROM " . $this->table_name . " WHERE id_kategori = :id LIMIT 1";

        try {
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $targetId);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $this->id_kategori = $row['id_kategori'];
                $this->id = $row['id_kategori'];
                $this->nama_kategori = $row['nama_kategori'];
                $this->deskripsi = $row['deskripsi'] ?? '';
                return $row;
            }
        } catch (PDOException $e) {
            $fallback = "SELECT id_kategori, id_kategori as id, nama_kategori, '' as deskripsi, NULL as created_at FROM " . $this->table_name . " WHERE id_kategori = :id LIMIT 1";
            $stmt = $this->conn->prepare($fallback);
            $stmt->bindParam(':id', $targetId);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $this->id_kategori = $row['id_kategori'];
                $this->id = $row['id_kategori'];
                $this->nama_kategori = $row['nama_kategori'];
                $this->deskripsi = '';
                return $row;
            }
        }
        return false;
    }

    public function update() {
        $targetId = $this->id_kategori ?? $this->id;
        try {
            $query = "UPDATE " . $this->table_name . " SET nama_kategori=:nama_kategori, deskripsi=:deskripsi WHERE id_kategori=:id";
            $stmt = $this->conn->prepare($query);
            $name = htmlspecialchars(strip_tags($this->nama_kategori ?? ''));
            $desc = htmlspecialchars(strip_tags($this->deskripsi ?? ''));
            $stmt->bindParam(':nama_kategori', $name);
            $stmt->bindParam(':deskripsi', $desc);
            $stmt->bindParam(':id', $targetId);
            return $stmt->execute();
        } catch (PDOException $e) {
            $fallback = "UPDATE " . $this->table_name . " SET nama_kategori=:nama_kategori WHERE id_kategori=:id";
            $stmt = $this->conn->prepare($fallback);
            $name = htmlspecialchars(strip_tags($this->nama_kategori ?? ''));
            $stmt->bindParam(':nama_kategori', $name);
            $stmt->bindParam(':id', $targetId);
            return $stmt->execute();
        }
    }

    public function delete($id = null) {
        $targetId = $id ?? $this->id_kategori ?? $this->id;
        $query = "DELETE FROM " . $this->table_name . " WHERE id_kategori = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $targetId);
        return $stmt->execute();
    }
}
