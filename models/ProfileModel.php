<?php

require_once __DIR__ . '/../config/database.php';

class ProfileModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getForAccount($accountId, $profile)
    {
        if ($profile === 'mahasiswa') {
            $stmt = $this->db->prepare(
                "SELECT m.nama, m.nim AS identifier, a.email, a.status,
                        m.status_mahasiswa,
                        m.angkatan, m.semester, m.tahun_akademik,
                        ps.nama AS program_studi, ps.jenjang,
                        j.nama AS jurusan, k.nama AS kelas,
                        dp.nomor_telepon, dp.alamat, dp.tanggal_lahir
                   FROM mahasiswa m
                   JOIN akun a ON a.id = m.akun_id
                   JOIN program_studi ps ON ps.id = m.program_studi_id
                   JOIN jurusan j ON j.id = ps.jurusan_id
              LEFT JOIN kelas k ON k.id = m.kelas_id
              LEFT JOIN data_pribadi_mahasiswa dp ON dp.mahasiswa_id = m.id
                  WHERE a.id = :account_id
                  LIMIT 1"
            );
        } elseif ($profile === 'dosen') {
            $stmt = $this->db->prepare(
                "SELECT d.nama, d.nip AS identifier, a.email, a.status,
                        COALESCE((
                            SELECT GROUP_CONCAT(
                                       CASE r.nama
                                           WHEN 'pembimbing' THEN 'Pembimbing'
                                           WHEN 'penguji' THEN 'Penguji'
                                       END
                                       ORDER BY r.nama SEPARATOR ', '
                                   )
                              FROM akun_role ar
                              JOIN role r ON r.id = ar.role_id
                             WHERE ar.akun_id = a.id
                               AND r.nama IN ('pembimbing', 'penguji')
                        ), '-') AS peran
                   FROM dosen d
                   JOIN akun a ON a.id = d.akun_id
                  WHERE a.id = :account_id
                  LIMIT 1"
            );
        } else {
            return null;
        }

        $stmt->execute([':account_id' => (int) $accountId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        return $data === false ? null : $data;
    }
}
