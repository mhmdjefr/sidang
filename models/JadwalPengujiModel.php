<?php

require_once __DIR__ . '/../config/database.php';

class JadwalPengujiModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Ambil ID dosen berdasarkan akun yang sedang login.
     */
    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $dosenId = $stmt->fetchColumn();

        return $dosenId === false ? null : (int) $dosenId;
    }

    public function getStats($akunId, $tanggalMulai, $tanggalSelesai)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT s.id) AS agenda_minggu_ini,
                    COUNT(DISTINCT CASE
                        WHEN s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal') THEN s.id
                    END) AS seminar_proposal,
                    COUNT(DISTINCT CASE
                        WHEN s.jenis_sidang = 'skripsi' THEN s.id
                    END) AS sidang_skripsi
               FROM sidang s
               JOIN penguji_sidang pj ON pj.sidang_id = s.id
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE d.akun_id = :akun_id
                AND s.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai"
        );
        $stmt->execute([
            ':akun_id' => (int) $akunId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'agenda_minggu_ini' => (int) $stats['agenda_minggu_ini'],
            'seminar_proposal' => (int) $stats['seminar_proposal'],
            'sidang_skripsi' => (int) $stats['sidang_skripsi'],
        ];
    }

    public function getEventsByMonth($akunId, $tanggalMulai, $tanggalSelesai)
    {
        return $this->fetchEvents(
            $akunId,
            's.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai',
            [
                ':tanggal_mulai' => $tanggalMulai,
                ':tanggal_selesai' => $tanggalSelesai,
            ]
        );
    }

    public function getUpcoming($akunId, $tanggalMulai, $limit = 5)
    {
        $events = $this->fetchEvents(
            $akunId,
            's.tanggal >= :tanggal_mulai',
            [':tanggal_mulai' => $tanggalMulai]
        );

        return array_slice($events, 0, max(0, (int) $limit));
    }

    private function fetchEvents($akunId, $dateCondition, array $dateParams)
    {
        $stmt = $this->db->prepare(
            "SELECT s.id AS sidang_id,
                    s.tanggal,
                    TIME_FORMAT(s.jam_mulai, '%H:%i') AS jam_mulai,
                    TIME_FORMAT(s.jam_selesai, '%H:%i') AS jam_selesai,
                    s.lokasi,
                    s.jenis_sidang,
                    s.status,
                    own_pj.peran_penguji,
                    panel_pj.peran_penguji AS peran_panel,
                    panel_d.nama AS nama_panel,
                    m.id AS mahasiswa_id,
                    m.nama AS nama_mahasiswa,
                    m.nim,
                    prodi.nama AS program_studi,
                    kelas.nama AS nama_kelas,
                    pembahasan.judul,
                    pembahasan.sub_judul
               FROM sidang s
               JOIN penguji_sidang own_pj ON own_pj.sidang_id = s.id
               JOIN dosen d ON d.id = own_pj.dosen_id
               JOIN peserta_sidang peserta ON peserta.sidang_id = s.id
               JOIN mahasiswa m ON m.id = peserta.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas ON kelas.id = m.kelas_id
               LEFT JOIN pendaftaran_sidang pendaftaran_sidang
                      ON pendaftaran_sidang.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pendaftaran_pembahasan
                      ON pendaftaran_pembahasan.pendaftaran_id = pendaftaran_sidang.pendaftaran_id
                     AND pendaftaran_pembahasan.mahasiswa_id = m.id
               LEFT JOIN pembahasan
                      ON pembahasan.id = pendaftaran_pembahasan.pembahasan_id
               LEFT JOIN penguji_sidang panel_pj ON panel_pj.sidang_id = s.id
               LEFT JOIN dosen panel_d ON panel_d.id = panel_pj.dosen_id
              WHERE d.akun_id = :akun_id
                AND {$dateCondition}
           ORDER BY s.tanggal, s.jam_mulai, s.id, m.nama, panel_pj.peran_penguji"
        );
        $stmt->bindValue(':akun_id', (int) $akunId, PDO::PARAM_INT);
        foreach ($dateParams as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $events = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sidangId = (int) $row['sidang_id'];
            if (!isset($events[$sidangId])) {
                [$jenisLabel, $jenisClass] = $this->sidangType($row['jenis_sidang']);

                $events[$sidangId] = [
                    'id' => $sidangId,
                    'tanggal' => $row['tanggal'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                    'lokasi' => $row['lokasi'],
                    'jenis_sidang' => $row['jenis_sidang'],
                    'jenis_label' => $jenisLabel,
                    'jenis_class' => $jenisClass,
                    'status' => $row['status'],
                    'status_label' => $this->statusLabel($row['status']),
                    'peran_penguji' => $row['peran_penguji'],
                    'peran_label' => $this->roleLabel($row['peran_penguji']),
                    'judul' => $row['judul'] ?? '',
                    'sub_judul' => $row['sub_judul'] ?? '',
                    'peserta' => [],
                    'dewan_penguji' => [],
                ];
            }

            if ($row['mahasiswa_id'] !== null) {
                $mahasiswaId = (int) $row['mahasiswa_id'];
                $events[$sidangId]['peserta'][$mahasiswaId] = [
                    'nama' => $row['nama_mahasiswa'],
                    'nim' => $row['nim'],
                    'program_studi' => $row['program_studi'],
                    'kelas' => $row['nama_kelas'] ?? '',
                ];
            }

            if ($row['nama_panel'] !== null && $row['peran_panel'] !== null) {
                $events[$sidangId]['dewan_penguji'][$row['peran_panel']] = [
                    'nama' => $row['nama_panel'],
                    'peran' => $this->roleLabel($row['peran_panel']),
                ];
            }
        }

        foreach ($events as &$event) {
            $event['peserta'] = array_values($event['peserta']);
            $event['dewan_penguji'] = array_values($event['dewan_penguji']);
        }
        unset($event);

        return array_values($events);
    }

    private function sidangType($jenis)
    {
        $jenis = strtolower((string) $jenis);

        if (in_array($jenis, ['proposal', 'sempro', 'seminar_proposal'], true)) {
            return ['Seminar Proposal', 'proposal'];
        }

        if ($jenis === 'skripsi') {
            return ['Sidang Skripsi', 'skripsi'];
        }

        return [ucwords(str_replace('_', ' ', $jenis)), 'lainnya'];
    }

    private function roleLabel($role)
    {
        $role = strtolower((string) $role);
        if (preg_match('/^penguji_([0-9]+)$/', $role, $matches)) {
            return 'Penguji ' . $matches[1];
        }

        return ucwords(str_replace('_', ' ', $role));
    }

    private function statusLabel($status)
    {
        $labels = [
            'terjadwal' => 'Terjadwal',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
        $status = strtolower((string) $status);

        return $labels[$status] ?? ucwords(str_replace('_', ' ', $status));
    }
}
