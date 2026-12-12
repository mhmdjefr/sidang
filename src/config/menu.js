export const layoutConfig = {
  appName: 'SIDANG',
  appTagline: 'Sistem Penilaian Sempro dan Skripsi',
  logoApp: '/assets/img/logoTIK.png',
  logoInstansi: '/assets/img/logoPNJ.png',
  instansi: 'Politeknik Negeri Jakarta',
  tahunAjaran: '2026/2027',
  home: {
    komite: 'komite',
    mahasiswa: 'mahasiswa',
    dosen: 'dosen/dasbor-pembimbing',
  },
};

export const allMenus = {
  komite: [
    { label: 'Dasbor', icon: 'bi-grid', url: 'komite', exact: true },
    {
      label: 'Manajemen Akun',
      icon: 'bi-person-gear',
      children: [
        { label: 'Manajemen Mahasiswa', url: 'komite/mahasiswa' },
        { label: 'Manajemen Dosen', url: 'komite/dosen' },
      ],
    },
    { label: 'Manajemen Role', icon: 'bi-shield-check', url: 'komite/role' },
    { label: 'Manajemen Kegiatan', icon: 'bi-calendar3', url: 'komite/kegiatan' },
    {
      label: 'Manajemen Akademik & Lokasi',
      icon: 'bi-buildings',
      children: [
        { label: 'Gedung', url: 'komite/gedung' },
        { label: 'Ruangan', url: 'komite/ruangan' },
        { label: 'Program Studi', url: 'komite/program-studi' },
        { label: 'Kelas Mahasiswa', url: 'komite/kelas' },
      ],
    },
    {
      label: 'Manajemen Nilai',
      icon: 'bi-bar-chart',
      children: [
        { label: 'Rubrik Proposal', url: 'komite/rubrik-proposal' },
        { label: 'Rubrik Skripsi', url: 'komite/rubrik-skripsi' },
      ],
    },
    {
      label: 'Manajemen Skripsi',
      icon: 'bi-mortarboard',
      children: [
        { label: 'Pengajuan Proposal', url: 'komite/pendaftaran-pembahasan' },
        { label: 'Approval Topik Dosen', url: 'komite/topik-dosen' },
        { label: 'Data Skripsi Mahasiswa', url: 'komite/pembahasan-skripsi' },
      ],
    },
    {
      label: 'Manajemen Bimbingan',
      icon: 'bi-book',
      children: [
        { label: 'Manajemen Pembagian Bimbingan', url: 'komite/pembagian-bimbingan' },
        { label: 'Bimbingan Proposal', url: 'komite/bimbingan-proposal' },
        { label: 'Bimbingan Skripsi', url: 'komite/bimbingan-skripsi' },
      ],
    },
    {
      label: 'Manajemen Seminar',
      icon: 'bi-person-workspace',
      children: [
        { label: 'Pengajuan Seminar', url: 'komite/pengajuan-seminar' },
        { label: 'Penjadwalan Seminar', url: 'komite/seminar' },
      ],
    },
    {
      label: 'Manajemen Sidang',
      icon: 'bi-people',
      children: [
        { label: 'Pengajuan Sidang', url: 'komite/pengajuan-sidang' },
        { label: 'Penjadwalan Sidang', url: 'komite/sidang' },
      ],
    },
  ],

  mahasiswa: [
    { label: 'Dasbor', icon: 'bi-grid', url: 'mahasiswa', exact: true },
    { label: 'Profil', icon: 'bi-person', url: 'mahasiswa/profile' },
    { label: 'Jadwal', icon: 'bi-calendar3', url: 'mahasiswa/jadwal' },
    { label: 'Pengajuan Materi', icon: 'bi-file-earmark-text', url: 'mahasiswa/pengajuan-materi' },
    {
      label: 'Bimbingan',
      icon: 'bi-book',
      children: [
        { label: 'Bimbingan Proposal', url: 'mahasiswa/bimbingan-proposal' },
        { label: 'Bimbingan Skripsi', url: 'mahasiswa/bimbingan-skripsi' },
      ],
    },
    {
      label: 'Seminar Proposal',
      icon: 'bi-card-checklist',
      children: [
        { label: 'Rekap Hasil Proposal', url: 'mahasiswa/rekap-hasil-proposal' },
        { label: 'Revisi Proposal', url: 'mahasiswa/revisi-proposal' },
      ],
    },
    {
      label: 'Sidang Skripsi',
      icon: 'bi-mortarboard',
      children: [
        { label: 'Rekap Hasil Skripsi', url: 'mahasiswa/rekap-hasil-skripsi' },
        { label: 'Revisi Skripsi', url: 'mahasiswa/revisi-skripsi' },
      ],
    },
  ],

  dosen: [
    { label: 'Dasbor Pembimbing', icon: 'bi-grid', url: 'dosen/dasbor-pembimbing', exact: true },
    { label: 'Dasbor Penguji', icon: 'bi-grid', url: 'dosen/dasbor-penguji', exact: true },
    { label: 'Jadwal Pembimbing', icon: 'bi-calendar3', url: 'dosen/jadwal-pembimbing' },
    { label: 'Jadwal Penguji', icon: 'bi-calendar3', url: 'dosen/jadwal-penguji' },
    { label: 'Topik Dosen', icon: 'bi-lightbulb', url: 'dosen/topik-dosen' },
    {
      label: 'Bimbingan',
      icon: 'bi-book',
      children: [
        { label: 'Mahasiswa Bimbingan', url: 'dosen/mahasiswa-bimbingan' },
        { label: 'Bimbingan Proposal', url: 'dosen/bimbingan-proposal' },
        { label: 'Bimbingan Skripsi', url: 'dosen/bimbingan-skripsi' },
      ],
    },
    {
      label: 'Seminar Proposal',
      icon: 'bi-card-checklist',
      children: [
        { label: 'Pengajuan Seminar Proposal', url: 'dosen/pengajuan-seminar-proposal' },
        { label: 'Penilaian Proposal', url: 'dosen/penilaian-proposal' },
        { label: 'Catatan Revisi Proposal (Pembimbing)', url: 'dosen/revisi-proposal-pembimbing' },
        { label: 'Catatan Revisi Proposal (Penguji)', url: 'dosen/revisi-proposal-penguji' },
      ],
    },
    {
      label: 'Sidang Skripsi',
      icon: 'bi-mortarboard',
      children: [
        { label: 'Pengajuan Sidang Skripsi', url: 'dosen/pengajuan-sidang-skripsi' },
        { label: 'Penilaian Skripsi (Pembimbing)', url: 'dosen/penilaian-skripsi-pembimbing' },
        { label: 'Penilaian Skripsi (Penguji)', url: 'dosen/penilaian-skripsi-penguji' },
        { label: 'Catatan Revisi Skripsi (Pembimbing)', url: 'dosen/revisi-skripsi-pembimbing' },
        { label: 'Catatan Revisi Skripsi (Penguji)', url: 'dosen/revisi-skripsi-penguji' },
      ],
    },
    {
      label: 'Rekap Hasil',
      icon: 'bi-bar-chart',
      children: [
        { label: 'Seminar Proposal (Pembimbing)', url: 'dosen/rekap-seminar-proposal' },
        { label: 'Sidang Skripsi (Pembimbing)', url: 'dosen/rekap-sidang-skripsi' },
        { label: 'Seminar Proposal (Penguji)', url: 'dosen/rekap-seminar-proposal-penguji' },
        { label: 'Sidang Skripsi (Penguji)', url: 'dosen/rekap-sidang-skripsi-penguji' },
      ],
    },
  ],
};
