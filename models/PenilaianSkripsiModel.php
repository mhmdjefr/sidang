<?php

require_once __DIR__ . '/../config/database.php';

class PenilaianSkripsiModel
{
    private $db;

    private $sorts = [
        'tanggal_asc' => 's.tanggal ASC, s.jam_mulai ASC, s.id ASC',
        'tanggal_desc' => 's.tanggal DESC, s.jam_mulai DESC, s.id DESC',
    ];

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getDosenIdByAkunId($akunId)
    {
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE akun_id = :akun_id LIMIT 1');
        $stmt->execute([':akun_id' => (int) $akunId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function countAll($dosenId, $search = '')
    {
        [$where, $params] = $this->buildWhere($dosenId, $search);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sidang s' . $where);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getAll($dosenId, $search = '', $sort = '', $limit = 10, $offset = 0)
    {
        [$where, $params] = $this->buildWhere($dosenId, $search);
        $orderBy = $this->sorts[$sort] ?? $this->sorts['tanggal_asc'];
        $stmt = $this->db->prepare(
            "SELECT s.id, s.lokasi, s.tanggal, s.jam_mulai, s.jam_selesai, s.status
               FROM sidang s
               {$where}
              ORDER BY {$orderBy}
              LIMIT :limit OFFSET :offset"
        );
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return [];
        }

        $sidangIds = array_column($rows, 'id');
        $pesertaBySidang = $this->getPesertaBySidangIds($sidangIds);
        $pengujiBySidang = $this->getPengujiBySidangIds($sidangIds);

        foreach ($rows as &$row) {
            $sidangId = (int) $row['id'];
            $row['peserta'] = $pesertaBySidang[$sidangId] ?? [];
            $row['penguji'] = $pengujiBySidang[$sidangId] ?? [];
            $row['hari_tanggal'] = $this->formatTanggal($row['tanggal']);
            $row['waktu'] = $this->formatWaktu($row['jam_mulai'], $row['jam_selesai']);
            [
                $row['status_label'],
                $row['status_class'],
                $row['input_nilai_bisa'],
            ] = $this->formatStatus(
                $row['status'],
                $row['tanggal'],
                $row['jam_mulai'],
                $row['jam_selesai']
            );
        }
        unset($row);

        return $rows;
    }

    private function buildWhere($dosenId, $search)
    {
        $where = " WHERE s.jenis_sidang = 'skripsi'
                    AND EXISTS (
                        SELECT 1
                          FROM penguji_sidang pj
                         WHERE pj.sidang_id = s.id
                           AND pj.dosen_id = :dosen_id
                           AND pj.peran_penguji IN ('ketua_penguji', 'anggota_1', 'anggota_2')
                    )";
        $params = [':dosen_id' => (int) $dosenId];

        if ($search !== '') {
            $where .= " AND (
                            s.lokasi LIKE :q_lokasi
                            OR EXISTS (
                                SELECT 1
                                  FROM peserta_sidang ps
                                  JOIN mahasiswa m ON m.id = ps.mahasiswa_id
                                 WHERE ps.sidang_id = s.id
                                   AND (m.nama LIKE :q_nama OR m.nim LIKE :q_nim)
                            )
                            OR EXISTS (
                                SELECT 1
                                  FROM peserta_sidang ps
                                  JOIN kelompok k ON k.id = ps.kelompok_id
                                 WHERE ps.sidang_id = s.id
                                   AND k.nama_kelompok LIKE :q_kelompok
                            )
                        )";
            $like = '%' . $search . '%';
            $params += [
                ':q_lokasi' => $like,
                ':q_nama' => $like,
                ':q_nim' => $like,
                ':q_kelompok' => $like,
            ];
        }

        return [$where, $params];
    }

    private function getPesertaBySidangIds(array $sidangIds)
    {
        $params = [];
        $in = $this->inClause($sidangIds, 'peserta', $params);
        $stmt = $this->db->prepare(
            "SELECT ps.sidang_id,
                    m.nama,
                    m.nim,
                    CONCAT(prodi.nama, ' (', prodi.kode, ')') AS program_studi,
                    COALESCE(kelas.nama, '') AS kelas
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas ON kelas.id = m.kelas_id
              WHERE ps.sidang_id IN ({$in})
              ORDER BY ps.sidang_id, m.nama, m.id"
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        $bySidang = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bySidang[(int) $row['sidang_id']][] = $row;
        }

        return $bySidang;
    }

    private function getPengujiBySidangIds(array $sidangIds)
    {
        $params = [];
        $in = $this->inClause($sidangIds, 'penguji', $params);
        $stmt = $this->db->prepare(
            "SELECT pj.sidang_id,
                    pj.peran_penguji,
                    d.nama,
                    d.nip,
                    CASE pj.peran_penguji
                        WHEN 'ketua_penguji' THEN 'Ketua Penguji'
                        WHEN 'anggota_1' THEN 'Anggota Penguji 1'
                        WHEN 'anggota_2' THEN 'Anggota Penguji 2'
                        ELSE 'Penguji'
                    END AS label_peran
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE pj.sidang_id IN ({$in})
              ORDER BY pj.sidang_id,
                       FIELD(pj.peran_penguji, 'ketua_penguji', 'anggota_1', 'anggota_2'),
                       pj.id"
        );
        $this->bindParams($stmt, $params);
        $stmt->execute();

        $bySidang = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bySidang[(int) $row['sidang_id']][] = $row;
        }

        return $bySidang;
    }

    private function inClause(array $ids, $prefix, array &$params)
    {
        $placeholders = [];
        foreach (array_values($ids) as $index => $id) {
            $placeholder = ':' . $prefix . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = (int) $id;
        }

        return implode(', ', $placeholders);
    }

    private function bindParams($stmt, array $params)
    {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private function formatTanggal($tanggal)
    {
        $timestamp = strtotime((string) $tanggal);
        if ($timestamp === false) {
            return '-';
        }

        $hari = [0 => 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $hari[(int) date('w', $timestamp)] . ', ' . date('j', $timestamp) . ' '
            . $bulan[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    }

    private function formatWaktu($mulai, $selesai)
    {
        $awal = strtotime((string) $mulai);
        $akhir = strtotime((string) $selesai);
        if ($awal === false) {
            return '-';
        }

        $waktu = date('H:i', $awal);
        if ($akhir !== false) {
            $waktu .= ' - ' . date('H:i', $akhir);
        }

        return $waktu . ' WIB';
    }

    private function formatStatus($status, $tanggal, $jamMulai, $jamSelesai)
    {
        $status = strtolower(trim((string) $status));

        if ($status === 'dibatalkan') {
            return ['Dibatalkan', 'badge-nonaktif', false];
        }
        if ($status === 'selesai') {
            return ['Selesai', 'badge-selesai', false];
        }

        $mulai = $this->parseWaktuSidang($tanggal, $jamMulai);
        $selesai = $this->parseWaktuSidang($tanggal, $jamSelesai);
        if ($selesai <= $mulai) {
            throw new UnexpectedValueException('Rentang waktu sidang tidak valid.');
        }

        $sekarang = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        if ($sekarang < $mulai) {
            return ['Terjadwal', 'badge-terjadwal', false];
        }
        if ($sekarang < $selesai) {
            return ['Berlangsung', 'badge-berlangsung', true];
        }

        return ['Selesai', 'badge-selesai', false];
    }

    private function parseWaktuSidang($tanggal, $waktu)
    {
        $jadwal = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            trim((string) $tanggal . ' ' . (string) $waktu),
            new DateTimeZone('Asia/Jakarta')
        );
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $jadwal === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            throw new UnexpectedValueException('Tanggal atau waktu sidang tidak valid.');
        }

        return $jadwal;
    }
}