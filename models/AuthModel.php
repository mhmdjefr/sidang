<?php

require_once __DIR__ . '/../config/database.php';

class AuthModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Cari akun berdasar email, verifikasi password, dan kembalikan
     * data akun + nama dari tabel profil (dosen / komite / mahasiswa).
     */
    public function login($email, $password)
    {
        $query = "SELECT * FROM akun WHERE email = :email";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Ambil nama dari tabel profil yang sesuai
            $user['nama'] = $this->getNamaProfil($user['id'], $user['tipe_profil']);
            return $user;
        }

        return false;
    }

    /**
     * Ambil nama dari tabel profil berdasar akun_id dan tipe_profil.
     */
    private function getNamaProfil($akunId, $tipeProfil)
    {
        $table = match (strtolower($tipeProfil)) {
            'dosen'     => 'dosen',
            'komite'    => 'komite',
            'mahasiswa' => 'mahasiswa',
            default     => null,
        };

        if ($table === null) {
            return '';
        }

        $stmt = $this->db->prepare("SELECT nama FROM {$table} WHERE akun_id = :akun_id LIMIT 1");
        $stmt->bindParam(':akun_id', $akunId);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row['nama'] ?? '';
    }
}
