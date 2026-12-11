<?php
$activePage = 'fitur';
$pageTitle = 'Fitur SIDANG';
$pageDescription = 'Jelajahi fitur bimbingan, seminar proposal, sidang skripsi, penilaian, dan rekap hasil dalam SIDANG.';
require __DIR__ . '/partials/header.php';
?>
  <main>
    <section class="page-banner page-banner-photo page-banner-feature">
      <img class="page-banner-image" src="<?= $baseUrl ?>/assets/img/hero-presentation.jpg" alt="Mahasiswa mempresentasikan hasil kerja dalam proses akademik">
      <div class="page-banner-overlay" aria-hidden="true"></div>
      <div class="section-container page-banner-inner">
        <span class="section-kicker">DUKUNGAN UNTUK SETIAP TAHAP</span>
        <h1>Fitur SIDANG</h1>
        <p>Temukan fitur yang membantu mengelola proses akademik mahasiswa, dosen, dan komite.</p>
        <div class="page-breadcrumb"><a href="<?= $baseUrl ?>/">Beranda</a><span>/</span><span>Fitur</span></div>
      </div>
    </section>

    <section class="feature-details section-container">
      <div class="section-heading">
        <span class="section-kicker">DALAM SATU SISTEM</span>
        <h2>Dari bimbingan sampai hasil akhir.</h2>
        <p>Fitur SIDANG mencakup tahapan utama seminar proposal dan sidang skripsi.</p>
      </div>
      <div class="feature-detail-grid">
        <article class="feature-detail-card">
          <span class="detail-number">01</span>
          <span class="detail-icon" aria-hidden="true">01</span>
          <h3>Bimbingan proposal dan skripsi</h3>
          <p>Kelola jadwal bimbingan, catatan perkembangan, dan informasi mahasiswa bimbingan.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">02</span>
          <span class="detail-icon" aria-hidden="true">02</span>
          <h3>Pengajuan dan penjadwalan</h3>
          <p>Dukung pengajuan seminar proposal dan sidang skripsi beserta pengaturan jadwal kegiatan.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">03</span>
          <span class="detail-icon" aria-hidden="true">03</span>
          <h3>Penilaian dan rubrik</h3>
          <p>Kelola proses penilaian proposal dan skripsi serta rubrik yang digunakan dalam kegiatan.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">04</span>
          <span class="detail-icon" aria-hidden="true">04</span>
          <h3>Rekap hasil</h3>
          <p>Lihat rangkuman hasil seminar proposal dan sidang skripsi sesuai akses pengguna.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">05</span>
          <span class="detail-icon" aria-hidden="true">05</span>
          <h3>Catatan revisi</h3>
          <p>Pantau tindak lanjut revisi proposal dan skripsi dari pembimbing maupun penguji.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">06</span>
          <span class="detail-icon" aria-hidden="true">06</span>
          <h3>Pengelolaan akademik</h3>
          <p>Bantu komite mengatur data mahasiswa, dosen, kegiatan, program studi, kelas, dan lokasi.</p>
        </article>
      </div>
    </section>

    <section class="feature-roles">
      <div class="section-container feature-roles-inner">
        <div><span class="section-kicker">AKSES BERDASARKAN PERAN</span><h2>Fitur yang relevan untuk setiap pengguna.</h2></div>
        <p>Mahasiswa memantau prosesnya, dosen membimbing dan menilai, sementara komite mengelola kegiatan dan data pendukung.</p>
      </div>
    </section>

    <section class="about-callout section-container">
      <div><span class="section-kicker">MULAI MENGGUNAKAN SIDANG</span><h2>Masuk untuk melihat ruang kerjamu.</h2></div>
      <a class="button button-primary" href="<?= $baseUrl ?>/auth">Masuk ke SIDANG <span aria-hidden="true">→</span></a>
    </section>
  </main>
<?php require __DIR__ . '/partials/footer.php'; ?>
