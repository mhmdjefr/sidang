<?php
class PendaftaranSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran');

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);
        $dosenId = $this->idOf('dosen', 'nip', $nipAndi);

        $rows = [];

        // Pendaftaran kelompok (kelompok_id NOT NULL sesuai skema)
        $rows[] = [
            'kelompok_id'       => $kelompokId,
            'pilihan_dosen_id'  => $dosenId,
            'tanggal_pengajuan' => null,
            'status'            => 'draft',
            'catatan_admin'     => null,
        ];

        $this->insert('pendaftaran', $rows, false);
    }
}

class PendaftaranPembahasanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran_pembahasan');

        $periodeId = $this->idWhere('periode_akademik', [
            'tahun_ajaran' => '2026/2027',
            'semester'     => 'ganjil',
        ]);
        $kelompokId = $this->idWhere('kelompok', [
            'periode_akademik_id' => $periodeId,
            'nama_kelompok'       => 'Kelompok Demo Pendaftaran 2026',
        ]);

        $rows = [];

        // Pendaftaran kelompok: draft oleh Bima (ketua)
        $bima = $this->idOf('mahasiswa', 'nim', '2507411002');

        $rows[] = [
            'pendaftaran_id' => $this->idWhere('pendaftaran', ['kelompok_id' => $kelompokId]),
            'kelompok_id'    => $kelompokId,
            'mahasiswa_id'   => $bima,
            'pembahasan_id'  => $this->idWhere('pembahasan', ['mahasiswa_id' => $bima]),
        ];

        $this->insert('pendaftaran_pembahasan', $rows, false);
    }
}

class Grup6PendaftaranSeeder extends Seeder
{
    public function run()
    {
        (new PendaftaranSeederComponent())->run();
        (new PendaftaranPembahasanSeederComponent())->run();
    }
}