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
     * Cari akun berdasar email / NIM / NIP, verifikasi password, dan kembalikan
     * data akun + nama dari tabel profil (dosen / komite / mahasiswa).
     *
     * Urutan pencocokan:
     *   1. email (akun.email)
     *   2. NIM   (mahasiswa.nim  JOIN akun)
     *   3. NIP   (dosen.nip      JOIN akun)
     */
    public function login($identifier, $password)
    {
        // 1. Coba cocokkan sebagai email
        $stmt = $this->db->prepare("SELECT * FROM akun WHERE email = :val LIMIT 1");
        $stmt->execute([':val' => $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Coba cocokkan sebagai NIM mahasiswa
        if (!$user) {
            $stmt = $this->db->prepare(
                "SELECT a.*
                   FROM akun a
                   JOIN mahasiswa m ON m.akun_id = a.id
                  WHERE m.nim = :val
                  LIMIT 1"
            );
            $stmt->execute([':val' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // 3. Coba cocokkan sebagai NIP dosen
        if (!$user) {
            $stmt = $this->db->prepare(
                "SELECT a.*
                   FROM akun a
                   JOIN dosen d ON d.akun_id = a.id
                  WHERE d.nip = :val
                  LIMIT 1"
            );
            $stmt->execute([':val' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }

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
        if (strtolower((string) $tipeProfil) === 'superadmin') {
            $stmt = $this->db->prepare('SELECT username AS nama FROM akun WHERE id = :akun_id LIMIT 1');
            $stmt->execute([':akun_id' => (int) $akunId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['nama'] ?? '';
        }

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
