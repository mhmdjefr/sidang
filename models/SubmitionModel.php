<?php

require_once __DIR__ . '/../config/database.php';

use Ramsey\Uuid\Uuid;

class SubmitionModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAll()
    {
        $stmt = $this->db->query("SELECT * FROM submition ORDER BY mahasiswa ASC");
        return $stmt->fetchAll();
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM submition WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create($data)
    {
        $id = Uuid::uuid4()->toString();

        $stmt = $this->db->prepare("INSERT INTO submition (id, mahasiswa, title, background_of_title, lecturer, note) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $data['mahasiswa'], $data['title'], $data['background_of_title'], $data['lecturer'], $data['note']]);

        return $id;
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE submition SET mahasiswa = ?, title = ?, background_of_title = ?, lecturer = ?, note = ? WHERE id = ?");
        return $stmt->execute([$data['mahasiswa'], $data['title'], $data['background_of_title'], $data['lecturer'], $data['note'], $id]);
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM submition WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
