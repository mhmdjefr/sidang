<?php
class JadwalBimbinganSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('persetujuan_pembimbing');
        $this->truncate('logbook_mahasiswa');
        $this->truncate('bimbingan');
        $this->truncate('jadwal_bimbingan');

        $dosenAndi = $this->idOf('dosen', 'nip', '20390144503122011');
        $dosenBudi  = $this->idOf('dosen', 'nip', '20390144503122022');

        //proposal
        $tanggalDosenBudi = ['2026-09-21', '2026-09-24', '2026-09-28'];
        foreach ($tanggalDosenBudi as $tanggal) {
            $this->insert('jadwal_bimbingan', [[
                'dosen_id'        => $dosenBudi,
                'tanggal'         => $tanggal,
                'jam_mulai'       => '09:00:00',
                'jam_selesai'     => '10:30:00',
                'tempat'          => 'Ruang Bimbingan Proposal TIK',
                'kuota_bimbingan' => 2,
                'status'          => 'tersedia',
            ]], false);
        }

        $tanggalDosenAndi = ['2026-09-21', '2026-09-24', '2026-09-28'];
        foreach ($tanggalDosenAndi as $tanggal) {
            $this->insert('jadwal_bimbingan', [[
                'dosen_id'        => $dosenAndi,
                'tanggal'         => $tanggal,
                'jam_mulai'       => '09:00:00',
                'jam_selesai'     => '18:30:00',
                'tempat'          => 'Ruang Bimbingan Proposal TIK',
                'kuota_bimbingan' => 7,
                'status'          => 'tersedia',
            ]], false);
        }

        
        // skripsi - andi
        $tanggalSkripsi = [
            '2026-10-15', '2026-10-19', '2026-10-22', '2026-10-26', '2026-10-29',
            '2026-11-02', '2026-11-05', '2026-11-09', '2026-11-12', '2026-11-16',
        ];
        foreach ($tanggalSkripsi as $tanggal) {
            $this->insert('jadwal_bimbingan', [[
                'dosen_id'        => $dosenAndi,
                'tanggal'         => $tanggal,
                'jam_mulai'       => '13:00:00',
                'jam_selesai'     => '17:30:00',
                'tempat'          => 'Ruang Bimbingan Skripsi TIK',
                'kuota_bimbingan' => 3,
                'status'          => 'tersedia',
            ]], false);
        }
    }
}

class BimbinganSeederComponent extends Seeder
{
    public function run()
    {
        $dosenAndi = $this->idOf('dosen', 'nip', '20390144503122011');
        $dosenBudi  = $this->idOf('dosen', 'nip', '20390144503122022');  
        $nimAndi = ['2507411001','2507411002','2507411003','2507411004','2507411005','2507411008'];      

        foreach ($nimAndi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenAndi,
                'tanggal'  => '2026-09-21',
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $mahasiswaId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        foreach ($nimAndi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenAndi,
                'tanggal'  => '2026-09-24',
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $mahasiswaId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        foreach ($nimAndi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenAndi,
                'tanggal'  => '2026-09-28',
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $mahasiswaId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        //budi
        $indahId = $this->idOf('mahasiswa', 'nim', '2507411009');
        $jokoId = $this->idOf('mahasiswa', 'nim', '2507411010');
        $tanggalDosenBudi = ['2026-09-21', '2026-09-24', '2026-09-28'];
        
        foreach ($tanggalDosenBudi as $tanggal) {
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenBudi,
                'tanggal'  => $tanggal,
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $indahId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        foreach ($tanggalDosenBudi as $tanggal) {
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenBudi,
                'tanggal'  => $tanggal,
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $jokoId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        //skripsi
        $nimSkripsi = ['2507411001','2507411002','2507411008'];
        $tanggalSkripsi = [
            '2026-10-15', '2026-10-19', '2026-10-22', '2026-10-26', '2026-10-29',
            '2026-11-02', '2026-11-05', '2026-11-09', '2026-11-12', '2026-11-16',
        ];

        foreach ($nimSkripsi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            foreach ($tanggalSkripsi as $tanggal) {
                $jadwalId = $this->idWhere('jadwal_bimbingan', [
                    'dosen_id' => $dosenAndi,
                    'tanggal'  => $tanggal,
                ]);
                $this->insert('bimbingan', [[
                    'jadwal_bimbingan_id' => $jadwalId,
                    'mahasiswa_id'        => $mahasiswaId,
                    'tahap'               => 'skripsi',
                    'status'              => 'selesai',
                ]], false);
            }
        }
    }
}

class LogbookMahasiswaSeederComponent extends Seeder
{
    public function run()
    {
        $logProposal = [
            '2026-09-21' => ['materi' => 'Latar Belakang',     'capaian' => 'Bab Satu'],
            '2026-09-24' => ['materi' => 'Tinjauan Pustaka',   'capaian' => 'Bab Dua'],
            '2026-09-28' => ['materi' => 'Metodologi Sistem',  'capaian' => 'Bab Tiga'],
            '2026-10-05' => ['materi' => 'Latar Belakang',     'capaian' => 'Bab Satu'],
            '2026-10-08' => ['materi' => 'Tinjauan Pustaka',   'capaian' => 'Bab Dua'],
            '2026-10-12' => ['materi' => 'Metodologi Sistem',  'capaian' => 'Bab Tiga'],
        ];

        $logSkripsi = [
            '2026-10-15' => ['materi' => 'Analisis Kebutuhan',  'capaian' => 'Dokumen Analisis'],
            '2026-10-19' => ['materi' => 'Desain Sistem',       'capaian' => 'Diagram Sistem'],
            '2026-10-22' => ['materi' => 'Struktur Database',   'capaian' => 'Skema Tabel'],
            '2026-10-26' => ['materi' => 'Antarmuka Pengguna',  'capaian' => 'Desain UI'],
            '2026-10-29' => ['materi' => 'Implementasi Modul',  'capaian' => 'Kode Modul'],
            '2026-11-02' => ['materi' => 'Integrasi API',       'capaian' => 'Endpoint Siap'],
            '2026-11-05' => ['materi' => 'Pengujian Sistem',    'capaian' => 'Hasil Uji'],
            '2026-11-09' => ['materi' => 'Evaluasi Kinerja',    'capaian' => 'Laporan Evaluasi'],
            '2026-11-12' => ['materi' => 'Revisi Naskah',       'capaian' => 'Naskah Rapi'],
            '2026-11-16' => ['materi' => 'Finalisasi Laporan',  'capaian' => 'Siap Sidang'],
        ];

        $stmt = $this->db->query(
            "SELECT b.id AS bimbingan_id, b.tahap, jb.tanggal
               FROM bimbingan b
               JOIN jadwal_bimbingan jb ON jb.id = b.jadwal_bimbingan_id
              ORDER BY b.id"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $map = $row['tahap'] === 'proposal' ? $logProposal : $logSkripsi;
            if (!isset($map[$row['tanggal']])) {
                continue;
            }

            $item = $map[$row['tanggal']];
            $this->insert('logbook_mahasiswa', [[
                'bimbingan_id'      => $row['bimbingan_id'],
                'materi_pembahasan' => $item['materi'],
                'capaian'           => $item['capaian'],
                'status'            => 'disetujui',
                'catatan_dosen'     => 'Disetujui pembimbing.',
                'waktu_verifikasi'  => $row['tanggal'] . ' 15:00:00',
            ]], false);
        }
    }
}

class PersetujuanPembimbingSeederComponent extends Seeder
{
    public function run()
    {
        $persetujuanAndi = [            
            ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',   'nim' => '2507411002', 'tahap' => 'proposal'],
            ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026',   'nim' => '2507411004', 'tahap' => 'proposal'],
            ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B', 'nim' => '2507411003', 'tahap' => 'proposal'],
            ['nama_kelompok' => 'Kelompok Demo Pendaftaran 2026 B', 'nim' => '2507411005', 'tahap' => 'proposal'],            
            ['nama_kelompok' => 'Pendaftaran Individu Hendra',      'nim' => '2507411008', 'tahap' => 'proposal'],
            ['nama_kelompok' => 'Pendaftaran Individu Alya',        'nim' => '2507411001', 'tahap' => 'proposal'],            
            
            // Individu terdaftar pendaftaran_sidang & terhubung dosen Andi -> tahap skripsi
            ['nama_kelompok' => 'Pendaftaran Individu Alya',        'nim' => '2507411001', 'tahap' => 'skripsi'],
            
            ['nama_kelompok' => 'Pendaftaran Individu Hendra',      'nim' => '2507411008', 'tahap' => 'skripsi'],
        ];
        $jokoId = $this->idOf('mahasiswa', 'nim', '2507411010');

        $dosenAndi = $this->idOf('dosen', 'nip', '20390144503122011');
        $dosenBudi  = $this->idOf('dosen', 'nip', '20390144503122022');
        $indahId = $this->idOf('mahasiswa', 'nim', '2507411009');
        $jokoId = $this->idOf('mahasiswa', 'nim', '2507411010');
        $bimaId = $this->idOf('mahasiswa', 'nim', '2507411002');
        $kelompokC  = $this->idOf('kelompok', 'nama_kelompok', 'Kelompok Demo Pendaftaran 2026 C');
        $kelompokA  = $this->idOf('kelompok', 'nama_kelompok', 'Kelompok Demo Pendaftaran 2026');

        foreach ($persetujuanAndi as $data) {
            $kelompokId  = $this->idOf('kelompok', 'nama_kelompok', $data['nama_kelompok']);
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);

            $this->insert('persetujuan_pembimbing', [[
                'kelompok_id'  => $kelompokId,
                'mahasiswa_id' => $mahasiswaId,
                'tahap'        => $data['tahap'],
                'dosen_id'     => $dosenAndi,
                'status'       => 'disetujui',
                'catatan'      => 'Disetujui untuk mengikuti sidang ' . $data['tahap'] . '.',
            ]], false);
        }    

        //skripsi belum setuju
        $this->insert('persetujuan_pembimbing', [[
            'kelompok_id'  => $kelompokA,
            'mahasiswa_id' => $bimaId,
            'tahap'        => 'skripsi',
            'dosen_id'     => $dosenAndi,
            'status'       => 'menunggu',
            'catatan'      => 'Menunggu untuk mengikuti sidang skripsi.',
        ]], false);

        //budi
        $this->insert('persetujuan_pembimbing', [[
            'kelompok_id'  => $kelompokC,
            'mahasiswa_id' => $jokoId,
            'tahap'        => 'proposal',
            'dosen_id'     => $dosenBudi,
            'status'       => 'disetujui',
            'catatan'      => 'Disetujui untuk mengikuti seminar proposal.',
        ]], false);

        $this->insert('persetujuan_pembimbing', [[
            'kelompok_id'  => $kelompokC,
            'mahasiswa_id' => $indahId,
            'tahap'        => 'proposal',
            'dosen_id'     => $dosenBudi,
            'status'       => 'menunggu',
            'catatan'      => 'Menunggu untuk mengikuti seminar proposal.',
        ]], false);
        
    }
}

class GrupBimbinganSeeder extends Seeder
{
    public function run()
    {
        (new JadwalBimbinganSeederComponent())->run();
        (new BimbinganSeederComponent())->run();
        (new LogbookMahasiswaSeederComponent())->run();
        (new PersetujuanPembimbingSeederComponent())->run();
    }
}