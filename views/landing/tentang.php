<?php
$activePage = 'tentang';
$pageTitle = 'Tentang SIDANG';
$pageDescription = 'Kenali SIDANG, sistem pengelolaan seminar proposal dan sidang skripsi Politeknik Negeri Jakarta.';
require __DIR__ . '/partials/header.php';
?>
  <main>
    <section class="page-banner page-banner-photo">
      <img class="page-banner-image" src="<?= $baseUrl ?>/assets/img/hero-collaboration.jpg" alt="Mahasiswa berdiskusi dalam proses belajar">
      <div class="page-banner-overlay" aria-hidden="true"></div>
      <div class="section-container page-banner-inner">
        <span class="section-kicker">POLITEKNIK NEGERI JAKARTA</span>
        <h1>Tentang SIDANG</h1>
        <p>Berangkat dari kebutuhan untuk membuat proses akhir studi terasa lebih jelas, manusiawi, dan mudah diikuti bersama.</p>
        <div class="page-breadcrumb"><a href="<?= $baseUrl ?>/">Beranda</a><span>/</span><span>Tentang</span></div>
      </div>
    </section>

    <section class="about-detail about-detail-horizontal section-container">
      <div class="about-detail-heading">
        <span class="section-kicker">LATAR BELAKANG</span>
        <h2>Ketika proses penting membutuhkan ruang yang lebih jelas.</h2>
      </div>
      <div class="about-detail-copy">
        <p>Proses seminar proposal dan sidang skripsi melibatkan banyak orang, jadwal, dokumen, serta tindak lanjut. Dalam keseharian, informasi tersebut dapat tersebar dan membuat mahasiswa, dosen, maupun komite harus memastikan hal yang sama berulang kali.</p>
        <p>SIDANG dibuat untuk menjawab kebutuhan itu: menyediakan satu ruang digital yang membantu setiap pihak menemukan informasi yang relevan pada waktunya. Tujuannya bukan membuat proses terasa kaku, melainkan memberi struktur agar perhatian dapat kembali pada bimbingan, kesiapan, dan kualitas karya.</p>
      </div>
    </section>

    <section class="purpose-section">
      <div class="section-container">
        <div class="section-heading">
          <span class="section-kicker">PRINSIP YANG DIPEGANG</span>
          <h2>Dibuat untuk mendukung, bukan mengambil alih.</h2>
          <p>Setiap keputusan akademik tetap berada pada orang-orang yang menjalani dan membimbing prosesnya.</p>
        </div>
        <div class="purpose-grid">
          <article class="purpose-card"><span>01</span><h3>Jelas dan mudah ditelusuri</h3><p>Informasi penting disusun agar langkah dan tindak lanjut tidak mudah terlewat.</p></article>
          <article class="purpose-card"><span>02</span><h3>Menghargai peran setiap orang</h3><p>Mahasiswa, dosen, dan komite memiliki kebutuhan informasi yang berbeda namun saling terhubung.</p></article>
          <article class="purpose-card"><span>03</span><h3>Berpijak pada proses nyata</h3><p>Sistem hadir untuk mendukung koordinasi sehari-hari, bukan menjanjikan proses tanpa tantangan.</p></article>
        </div>
      </div>
    </section>

    <section class="about-callout section-container">
      <div class="about-callout-copy"><span class="section-kicker">JELAJAHI SISTEM</span><h2>Lihat fitur yang mendukung setiap tahapan.</h2>
        <a class="button button-primary" href="<?= $baseUrl ?>/fitur">Jelajahi fitur <span aria-hidden="true">→</span></a>
      </div>
      <img class="about-callout-student" src="<?= $baseUrl ?>/assets/img/mahasiswa-buku.png" alt="Mahasiswa tersenyum sambil memegang buku" loading="lazy">
    </section>
  </main>
<?php require __DIR__ . '/partials/footer.php'; ?>
