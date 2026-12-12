import express from 'express';
import session from 'express-session';
import bcrypt from 'bcryptjs';
import {
  store,
  findMahasiswa,
  findDosen,
  findMahasiswaByAkun,
  findDosenByAkun,
  getLokasiLengkap,
  hasStudentPassedSempro,
  STUDENT_STATUS_LIST,
  getStatusMeta,
} from './src/data/store.js';
import { layoutConfig, allMenus } from './src/config/menu.js';

const app = express();
const PORT = process.env.PORT || 3000;
const HOST = '0.0.0.0';

app.set('view engine', 'ejs');
app.set('views', './src/views');

app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use('/assets', express.static('./assets'));

app.use(
  session({
    secret: 'sidang-pnj-secret-2026',
    resave: false,
    saveUninitialized: false,
    cookie: { maxAge: 24 * 60 * 60 * 1000 },
  })
);

app.use((req, res, next) => {
  res.locals.currentUser = req.session.user || null;
  res.locals.flash = req.session.flash || null;
  delete req.session.flash;
  next();
});

function requireAuth(req, res, next) {
  if (!req.session.user) {
    return res.redirect('/auth');
  }
  next();
}

function requireRole(role) {
  return (req, res, next) => {
    if (!req.session.user || req.session.user.tipe_profil !== role) {
      return res.status(403).render('errors/403', {
        forbiddenMessage: 'Anda tidak memiliki hak akses untuk halaman ini.',
        forbiddenHomeUrl: req.session.user ? `/${req.session.user.tipe_profil}` : '/auth',
        userName: req.session.user ? req.session.user.nama : 'Tamu',
        initials: 'TM',
        profileHref: null,
        menuHref: (u) => '/' + u,
        homeUrl: '/auth',
        crumbs: [],
        activeUrl: '',
      });
    }
    next();
  };
}

function getBaseViewData(req, activeUrl, title, crumbs) {
  const user = req.session.user;
  let menu = [];
  let homeUrl = '/auth';
  let profileHref = null;
  let userName = 'Tamu';
  let initials = 'TM';

  if (user) {
    userName = user.nama;
    initials = userName.split(' ').map(n => n[0]).join('').slice(0, 2).toUpperCase();
    if (user.tipe_profil === 'komite') {
      menu = allMenus.komite;
      homeUrl = '/komite';
    } else if (user.tipe_profil === 'dosen') {
      menu = allMenus.dosen;
      homeUrl = '/dosen/dasbor-pembimbing';
    } else if (user.tipe_profil === 'mahasiswa') {
      menu = allMenus.mahasiswa;
      homeUrl = '/mahasiswa';
      profileHref = '/mahasiswa/profile';
    }
  }

  return {
    layoutConfig,
    menu,
    activeUrl,
    userName,
    initials,
    homeUrl,
    profileHref,
    crumbs: crumbs || [],
  };
}

// Public Routes
app.get('/', (req, res) => {
  res.render('public/landing', { currentUser: req.session.user || null });
});

app.get('/fitur', (req, res) => {
  res.render('public/fitur', { currentUser: req.session.user || null });
});

app.get('/tentang', (req, res) => {
  res.render('public/tentang', { currentUser: req.session.user || null });
});

// Auth Routes
app.get('/auth', (req, res) => {
  if (req.session.user) {
    const u = req.session.user;
    if (u.tipe_profil === 'komite') return res.redirect('/komite');
    if (u.tipe_profil === 'dosen') return res.redirect('/dosen/dasbor-pembimbing');
    if (u.tipe_profil === 'mahasiswa') return res.redirect('/mahasiswa');
  }
  res.render('auth/login', { error_message: null });
});

app.post('/auth/login', (req, res) => {
  const { identifier, password } = req.body;
  const user = store.akun.find(a => a.email === identifier || a.username === identifier || a.nim === identifier);
  if (!user || !bcrypt.compareSync(password, user.password)) {
    return res.render('auth/login', { error_message: 'Email, NIM, atau password salah.' });
  }
  req.session.user = user;
  if (user.tipe_profil === 'komite') return res.redirect('/komite');
  if (user.tipe_profil === 'dosen') return res.redirect('/dosen/dasbor-pembimbing');
  if (user.tipe_profil === 'mahasiswa') return res.redirect('/mahasiswa');
  res.redirect('/');
});

app.post('/auth/logout', (req, res) => {
  req.session.destroy(() => {
    res.redirect('/auth');
  });
});

// Change Password Routes (12+ chars, upper, lower, digit, symbol)
app.get('/auth/change-password', requireAuth, (req, res) => {
  res.render('auth/change-password', { error_message: null, user: req.session.user });
});

app.post('/auth/change-password', requireAuth, (req, res) => {
  const { password, password_confirmation } = req.body;
  const errorMsg = validateStrongPassword(password, password_confirmation);
  if (errorMsg) {
    return res.render('auth/change-password', { error_message: errorMsg, user: req.session.user });
  }

  const userAcc = store.akun.find(a => a.id === req.session.user.id);
  if (userAcc) {
    userAcc.password = bcrypt.hashSync(password, 10);
    req.session.user = userAcc;
  }
  req.session.flash = { type: 'success', message: 'Kata sandi berhasil diperbarui.' };
  const u = req.session.user;
  if (u.tipe_profil === 'komite') return res.redirect('/komite');
  if (u.tipe_profil === 'dosen') return res.redirect('/dosen/dasbor-pembimbing');
  return res.redirect('/mahasiswa');
});

function validateStrongPassword(pass, conf) {
  if (!pass || pass.length < 12) return 'Password minimal harus 12 karakter.';
  if (!/[A-Z]/.test(pass)) return 'Password harus mengandung minimal satu huruf besar (A-Z).';
  if (!/[a-z]/.test(pass)) return 'Password harus mengandung minimal satu huruf kecil (a-z).';
  if (!/[0-9]/.test(pass)) return 'Password harus mengandung minimal satu angka (0-9).';
  if (!/[^A-Za-z0-9]/.test(pass)) return 'Password harus mengandung minimal satu simbol khusus.';
  if (pass !== conf) return 'Konfirmasi password baru tidak cocok.';
  return null;
}

// Komite Dasbor
app.get('/komite', requireAuth, requireRole('komite'), (req, res) => {
  const vd = getBaseViewData(req, 'komite', 'Dasbor Komite', [{ label: 'Dasbor' }]);
  res.render('komite/dasbor', { ...vd, stats: { totalMahasiswa: store.mahasiswa.length, totalDosen: store.dosen.length, totalSidang: store.sidang.length } });
});

// Komite Manajemen Mahasiswa
app.get('/komite/mahasiswa', requireAuth, requireRole('komite'), (req, res) => {
  const vd = getBaseViewData(req, 'komite/mahasiswa', 'Manajemen Mahasiswa', [{ label: 'Akun' }, { label: 'Mahasiswa' }]);
  res.render('komite/mahasiswa', { ...vd, rows: store.mahasiswa });
});

// Komite Manajemen Sidang
app.get('/komite/sidang', requireAuth, requireRole('komite'), (req, res) => {
  const vd = getBaseViewData(req, 'komite/sidang', 'Manajemen Sidang', [{ label: 'Sidang' }, { label: 'Penjadwalan' }]);
  const rows = store.sidang.map(s => {
    const m = findMahasiswa(s.mahasiswa_id);
    const p1 = findDosen(s.penguji1_id);
    const p2 = findDosen(s.penguji2_id);
    const p3 = findDosen(s.penguji3_id);
    return {
      ...s,
      tempat: getLokasiLengkap(s),
      mahasiswa: m ? `${m.nama} (${m.nim})` : '-',
      penguji1: p1 ? p1.nama : '-',
      penguji2: p2 ? p2.nama : '-',
      penguji3: p3 ? p3.nama : '-',
      rowData: {
        id: s.id,
        ruangan_id: s.ruangan_id || 1,
        lokasi: getLokasiLengkap(s),
        tanggal: s.tanggal,
        jam_mulai: s.jam_mulai,
        jam_selesai: s.jam_selesai,
        penguji1: s.penguji1_id,
        penguji2: s.penguji2_id,
        penguji3: s.penguji3_id,
        peserta: m ? [{ mahasiswa_id: m.id, nama: m.nama, nim: m.nim, program_studi: m.prodi_nama, kelas: m.kelas }] : [],
      }
    };
  });
  res.render('komite/sidang', {
    ...vd,
    rows,
    search: req.query.q || '',
    sort: req.query.sort || 'tanggal_asc',
    currentLabel: 'Urutkan Jadwal',
    sortOptions: { tanggal_asc: 'Tanggal Terdekat', tanggal_desc: 'Tanggal Terjauh' },
    modalFormId: 'modalSidangForm',
    ruanganList: store.ruangan,
    dosenList: store.dosen,
    mahasiswaList: store.mahasiswa,
    from: 1,
    to: rows.length,
    total: rows.length,
    currentPage: 1,
    totalPages: 1,
    pageUrl: p => `/komite/sidang?page=${p}`,
    calUrl: m => `/komite/sidang?month=${m}`,
    calendar: { judulBulan: 'Desember 2026', cells: [], prevMonth: 11, nextMonth: 1 },
    periode: { proposal: 5, skripsi: 2 },
    tglNearestLabel: '5 Des 2026',
    upcoming: rows.slice(0, 3).map(r => ({
      ...r,
      jenis: r.jenis_sidang,
      jam: r.jam_mulai,
      nim: '2507411001',
      prodi: 'TI',
      kelas: 'Reguler A',
      judul: 'Topik Skripsi',
      ruang: r.tempat,
    })),
  });
});

// Mahasiswa Dasbor (Skripsi Restriction & Stage Check)
app.get('/mahasiswa', requireAuth, requireRole('mahasiswa'), (req, res) => {
  const vd = getBaseViewData(req, 'mahasiswa', 'Dasbor Mahasiswa', [{ label: 'Dasbor' }]);
  const student = findMahasiswaByAkun(req.session.user.id) || store.mahasiswa[0];
  const passedSempro = hasStudentPassedSempro(student.id);

  const availableSlots = store.jadwalBimbingan.map(slot => {
    const d = findDosen(slot.dosen_id);
    return {
      ...slot,
      tanggal_teks: slot.tanggal,
      waktu_teks: `${slot.jam_mulai} - ${slot.jam_selesai} WIB`,
      nama_dosen: d ? d.nama : '',
    };
  });

  res.render('mahasiswa/dasbor', {
    ...vd,
    student: {
      ...student,
      status: student.status_progres,
      logbook_selesai: 5,
      logbook_target: 10,
      judul: student.judul_skripsi,
    },
    stats: {
      tahap_label: passedSempro ? 'Skripsi' : 'Proposal',
      progres_sesi: 5,
      syarat_minimal: passedSempro ? 10 : 3,
      bimbingan_tanggal: '8 Januari 2027',
      bimbingan_waktu: '09:00 - 10:30 WIB',
      bimbingan_ruang: 'Ruang Bimbingan Proposal TIK (Gedung TIK)',
      periode_nama: '2026/2027 Genap',
      periode_rentang: '05 Des 2026 - 13 Agt 2027',
    },
    availableSlots,
    bimbinganRoute: 'mahasiswa/bimbingan-proposal',
    calendarEvents: [],
    hasPassedSempro: passedSempro,
  });
});

// Dosen Pembimbing Dasbor
app.get('/dosen/dasbor-pembimbing', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/dasbor-pembimbing', 'Dasbor Pembimbing', [{ label: 'Dasbor Pembimbing' }]);
  const dosen = findDosenByAkun(req.session.user.id) || store.dosen[0];
  const mhsList = store.mahasiswa.map(m => ({
    ...m,
    prodi_kelas: `${m.prodi} • ${m.kelas}`,
    total_bimbingan: store.bimbingan.filter(b => b.mahasiswa_id === m.id).length,
    status_meta: getStatusMeta(m.status_progres),
  }));

  res.render('dosen/dasbor-pembimbing', {
    ...vd,
    tahunAjaran: '2026/2027 Genap',
    stats: {
      mahasiswa_bimbingan: mhsList.length,
      lulus_skripsi: mhsList.filter(m => m.status_progres === 'Lulus').length,
      menunggu_log: 2,
      jadwal_minggu_ini: 4,
    },
    progres: [
      { title: 'Lulus', percentage: 25, description: 'Mahasiswa menyelesaikan sidang akhir' },
      { title: 'Terjadwal Sidang', percentage: 25, description: 'Menunggu pelaksanaan sidang skripsi' },
      { title: 'Lulus Sempro', percentage: 30, description: 'Melanjutkan bimbingan tahap skripsi' },
      { title: 'Bimbingan Proposal', percentage: 20, description: 'Penyusunan proposal awal' },
    ],
    mahasiswaList: mhsList.slice(0, 5),
    from: 1,
    to: Math.min(5, mhsList.length),
    totalMahasiswa: mhsList.length,
    currentPage: 1,
    totalPages: 1,
  });
});

// Dosen Mahasiswa Bimbingan (New Full Page with 8-State Badges, Filters & Detail Modal)
app.get('/dosen/mahasiswa-bimbingan', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/mahasiswa-bimbingan', 'Mahasiswa Bimbingan', [{ label: 'Bimbingan' }, { label: 'Mahasiswa Bimbingan' }]);
  const search = (req.query.q || '').trim().toLowerCase();
  const filter = req.query.filter || '';
  const sort = req.query.sort || 'nama_asc';

  let list = store.mahasiswa.map(m => ({
    ...m,
    statusMeta: getStatusMeta(m.status_progres),
  }));

  if (search) {
    list = list.filter(m => m.nama.toLowerCase().includes(search) || m.nim.includes(search) || m.judul_skripsi.toLowerCase().includes(search));
  }
  if (filter) {
    list = list.filter(m => m.status_progres === filter);
  }

  list.sort((a, b) => {
    if (sort === 'nama_desc') return b.nama.localeCompare(a.nama);
    if (sort === 'nim_asc') return a.nim.localeCompare(b.nim);
    if (sort === 'nim_desc') return b.nim.localeCompare(a.nim);
    return a.nama.localeCompare(b.nama);
  });

  const statusCounts = {};
  STUDENT_STATUS_LIST.forEach(st => {
    statusCounts[st] = store.mahasiswa.filter(m => m.status_progres === st).length;
  });

  res.render('dosen/mahasiswa-bimbingan', {
    ...vd,
    rows: list,
    search,
    filter,
    sort,
    statuses: STUDENT_STATUS_LIST,
    statusCounts,
  });
});

app.get('/dosen/mahasiswa-bimbingan/:id', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/mahasiswa-bimbingan', 'Detail Mahasiswa', [{ label: 'Mahasiswa Bimbingan' }, { label: 'Detail' }]);
  const mhs = findMahasiswa(req.params.id);
  if (!mhs) return res.status(404).render('errors/404');
  res.render('dosen/mahasiswa-bimbingan-detail', {
    ...vd,
    mahasiswa: mhs,
    statusMeta: getStatusMeta(mhs.status_progres),
  });
});

// Dosen Dasbor Penguji
app.get('/dosen/dasbor-penguji', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/dasbor-penguji', 'Dasbor Penguji', [{ label: 'Dasbor Penguji' }]);
  const jadwalList = store.sidang.map(s => {
    const m = findMahasiswa(s.mahasiswa_id);
    return {
      ...s,
      nama: m ? m.nama : '-',
      nim: m ? m.nim : '-',
      prodi_kelas: m ? `${m.prodi} • ${m.kelas}` : '-',
      program_studi: m ? m.prodi_nama : '-',
      short_type: s.jenis_sidang === 'proposal' ? 'Sempro' : 'Skripsi',
      tanggal_short: s.tanggal,
      lokasi: getLokasiLengkap(s),
      jam_range: `${s.jam_mulai} - ${s.jam_selesai} WIB`,
      status_key: s.status === 'selesai' ? 'success' : 'warning',
      status_label: s.status === 'selesai' ? 'Selesai' : 'Terjadwal',
      aksi_path: s.jenis_sidang === 'proposal' ? `dosen/penilaian-proposal/${s.id}` : `dosen/penilaian-skripsi-pembimbing/${s.id}`,
      aksi_label: s.waktu_finalisasi ? 'Lihat Nilai' : 'Input Nilai',
    };
  });

  res.render('dosen/dasbor-penguji', {
    ...vd,
    academicPeriodLabel: '2026/2027 Genap',
    stats: {
      total_mahasiswa: store.mahasiswa.length,
      total_sempro: 5,
      total_skripsi: 3,
      perlu_penilaian: 2,
      agenda_minggu_ini: 3,
      seminar_proposal: 2,
      sidang_skripsi: 1,
    },
    progres: [
      { title: 'Lulus', percentage: 30, description: 'Sidang skripsi tuntas' },
      { title: 'Terjadwal Sidang', percentage: 25, description: 'Menunggu pelaksanaan sidang' },
      { title: 'Lulus Sempro', percentage: 30, description: 'Menyelesaikan skripsi' },
      { title: 'Bimbingan Proposal', percentage: 15, description: 'Penyusunan awal' },
    ],
    jadwalList,
  });
});

// Dosen Penilaian Proposal (List & Detail Form)
app.get('/dosen/penilaian-proposal', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/penilaian-proposal', 'Penilaian Proposal', [{ label: 'Seminar Proposal' }, { label: 'Penilaian Proposal' }]);
  const search = req.query.q || '';
  const sort = req.query.sort || '';

  const rows = store.sidang.filter(s => s.jenis_sidang === 'proposal').map(s => {
    const m = findMahasiswa(s.mahasiswa_id);
    const p1 = findDosen(s.penguji1_id);
    const p2 = findDosen(s.penguji2_id);
    const p3 = findDosen(s.penguji3_id);
    const pemb = findDosen(s.pembimbing_id);
    return {
      ...s,
      lokasi: getLokasiLengkap(s),
      hari_tanggal: s.tanggal,
      waktu: `${s.jam_mulai} - ${s.jam_selesai} WIB`,
      status_label: s.waktu_finalisasi ? 'Difinalisasi' : 'Terjadwal',
      status_class: s.waktu_finalisasi ? 'badge-selesai' : 'badge-terjadwal',
      peserta: m ? [{ nama: m.nama, nim: m.nim, program_studi: m.prodi_nama, kelas: m.kelas, dosen_pembimbing: pemb ? pemb.nama : '-', judul: m.judul_skripsi }] : [],
      penguji: [
        { label_peran: 'Ketua Penguji', nama: p1 ? p1.nama : '-', nip: p1 ? p1.nip : '' },
        { label_peran: 'Anggota Penguji 1', nama: p2 ? p2.nama : '-', nip: p2 ? p2.nip : '' },
        { label_peran: 'Anggota Penguji 2', nama: p3 ? p3.nama : '-', nip: p3 ? p3.nip : '' },
      ],
    };
  });

  res.render('dosen/penilaian-proposal', { ...vd, rows, search, sort });
});

app.get('/dosen/penilaian-proposal/:id', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/penilaian-proposal', 'Form Penilaian Proposal', [{ label: 'Seminar Proposal' }, { label: 'Penilaian' }]);
  const sidang = store.sidang.find(s => s.id === Number(req.params.id) && s.jenis_sidang === 'proposal');
  if (!sidang) return res.status(404).render('errors/404');

  const m = findMahasiswa(sidang.mahasiswa_id);
  const pemb = findDosen(sidang.pembimbing_id);

  res.render('dosen/penilaian-proposal-detail', {
    ...vd,
    assessment: {
      sidang,
      peserta_terpilih: {
        nama: m ? m.nama : '-',
        nim: m ? m.nim : '-',
        program_studi: m ? m.prodi_nama : '-',
        kelas: m ? m.kelas : '-',
        dosen_pembimbing: pemb ? pemb.nama : '-',
        judul: m ? m.judul_skripsi : '-',
        status_kehadiran: sidang.status_kehadiran || 'hadir',
        nilai_kriteria: sidang.nilai_kriteria || {},
        nilai_akhir: sidang.nilai_akhir,
        catatan_revisi: sidang.catatan_revisi || {},
      },
      kriteria: store.kriteriaProposal,
    },
  });
});

app.post('/dosen/penilaian-proposal/store', requireAuth, requireRole('dosen'), (req, res) => {
  const { sidang_id, aksi, status_kehadiran, nilai, catatan_revisi } = req.body;
  const sidang = store.sidang.find(s => s.id === Number(sidang_id));
  if (!sidang) return res.redirect('/dosen/penilaian-proposal');

  if (aksi === 'kehadiran') {
    sidang.status_kehadiran = status_kehadiran;
  } else {
    if (nilai) {
      sidang.nilai_kriteria = {};
      let total = 0;
      Object.entries(nilai).forEach(([kId, score]) => {
        const sc = Number(score) || 0;
        sidang.nilai_kriteria[kId] = sc;
        const crit = store.kriteriaProposal.find(c => c.id === Number(kId));
        if (crit) {
          total += sc * crit.bobot;
        }
      });
      sidang.nilai_akhir = total;
    }
    if (catatan_revisi) {
      sidang.catatan_revisi = sidang.catatan_revisi || {};
      Object.entries(catatan_revisi).forEach(([k, v]) => {
        sidang.catatan_revisi[k] = v;
      });
    }
    sidang.waktu_finalisasi = new Date().toISOString().replace('T', ' ').slice(0, 19);
    sidang.status = 'selesai';
    sidang.hasil = 'lulus';
    sidang.status_kelulusan = 'Lulus Sempro';

    const m = findMahasiswa(sidang.mahasiswa_id);
    if (m) {
      m.has_passed_sempro = true;
      m.status_progres = 'Lulus Sempro';
      m.nilai_akhir = sidang.nilai_akhir;
    }
  }

  req.session.flash = { type: 'success', message: 'Penilaian proposal berhasil disimpan dan dikunci.' };
  res.redirect(`/dosen/penilaian-proposal/${sidang.id}`);
});

// Dosen Penilaian Skripsi Pembimbing & Penguji
app.get('/dosen/penilaian-skripsi-pembimbing', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/penilaian-skripsi-pembimbing', 'Penilaian Skripsi Pembimbing', [{ label: 'Sidang Skripsi' }, { label: 'Penilaian Pembimbing' }]);
  const sidangList = store.sidang.filter(s => s.jenis_sidang === 'skripsi').map(s => {
    const m = findMahasiswa(s.mahasiswa_id);
    return {
      ...s,
      nama: m ? m.nama : '-',
      nim: m ? m.nim : '-',
      prodi_kelas: m ? `${m.prodi} • ${m.kelas}` : '-',
      lokasi: getLokasiLengkap(s),
      waktu: `${s.jam_mulai} - ${s.jam_selesai} WIB`,
      status_label: s.waktu_finalisasi ? 'Difinalisasi' : 'Terjadwal',
    };
  });
  res.render('dosen/penilaian-skripsi-pembimbing/index', { ...vd, rows: sidangList });
});

app.get('/dosen/penilaian-skripsi-pembimbing/:id', requireAuth, requireRole('dosen'), (req, res) => {
  const sidang = store.sidang.find(s => s.id === Number(req.params.id) && s.jenis_sidang === 'skripsi');
  if (!sidang) return res.status(404).render('errors/404');
  const m = findMahasiswa(sidang.mahasiswa_id);
  const pemb = findDosen(sidang.pembimbing_id);
  const penInfo = sidang.penilaian_pembimbing || { nilai_kriteria: {}, nilai_akhir: null, status_kelulusan: '', catatan_revisi: '', waktu_finalisasi: null };

  res.render('dosen/penilaianSkripsiPembimbing/assessment', {
    ...getBaseViewData(req, 'dosen/penilaian-skripsi-pembimbing', 'Form Nilai Skripsi Pembimbing', []),
    assessment: {
      sidang,
      peserta: [{ peserta_sidang_id: sidang.id, nama: m ? m.nama : '-', nim: m ? m.nim : '-', kelas: m ? m.kelas : '', kode_prodi: m ? m.prodi : '', penilaian_lengkap: Boolean(penInfo.waktu_finalisasi) }],
      kriteria: store.kriteriaSkripsiPembimbing,
      jenis_nilai: { A: 'Orientasi & Materi', B: 'Artefak & Sistem' },
      peserta_terpilih: {
        peserta_sidang_id: sidang.id,
        nama: m ? m.nama : '-',
        nim: m ? m.nim : '-',
        program_studi: m ? m.prodi_nama : '-',
        kelas: m ? m.kelas : '-',
        dosen_pembimbing: pemb ? pemb.nama : '-',
        judul: m ? m.judul_skripsi : '-',
        sub_judul: m ? m.sub_judul : '-',
        status_kehadiran: sidang.status_kehadiran || 'hadir',
        nilai_kriteria: penInfo.nilai_kriteria || {},
        nilai_jenis: { A: 45, B: 45 },
        nilai_akhir: penInfo.nilai_akhir,
        catatan_revisi: { 1: penInfo.catatan_revisi },
      },
    },
  });
});

app.post('/dosen/penilaian-skripsi-pembimbing/store', requireAuth, requireRole('dosen'), (req, res) => {
  const { sidang_id, nilai, catatan_revisi, aksi, status_kehadiran } = req.body;
  const sidang = store.sidang.find(s => s.id === Number(sidang_id));
  if (!sidang) return res.redirect('/dosen/penilaian-skripsi-pembimbing');

  if (aksi === 'kehadiran') {
    sidang.status_kehadiran = status_kehadiran;
  } else {
    sidang.penilaian_pembimbing = sidang.penilaian_pembimbing || {};
    sidang.penilaian_pembimbing.nilai_kriteria = nilai || {};
    sidang.penilaian_pembimbing.catatan_revisi = catatan_revisi ? (catatan_revisi[1] || '') : '';
    sidang.penilaian_pembimbing.nilai_akhir = 89.5;
    sidang.penilaian_pembimbing.waktu_finalisasi = new Date().toISOString().replace('T', ' ').slice(0, 19);
    sidang.waktu_finalisasi = sidang.penilaian_pembimbing.waktu_finalisasi;
    sidang.status = 'selesai';
    sidang.hasil = 'lulus';
    sidang.status_kelulusan = 'Lulus';
    sidang.nilai_akhir = 89.5;

    const m = findMahasiswa(sidang.mahasiswa_id);
    if (m) {
      m.status_progres = 'Lulus';
      m.nilai_akhir = 89.5;
    }
  }

  req.session.flash = { type: 'success', message: 'Penilaian skripsi pembimbing berhasil dikirim & dikunci.' };
  res.redirect(`/dosen/penilaian-skripsi-pembimbing/${sidang.id}`);
});

app.get('/dosen/penilaian-skripsi-penguji', requireAuth, requireRole('dosen'), (req, res) => {
  const vd = getBaseViewData(req, 'dosen/penilaian-skripsi-penguji', 'Penilaian Skripsi Penguji', [{ label: 'Sidang Skripsi' }, { label: 'Penilaian Penguji' }]);
  const sidangList = store.sidang.filter(s => s.jenis_sidang === 'skripsi').map(s => {
    const m = findMahasiswa(s.mahasiswa_id);
    return {
      ...s,
      nama: m ? m.nama : '-',
      nim: m ? m.nim : '-',
      prodi_kelas: m ? `${m.prodi} • ${m.kelas}` : '-',
      lokasi: getLokasiLengkap(s),
      waktu: `${s.jam_mulai} - ${s.jam_selesai} WIB`,
      status_label: s.waktu_finalisasi ? 'Difinalisasi' : 'Terjadwal',
    };
  });
  res.render('dosen/penilaian-skripsi-penguji/index', { ...vd, rows: sidangList });
});

app.get('/dosen/penilaian-skripsi-penguji/:id', requireAuth, requireRole('dosen'), (req, res) => {
  const sidang = store.sidang.find(s => s.id === Number(req.params.id) && s.jenis_sidang === 'skripsi');
  if (!sidang) return res.status(404).render('errors/404');
  const m = findMahasiswa(sidang.mahasiswa_id);
  const pemb = findDosen(sidang.pembimbing_id);
  const penInfo = sidang.penilaian_penguji || { nilai_kriteria: {}, nilai_akhir: null, status_kelulusan: '', catatan_revisi: '', waktu_finalisasi: null };

  res.render('dosen/penilaianSkripsiPenguji/assessment', {
    ...getBaseViewData(req, 'dosen/penilaian-skripsi-penguji', 'Form Nilai Skripsi Penguji', []),
    assessment: {
      sidang: { ...sidang, peran_penguji: 'ketua_penguji' },
      peserta: [{ peserta_sidang_id: sidang.id, nama: m ? m.nama : '-', nim: m ? m.nim : '-', kelas: m ? m.kelas : '', kode_prodi: m ? m.prodi : '', penilaian_lengkap: Boolean(penInfo.waktu_finalisasi) }],
      kriteria: store.kriteriaSkripsiPenguji,
      jenis_nilai: { A: 'Penguasaan Materi', B: 'Evaluasi & Artefak' },
      revisi_types: { 1: 'Revisi Laporan', 2: 'Revisi Sistem' },
      peserta_terpilih: {
        peserta_sidang_id: sidang.id,
        nama: m ? m.nama : '-',
        nim: m ? m.nim : '-',
        program_studi: m ? m.prodi_nama : '-',
        kelas: m ? m.kelas : '-',
        dosen_pembimbing: pemb ? pemb.nama : '-',
        judul: m ? m.judul_skripsi : '-',
        sub_judul: m ? m.sub_judul : '-',
        status_kehadiran: sidang.status_kehadiran || 'hadir',
        nilai_kriteria: penInfo.nilai_kriteria || {},
        nilai_jenis: { A: 45, B: 45 },
        nilai_akhir: penInfo.nilai_akhir,
        catatan_revisi: { 1: penInfo.catatan_revisi, 2: '' },
      },
    },
  });
});

app.post('/dosen/penilaian-skripsi-penguji/store', requireAuth, requireRole('dosen'), (req, res) => {
  const { sidang_id, nilai, catatan_revisi, aksi, status_kehadiran } = req.body;
  const sidang = store.sidang.find(s => s.id === Number(sidang_id));
  if (!sidang) return res.redirect('/dosen/penilaian-skripsi-penguji');

  if (aksi === 'kehadiran') {
    sidang.status_kehadiran = status_kehadiran;
  } else {
    sidang.penilaian_penguji = sidang.penilaian_penguji || {};
    sidang.penilaian_penguji.nilai_kriteria = nilai || {};
    sidang.penilaian_penguji.catatan_revisi = catatan_revisi ? (catatan_revisi[1] || '') : '';
    sidang.penilaian_penguji.nilai_akhir = 90.45;
    sidang.penilaian_penguji.waktu_finalisasi = new Date().toISOString().replace('T', ' ').slice(0, 19);
    sidang.waktu_finalisasi = sidang.penilaian_penguji.waktu_finalisasi;
    sidang.status = 'selesai';
    sidang.hasil = 'lulus';
    sidang.status_kelulusan = 'Lulus';
    sidang.nilai_akhir = 90.45;

    const m = findMahasiswa(sidang.mahasiswa_id);
    if (m) {
      m.status_progres = 'Lulus';
      m.nilai_akhir = 90.45;
    }
  }

  req.session.flash = { type: 'success', message: 'Penilaian skripsi penguji berhasil dikirim & dikunci.' };
  res.redirect(`/dosen/penilaian-skripsi-penguji/${sidang.id}`);
});

// Stub index lists for unmigrated auxiliary assessment index views
app.get('/dosen/penilaian-skripsi-pembimbing/index', requireAuth, requireRole('dosen'), (req, res) => res.redirect('/dosen/penilaian-skripsi-pembimbing'));
app.get('/dosen/penilaian-skripsi-penguji/index', requireAuth, requireRole('dosen'), (req, res) => res.redirect('/dosen/penilaian-skripsi-penguji'));

// Catch-all 404
app.use((req, res) => {
  res.status(404).render('errors/404', {
    homeUrl: req.session.user ? `/${req.session.user.tipe_profil}` : '/auth',
    userName: req.session.user ? req.session.user.nama : 'Tamu',
    initials: 'TM',
    profileHref: null,
    menuHref: (u) => '/' + u,
    crumbs: [],
    activeUrl: '',
  });
});

app.listen(Number(PORT), HOST, () => {
  console.log(`SIDANG Node.js server running on http://${HOST}:${PORT}`);
});
