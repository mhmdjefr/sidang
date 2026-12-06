<?php
$slug = $profile_type . '/profile';
$breadcrumb = 'Profil';
require __DIR__ . '/../layout/header.php';
$labels = [
    'nama' => 'Nama lengkap',
    'identifier' => $profile_type === 'mahasiswa' ? 'NIM' : 'NIP',
    'email' => 'Email',
    'status' => 'Status akun',
    'status_mahasiswa' => 'Status mahasiswa',
    'peran' => 'Peran',
    'program_studi' => 'Program studi',
    'jenjang' => 'Jenjang',
    'jurusan' => 'Jurusan',
    'kelas' => 'Kelas',
    'angkatan' => 'Angkatan',
    'semester' => 'Semester',
    'tahun_akademik' => 'Tahun akademik',
    'nomor_telepon' => 'Nomor telepon',
    'tanggal_lahir' => 'Tanggal lahir',
    'alamat' => 'Alamat',
];
$fields = $profile_type === 'mahasiswa'
    ? ['nama', 'identifier', 'email', 'status', 'status_mahasiswa', 'program_studi', 'jenjang', 'jurusan', 'kelas', 'angkatan', 'semester', 'tahun_akademik', 'nomor_telepon', 'tanggal_lahir', 'alamat']
    : ['nama', 'identifier', 'email', 'status', 'peran'];
$e = static fn($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="container-fluid py-3">
    <div class="mb-4">
        <h1 class="h4 mb-1">Profil <?= $profile_type === 'mahasiswa' ? 'Mahasiswa' : 'Dosen' ?></h1>
        <p class="text-secondary mb-0">Detail data pribadi dan informasi akun Anda.</p>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <dl class="row mb-0 p-3 p-md-4">
                <?php foreach ($fields as $field): ?>
                    <dt class="col-sm-4 col-lg-3 py-2 text-secondary"><?= $e($labels[$field]) ?></dt>
                    <dd class="col-sm-8 col-lg-9 py-2 mb-0"><?= $e($profile[$field] ?? '') ?: '<span class="text-secondary">Belum diisi</span>' ?></dd>
                <?php endforeach; ?>
            </dl>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
