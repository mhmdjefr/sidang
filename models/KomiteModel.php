<?php

require_once __DIR__ . '/../config/database.php';

use Ramsey\Uuid\Uuid;

class KomiteModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAll($search = null)
    {
        if ($search === null || $search === '') {
            $stmt = $this->db->query("SELECT * FROM komite ORDER BY nama ASC");
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare("SELECT * FROM komite WHERE nama LIKE ? ORDER BY nama ASC");
        $stmt->execute(['%' . $search . '%']);
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM komite WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create($data)
    {
        $id = Uuid::uuid4()->toString();

        $stmt = $this->db->prepare("INSERT INTO komite (id, nama) VALUES (?, ?)");
        $stmt->execute([$id, $data['nama']]);

        return $id;
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE komite SET nama = ? WHERE id = ?");
        return $stmt->execute([$data['nama'], $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM komite WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
