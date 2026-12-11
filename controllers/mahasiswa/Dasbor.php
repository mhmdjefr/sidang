<?php

class Dasbor
{
    private $load;
    private $dasborModel;
    private $bimbinganModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load           = new Loader();
        $this->dasborModel    = $this->load->model('Dasbor');
        $this->bimbinganModel = $this->load->model('Bimbingan');
    }

    public function index()
    {
        $mahasiswaId = $this->requireMahasiswaId();
        if ($mahasiswaId === null) {
            $this->renderEmptyDashboard();
            return;
        }

        $mhs = $this->dasborModel->getMahasiswaDashboardProfile($mahasiswaId);
        if ($mhs === null) {
            $this->renderEmptyDashboard();
            return;
        }

        $kelasLabel  = !empty($mhs['kelas_nama']) ? ($mhs['kelas_nama'] . ' ') : '';
        $statusLabel = ucfirst((string) ($mhs['status_mahasiswa'] ?? 'aktif'));

        $stageSummary     = $this->dasborModel->getMahasiswaStageSummary($mahasiswaId);
        $tahap            = $stageSummary['tahap'];
        $canAccessSkripsi = !empty($stageSummary['eligible_skripsi']);
        $slotBlockReason  = !empty($stageSummary['in_seminar_proposal'])
            ? ($stageSummary['proposal_block_reason'] ?? 'Pengajuan bimbingan skripsi baru dapat digunakan setelah Anda menyelesaikan Seminar Proposal dan dinyatakan lulus beserta revisinya.')
            : null;

        $student = [
            'nama'            => $mhs['nama'],
            'nim'             => $mhs['nim'],
            'prodi'           => $mhs['prodi_nama'] ?: $mhs['prodi_kode'],
            'status'          => trim($kelasLabel . '(' . $statusLabel . ')'),
            'judul'           => $mhs['judul_skripsi'] ?: 'Belum ada judul skripsi yang diajukan',
            'logbook_selesai' => $stageSummary['logbook_selesai'],
            'logbook_target'  => $stageSummary['logbook_target'],
        ];

        $upcoming = $this->dasborModel->getUpcomingBimbinganForMahasiswa($mahasiswaId);
        $kegiatan = $this->dasborModel->getCurrentKegiatan();
        $periode  = $this->dasborModel->getActivePeriode();

        $periodeNama    = 'Belum ada periode aktif';
        $periodeRentang = '-';
        if ($kegiatan !== null) {
            $periodeNama    = $kegiatan['nama'];
            $periodeRentang = $this->formatRentangIndo($kegiatan['tanggal_mulai'], $kegiatan['tanggal_selesai']);
        } elseif ($periode !== null) {
            $periodeNama    = 'Tahun Akademik ' . $periode['tahun_ajaran'] . ' (' . ucfirst($periode['semester']) . ')';
            $periodeRentang = $this->formatRentangIndo($periode['tanggal_mulai'], $periode['tanggal_selesai']);
        }

        $stats = [
            'tahap'             => $tahap,
            'tahap_label'       => $tahap === 'skripsi' ? 'SKRIPSI' : 'SEMINAR PROPOSAL',
            'progres_sesi'      => $stageSummary['progres_sesi'],
            'syarat_minimal'    => $stageSummary['syarat_minimal'],
            'bimbingan_tanggal' => $upcoming ? $this->formatTanggalIndo($upcoming['tanggal']) : 'Belum ada jadwal',
            'bimbingan_waktu'   => $upcoming
                ? ($upcoming['jam_mulai'] . ' s.d ' . $upcoming['jam_selesai'] . ' WIB')
                : ($slotBlockReason !== null ? 'Menunggu kelulusan seminar proposal' : 'Silakan ajukan jadwal di bawah'),
            'bimbingan_ruang'   => $upcoming ? ($upcoming['tempat'] ?: 'Lokasi belum ditentukan') : '-',
            'periode_nama'      => $periodeNama,
            'periode_rentang'   => $periodeRentang,
        ];

        $availableSlots = [];
        if ($slotBlockReason === null) {
            foreach (array_slice($this->bimbinganModel->getAvailableSlotsForMahasiswa($mahasiswaId), 0, 5) as $slot) {
                $availableSlots[] = [
                    'id'           => (int) $slot['id'],
                    'tanggal_teks' => $this->formatTanggalIndo($slot['tanggal']),
                    'waktu_teks'   => $slot['jam_mulai'] . ' s.d ' . $slot['jam_selesai'] . ' WIB',
                    'tempat'       => $slot['tempat'] ?: 'Lokasi belum ditentukan',
                    'nama_dosen'   => $slot['nama_dosen'] ?? '',
                ];
            }
        }

        $calendarEvents = $this->dasborModel->getCalendarEventsForMahasiswa($mahasiswaId);

        $this->load->view('views/mahasiswa/dasbor/index.php', [
            'slug'             => 'mahasiswa/dasbor',
            'menuKey'          => 'mahasiswa',
            'judul'            => 'Dasbor Akademik Mahasiswa',
            'student'          => $student,
            'stats'            => $stats,
            'canAccessSkripsi' => $canAccessSkripsi,
            'slotBlockReason'  => $slotBlockReason,
            'availableSlots'   => $availableSlots,
            'calendarEvents'   => $calendarEvents,
        ]);
    }

    private function requireMahasiswaId()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        return $this->dasborModel->getMahasiswaIdByAkunId($akunId);
    }

    private function renderEmptyDashboard()
    {
        $this->load->view('views/mahasiswa/dasbor/index.php', [
            'slug' => 'mahasiswa/dasbor',
            'menuKey' => 'mahasiswa',
            'judul' => 'Dasbor Akademik Mahasiswa',
            'student' => [
                'nama' => 'Profil mahasiswa tidak tersedia',
                'nim' => '-',
                'prodi' => '-',
                'status' => '-',
                'judul' => 'Tidak ada profil mahasiswa yang terhubung ke akun ini',
                'logbook_selesai' => 0,
                'logbook_target' => 0,
            ],
            'stats' => [
                'tahap' => 'proposal',
                'tahap_label' => 'SEMINAR PROPOSAL',
                'progres_sesi' => 0,
                'syarat_minimal' => 0,
                'bimbingan_tanggal' => 'Belum ada profil mahasiswa',
                'bimbingan_waktu' => '-',
                'bimbingan_ruang' => '-',
                'periode_nama' => 'Tidak tersedia',
                'periode_rentang' => '-',
            ],
            'canAccessSkripsi' => false,
            'slotBlockReason' => null,
            'availableSlots' => [],
            'calendarEvents' => [],
            'dashboardNotice' => 'Izin Lihat Dashboard Mahasiswa aktif, tetapi akun ini belum terhubung ke profil Mahasiswa. Data personal dan tindakan bimbingan tidak ditampilkan.',
        ]);
    }

    private function formatTanggalIndo($dateStr)
    {
        $ts = strtotime((string) $dateStr);
        if ($ts === false) {
            return (string) $dateStr;
        }
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $h = $hari[(int) date('w', $ts)];
        $b = $bulan[(int) date('n', $ts)];
        return $h . ', ' . date('j', $ts) . ' ' . $b . ' ' . date('Y', $ts);
    }

    private function formatRentangIndo($mulai, $selesai)
    {
        $ts1 = strtotime((string) $mulai);
        $ts2 = strtotime((string) $selesai);
        if ($ts1 === false || $ts2 === false) {
            return '-';
        }
        $bulan = [
            1 => 'jan', 'feb', 'mar', 'apr', 'mei', 'jun',
            'jul', 'agt', 'sep', 'okt', 'nov', 'des',
        ];
        $bulanFull = [
            1 => 'januari', 'februari', 'maret', 'april', 'mei', 'juni',
            'juli', 'agustus', 'september', 'oktober', 'november', 'desember',
        ];
        $t1 = date('j', $ts1) . ' ' . $bulan[(int) date('n', $ts1)] . ' ' . date('Y', $ts1);
        $t2 = date('j', $ts2) . ' ' . $bulanFull[(int) date('n', $ts2)] . ' ' . date('Y', $ts2);
        return $t1 . ' - ' . $t2;
    }
}
