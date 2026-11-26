<?php

class Grup9SidangSeeder extends Seeder
{
    private $mahasiswa = [
        [
            'nama_kelompok' => 'Pendaftaran Individu Alya',
            'nim' => '2507411001',
        ],
        [
            'nama_kelompok' => 'Pendaftaran Individu Fajar',
            'nim' => '2507411006',
        ],
    ];

    public function run()
    {
        $this->truncate('riwayat_penilaian');
        $this->truncate('penilaian_sidang');
        $this->truncate('peserta_sidang');
        $this->truncate('penguji_sidang');
        $this->truncate('sidang');
        $this->truncate('pendaftaran_sidang');

        foreach ($this->mahasiswa as $data) {
            $kelompokId = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = $this->idOf('pendaftaran', 'kelompok_id', $kelompokId);

            $stmt = $this->db->prepare(
                "UPDATE pendaftaran
                    SET status = 'diterima', catatan_admin = ?
                  WHERE id = ?"
            );
            $stmt->execute(['Pendaftaran diterima untuk pengajuan sidang demo.', $pendaftaranId]);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'kelompok_id' => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'jenis_sidang' => 'proposal',
                'percobaan_ke' => 1,
                'status' => 'diajukan',
            ]], false);
        }
    }
}
