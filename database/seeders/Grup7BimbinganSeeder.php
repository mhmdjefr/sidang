<?php

class Grup7BimbinganSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('persetujuan_pembimbing');
        $this->truncate('bimbingan');
        $this->truncate('jadwal_bimbingan');
        $this->truncate('dosen_pembimbing_kelompok');
        $this->truncate('aturan_tahap');

        $this->insert('aturan_tahap', [
            [
                'tahap' => 'proposal',
                'minimal_bimbingan' => 1,
                'jeda_bulan_setelah_proposal' => null,
            ],
            [
                'tahap' => 'skripsi',
                'minimal_bimbingan' => 1,
                'jeda_bulan_setelah_proposal' => 0,
            ],
        ], false);

        $mahasiswa = [
            [
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'nim' => '2507411001',
                'nip' => '20390144503122011',
                'tahap' => 'proposal',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '09:00:00',
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Alya',
                'nim' => '2507411001',
                'nip' => '20390144503122011',
                'tahap' => 'skripsi',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'nim' => '2507411006',
                'nip' => '20390144503122022',
                'tahap' => 'proposal',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '10:00:00',
                'jam_selesai' => '11:00:00',
            ],
            [
                'nama_kelompok' => 'Pendaftaran Individu Fajar',
                'nim' => '2507411006',
                'nip' => '20390144503122022',
                'tahap' => 'skripsi',
                'tanggal' => date('Y-m-d'),
                'jam_mulai' => '16:00:00',
                'jam_selesai' => '17:00:00',
            ],
        ];
        $kelompokDenganPembimbing = [];

        foreach ($mahasiswa as $data) {
            $kelompokId = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $dosenId = $this->idOf('dosen', 'nip', $data['nip']);

            if (!isset($kelompokDenganPembimbing[$kelompokId])) {
                $this->insert('dosen_pembimbing_kelompok', [[
                    'kelompok_id' => $kelompokId,
                    'dosen_id' => $dosenId,
                    'tanggal_penugasan' => date('Y-m-d'),
                    'status' => 'aktif',
                ]], false);
                $kelompokDenganPembimbing[$kelompokId] = true;
            }

            $this->insert('jadwal_bimbingan', [[
                'dosen_id' => $dosenId,
                'tanggal' => $data['tanggal'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'tempat' => 'Ruang Bimbingan TIK',
                'kuota_bimbingan' => 1,
                'status' => 'tersedia',
            ]], false);
            $jadwalId = $this->db->lastInsertId();

            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId, 
                'mahasiswa_id' => $mahasiswaId,
                'tahap' => $data['tahap'],
                'status' => 'selesai',
            ]], false);

            $this->insert('persetujuan_pembimbing', [[
                'kelompok_id' => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'tahap' => $data['tahap'],
                'dosen_id' => $dosenId,
                'status' => 'disetujui',
                'catatan' => 'Persetujuan data demo seeder.',
            ]], false);
        }
    }
}
