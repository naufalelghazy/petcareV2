<?php
class Vendor {
    private $conn;
    private $table_name = "vendor";

    public $id_vendor;
    public $id; // alias
    public $nama_vendor;
    public $kontak;
    public $telepon; // alias
    public $email; // alias
    public $alamat;

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureColumns();
    }

    private function ensureColumns() {
        try {
            $cols = $this->conn->query("DESCRIBE " . $this->table_name)->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('alamat', $cols, true)) {
                $this->conn->exec("ALTER TABLE " . $this->table_name . " ADD COLUMN alamat TEXT NULL AFTER kontak");
            }
            if (!in_array('email', $cols, true)) {
                $this->conn->exec("ALTER TABLE " . $this->table_name . " ADD COLUMN email VARCHAR(150) NULL AFTER alamat");
            }
        } catch (Throwable $e) {
            // Biarkan query berjalan normal bila tidak punya hak ALTER
        }
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET nama_vendor=:nama_vendor, kontak=:kontak, alamat=:alamat, email=:email";

        $stmt = $this->conn->prepare($query);

        $name = trim((string)$this->nama_vendor);
        $contact = trim((string)(!empty($this->kontak) ? $this->kontak : ($this->telepon ?? '')));
        $alamat = trim((string)($this->alamat ?? ''));
        $email = trim((string)($this->email ?? ''));

        $stmt->bindValue(':nama_vendor', $name);
        $stmt->bindValue(':kontak', $contact !== '' ? $contact : null);
        $stmt->bindValue(':alamat', $alamat !== '' ? $alamat : null);
        $stmt->bindValue(':email', $email !== '' ? $email : null);

        if ($stmt->execute()) {
            $this->id_vendor = $this->conn->lastInsertId();
            $this->id = $this->id_vendor;
            return true;
        }
        return false;
    }

    public function readAll() {
        $query = "SELECT id_vendor, id_vendor as id, nama_vendor, kontak, kontak as telepon, alamat, email, created_at 
                  FROM " . $this->table_name . " ORDER BY nama_vendor ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id = null) {
        $targetId = $id ?? $this->id_vendor ?? $this->id;
        $query = "SELECT id_vendor, id_vendor as id, nama_vendor, kontak, kontak as telepon, alamat, email, created_at 
                  FROM " . $this->table_name . " WHERE id_vendor = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $targetId);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $this->id_vendor = $row['id_vendor'];
            $this->id = $row['id_vendor'];
            $this->nama_vendor = $row['nama_vendor'];
            $this->kontak = $row['kontak'];
            $this->telepon = $row['kontak'];
            $this->alamat = $row['alamat'];
            $this->email = $row['email'];
            return $row;
        }
        return false;
    }

    public function update($id = null) {
        $targetId = $id ?? $this->id_vendor ?? $this->id;
        $query = "UPDATE " . $this->table_name . "
                  SET nama_vendor=:nama_vendor, kontak=:kontak, alamat=:alamat, email=:email
                  WHERE id_vendor=:id";

        $stmt = $this->conn->prepare($query);
        $name = trim((string)$this->nama_vendor);
        $contact = trim((string)(!empty($this->kontak) ? $this->kontak : ($this->telepon ?? '')));
        $alamat = trim((string)($this->alamat ?? ''));
        $email = trim((string)($this->email ?? ''));

        $stmt->bindValue(':nama_vendor', $name);
        $stmt->bindValue(':kontak', $contact !== '' ? $contact : null);
        $stmt->bindValue(':alamat', $alamat !== '' ? $alamat : null);
        $stmt->bindValue(':email', $email !== '' ? $email : null);
        $stmt->bindValue(':id', $targetId);

        return $stmt->execute();
    }

    public function delete($id = null) {
        $targetId = $id ?? $this->id_vendor ?? $this->id;
        $query = "DELETE FROM " . $this->table_name . " WHERE id_vendor = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $targetId);
        return $stmt->execute();
    }
}
