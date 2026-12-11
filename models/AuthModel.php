<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/PasswordPolicy.php';

class AuthModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Cari akun berdasar email, NIP, atau NIM, lalu verifikasi password.
     */
    public function login($identifier, $password)
    {
        // 1. Coba cocokkan sebagai email
        $stmt = $this->db->prepare("SELECT * FROM akun WHERE email = :val LIMIT 1");
        $stmt->execute([':val' => $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Cocokkan NIP langsung dengan profil dosen.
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

        // 3. Cocokkan NIM melalui profil mahasiswa.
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

        if ($user && password_verify($password, $user['password'])) {
            // Ambil nama dari tabel profil yang sesuai
            $user['nama'] = $this->getNamaProfil($user['id'], $user['tipe_profil']);
            return $user;
        }

        return false;
    }

    public function changePassword($accountId, $password)
    {
        $validationError = PasswordPolicy::validate($password);
        if ($validationError !== null) {
            throw new InvalidArgumentException($validationError);
        }

        $stmt = $this->db->prepare(
            'UPDATE akun
                SET password = :password, password_must_change = 0
              WHERE id = :id'
        );
        $stmt->execute([
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':id' => (int) $accountId,
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Password akun tidak berhasil diperbarui.');
        }
    }

    public function requiresPasswordChange($accountId)
    {
        $stmt = $this->db->prepare(
            'SELECT password_must_change FROM akun WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int) $accountId]);

        return (bool) $stmt->fetchColumn();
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
