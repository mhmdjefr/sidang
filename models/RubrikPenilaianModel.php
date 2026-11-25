<?php

require_once __DIR__ . '/../config/database.php';

class RubrikPenilaianModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function countAll($jenisSidang, $search = '')
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM versi_kriteria v
             WHERE v.jenis_sidang = ? AND v.nama LIKE ?"
        );
        $stmt->execute([$jenisSidang, '%' . $search . '%']);

        return (int) $stmt->fetchColumn();
    }

    public function getAll($jenisSidang, $search = '', $limit = 10, $offset = 0)
    {
        $stmt = $this->db->prepare(
            "SELECT v.id,
                    v.nama,
                    v.periode_akademik_id,
                    CONCAT(p.semester, ' ', p.tahun_ajaran) AS periode,
                    DATE_FORMAT(v.dikunci_pada, '%Y-%m-%d') AS dikunci_pada,
                    v.dikunci,
                    CASE
                        WHEN v.dikunci = 0
                         AND (v.dikunci_pada IS NULL OR DATE(v.dikunci_pada) >= CURDATE()) THEN 1
                        ELSE 0
                    END AS boleh_hapus,
                    CASE
                        WHEN v.dikunci = 0
                         AND (v.dikunci_pada IS NULL OR DATE(v.dikunci_pada) >= CURDATE()) THEN 1
                        ELSE 0
                    END AS boleh_ubah
             FROM versi_kriteria v
             JOIN periode_akademik p ON p.id = v.periode_akademik_id
             WHERE v.jenis_sidang = ? AND v.nama LIKE ?
             ORDER BY p.tanggal_mulai DESC, v.id DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->bindValue(1, $jenisSidang, PDO::PARAM_STR);
        $stmt->bindValue(2, '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(3, (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(4, (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id, $jenisSidang)
    {
        $stmt = $this->db->prepare(
            "SELECT v.id,
                    v.nama,
                    v.periode_akademik_id,
                    CONCAT(p.semester, ' ', p.tahun_ajaran) AS periode,
                    DATE_FORMAT(v.dikunci_pada, '%Y-%m-%d') AS dikunci_pada,
                    v.dikunci,
                    CASE
                        WHEN v.dikunci = 0
                         AND (v.dikunci_pada IS NULL OR DATE(v.dikunci_pada) >= CURDATE()) THEN 1
                        ELSE 0
                    END AS boleh_hapus,
                    CASE
                        WHEN v.dikunci = 0
                         AND (v.dikunci_pada IS NULL OR DATE(v.dikunci_pada) >= CURDATE()) THEN 1
                        ELSE 0
                    END AS boleh_ubah
             FROM versi_kriteria v
             JOIN periode_akademik p ON p.id = v.periode_akademik_id
             WHERE v.id = ? AND v.jenis_sidang = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $id, $jenisSidang]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getKriteriaByVersi($versiId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, nama, deskripsi, deskripsi AS jenis,
                    batas_bawah, batas_atas, bobot
             FROM kriteria_nilai
             WHERE versi_kriteria_id = ?
             ORDER BY id ASC"
        );
        $stmt->execute([(int) $versiId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getKriteriaById($versiId, $kriteriaId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, versi_kriteria_id, nama, deskripsi, deskripsi AS jenis,
                    batas_bawah, batas_atas, bobot
             FROM kriteria_nilai
             WHERE versi_kriteria_id = ? AND id = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $versiId, (int) $kriteriaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function getJenisKriteria($jenisSidang)
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT TRIM(k.deskripsi) AS jenis
             FROM kriteria_nilai k
             JOIN versi_kriteria v ON v.id = k.versi_kriteria_id
             WHERE v.jenis_sidang = ?
               AND k.deskripsi IS NOT NULL
               AND TRIM(k.deskripsi) <> ''
             ORDER BY jenis ASC"
        );
        $stmt->execute([$jenisSidang]);

        // Kategori awal memungkinkan rubrik skripsi baru diisi sebelum ada deskripsi tersimpan.
        $jenis = $jenisSidang === 'skripsi'
            ? ['Tata Tulis Laporan', 'Keterampilan', 'Etika Kerja']
            : [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $tersimpan) {
            if (!in_array($tersimpan, $jenis, true)) {
                $jenis[] = $tersimpan;
            }
        }
        sort($jenis, SORT_NATURAL | SORT_FLAG_CASE);

        return array_map(static function ($nama) {
            return ['jenis' => $nama];
        }, $jenis);
    }

    public function getTotalBobot($versiId)
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(bobot), 0) FROM kriteria_nilai WHERE versi_kriteria_id = ?'
        );
        $stmt->execute([(int) $versiId]);

        return (float) $stmt->fetchColumn();
    }

    public function createKriteria($versiId, $jenisSidang, array $data)
    {
        $this->db->beginTransaction();

        try {
            if (!$this->versiDapatDiubah($versiId, $jenisSidang)) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "INSERT INTO kriteria_nilai
                    (versi_kriteria_id, nama, deskripsi, batas_bawah, batas_atas, bobot)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                (int) $versiId,
                $data['nama'],
                $data['deskripsi'],
                $data['batas_bawah'] ?? 0,
                $data['batas_atas'] ?? 100,
                $jenisSidang === 'skripsi' ? 1 : $data['bobot'],
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateKriteria($versiId, $kriteriaId, $jenisSidang, array $data)
    {
        $this->db->beginTransaction();

        try {
            if (!$this->versiDapatDiubah($versiId, $jenisSidang)) {
                $this->db->rollBack();
                return false;
            }

            $bobot = $jenisSidang === 'skripsi' ? 1 : $data['bobot'];
            if (array_key_exists('batas_bawah', $data) && array_key_exists('batas_atas', $data)) {
                $stmt = $this->db->prepare(
                    "UPDATE kriteria_nilai
                     SET nama = ?, deskripsi = ?, batas_bawah = ?, batas_atas = ?, bobot = ?
                     WHERE versi_kriteria_id = ? AND id = ?"
                );
                $stmt->execute([
                    $data['nama'],
                    $data['deskripsi'],
                    $data['batas_bawah'],
                    $data['batas_atas'],
                    $bobot,
                    (int) $versiId,
                    (int) $kriteriaId,
                ]);
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE kriteria_nilai
                     SET nama = ?, deskripsi = ?, bobot = ?
                     WHERE versi_kriteria_id = ? AND id = ?"
                );
                $stmt->execute([
                    $data['nama'],
                    $data['deskripsi'],
                    $bobot,
                    (int) $versiId,
                    (int) $kriteriaId,
                ]);
            }

            if ($stmt->rowCount() === 0 && $this->getKriteriaById($versiId, $kriteriaId) === null) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteKriteria($versiId, $kriteriaId, $jenisSidang)
    {
        $this->db->beginTransaction();

        try {
            if (!$this->versiDapatDiubah($versiId, $jenisSidang)) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'DELETE FROM kriteria_nilai WHERE versi_kriteria_id = ? AND id = ?'
            );
            $stmt->execute([(int) $versiId, (int) $kriteriaId]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function versiDapatDiubah($versiId, $jenisSidang)
    {
        $stmt = $this->db->prepare(
            "SELECT dikunci,
                    CASE
                        WHEN dikunci_pada IS NULL OR DATE(dikunci_pada) >= CURDATE() THEN 1
                        ELSE 0
                    END AS belum_tenggat
             FROM versi_kriteria
             WHERE id = ? AND jenis_sidang = ?
             FOR UPDATE"
        );
        $stmt->execute([(int) $versiId, $jenisSidang]);
        $versi = $stmt->fetch(PDO::FETCH_ASSOC);

        return $versi !== false
            && (int) $versi['dikunci'] === 0
            && (int) $versi['belum_tenggat'] === 1;
    }

    public function getPeriodeList()
    {
        $stmt = $this->db->query(
            "SELECT id, CONCAT(semester, ' ', tahun_ajaran) AS periode
             FROM periode_akademik
             ORDER BY tanggal_mulai DESC, id DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($jenisSidang, array $data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO versi_kriteria
                (periode_akademik_id, jenis_sidang, nama, status, dikunci, dikunci_pada)
             VALUES (?, ?, ?, 'draft', 0, ?)"
        );

        return $stmt->execute([
            (int) $data['periode_akademik_id'],
            $jenisSidang,
            $data['nama'],
            $data['dikunci_pada'],
        ]);
    }

    public function update($id, $jenisSidang, array $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE versi_kriteria
             SET periode_akademik_id = ?, nama = ?, dikunci_pada = ?
             WHERE id = ? AND jenis_sidang = ?"
        );

        return $stmt->execute([
            (int) $data['periode_akademik_id'],
            $data['nama'],
            $data['dikunci_pada'],
            (int) $id,
            $jenisSidang,
        ]);
    }

    public function delete($id, $jenisSidang)
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT dikunci,
                        CASE
                            WHEN dikunci_pada IS NULL OR DATE(dikunci_pada) >= CURDATE() THEN 1
                            ELSE 0
                        END AS boleh_hapus
                 FROM versi_kriteria
                 WHERE id = ? AND jenis_sidang = ?
                 FOR UPDATE"
            );
            $stmt->execute([(int) $id, $jenisSidang]);
            $rubrik = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($rubrik === false || !(int) $rubrik['boleh_hapus'] || (int) $rubrik['dikunci'] === 1) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare('DELETE FROM kriteria_nilai WHERE versi_kriteria_id = ?');
            $stmt->execute([(int) $id]);

            $stmt = $this->db->prepare(
                "DELETE FROM versi_kriteria
                 WHERE id = ? AND jenis_sidang = ? AND dikunci = 0
                   AND (dikunci_pada IS NULL OR DATE(dikunci_pada) >= CURDATE())"
            );
            $stmt->execute([(int) $id, $jenisSidang]);

            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}