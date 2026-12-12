<?php
$activePage = 'beranda';
$pageTitle = 'Sistem Penilaian Sempro dan Skripsi';
require __DIR__ . '/partials/header.php';
?>
  <main>
    <section class="hero hero-carousel" aria-label="Pesan utama SIDANG" data-carousel>
      <div class="hero-slides">
        <article class="hero-slide is-active" aria-hidden="false">
          <img class="hero-photo" src="<?= $baseUrl ?>/assets/img/mahasiswa-diskusi.jpg" alt="Mahasiswa berdiskusi bersama mengerjakan tugas" fetchpriority="high">
          <div class="hero-overlay" aria-hidden="true"></div>
          <div class="hero-content">
            <span class="hero-kicker"><span></span> POLITEKNIK NEGERI JAKARTA</span>
            <h1>Seminar dan sidang,<br>dalam satu <em>alur jelas.</em></h1>
            <p>Kelola bimbingan, jadwal, dan tindak lanjut seminar proposal hingga sidang skripsi dalam satu alur yang mudah diikuti.</p>
            <a class="btn button button-light" href="<?= $baseUrl ?>/auth">Masuk ke SIDANG <span aria-hidden="true">→</span></a>
          </div>
        </article>
        <article class="hero-slide" aria-hidden="true">
          <img class="hero-photo hero-photo-shift" src="<?= $baseUrl ?>/assets/img/hero-collaboration.jpg" alt="Mahasiswa berkolaborasi dalam diskusi akademik" loading="lazy">
          <div class="hero-overlay hero-overlay-warm" aria-hidden="true"></div>
          <div class="hero-content">
            <span class="hero-kicker"><span></span> BERSAMA DALAM PROSES</span>
            <h1>Proses lebih ringan<br>saat semua pihak <em>terhubung.</em></h1>
            <p>Mahasiswa, dosen, dan komite dapat mengikuti informasi yang relevan untuk menjaga koordinasi tetap jelas.</p>
            <a class="btn button button-light" href="<?= $baseUrl ?>/tentang">Kenali latar belakangnya <span aria-hidden="true">→</span></a>
          </div>
        </article>
        <article class="hero-slide" aria-hidden="true">
          <img class="hero-photo hero-photo-close" src="<?= $baseUrl ?>/assets/img/hero-presentation.jpg" alt="Mahasiswa mempresentasikan hasil kerja di kelas" loading="lazy">
          <div class="hero-overlay hero-overlay-soft" aria-hidden="true"></div>
          <div class="hero-content">
            <span class="hero-kicker"><span></span> RUANG UNTUK FOKUS</span>
            <h1>Informasi tertata,<br>agar kamu fokus <em>berkarya.</em></h1>
            <p>Temukan jadwal, catatan bimbingan, dan revisi dengan lebih mudah agar kamu bisa fokus pada persiapan berikutnya.</p>
            <a class="btn button button-light" href="<?= $baseUrl ?>/fitur">Lihat dukungan yang tersedia <span aria-hidden="true">→</span></a>
          </div>
        </article>
      </div>
      <aside class="card card-border hero-process-card" aria-label="Tahapan akademik yang didukung SIDANG">
        <div class="card-body">
          <div class="hero-process-heading">
            <div>
              <span class="hero-process-kicker">ALUR AKADEMIK</span>
              <h2>Dari proposal<br>hingga sidang</h2>
            </div>
            <span class="badge badge-primary hero-process-badge">SIDANG</span>
          </div>
          <ol class="hero-process-list">
            <li><span class="hero-process-number">01</span><span><strong>Bimbingan proposal</strong><small>Susun ide bersama pembimbing</small></span></li>
            <li><span class="hero-process-number">02</span><span><strong>Seminar proposal</strong><small>Siapkan tahapan seminar</small></span></li>
            <li><span class="hero-process-number">03</span><span><strong>Bimbingan skripsi</strong><small>Pantau catatan dan revisi</small></span></li>
            <li><span class="hero-process-number">04</span><span><strong>Sidang skripsi</strong><small>Lanjutkan hingga tahap akhir</small></span></li>
          </ol>
          <a class="hero-process-link" href="<?= $baseUrl ?>/fitur">Jelajahi fitur <span aria-hidden="true">→</span></a>
        </div>
      </aside>
      <div class="hero-carousel-controls" aria-label="Kontrol carousel">
        <button class="hero-carousel-button" type="button" data-carousel-previous aria-label="Pesan sebelumnya">←</button>
        <div class="hero-carousel-dots" role="tablist" aria-label="Pilih pesan hero">
          <button class="is-active" type="button" role="tab" aria-selected="true" aria-label="Tampilkan pesan 1" data-carousel-dot="0"></button>
          <button type="button" role="tab" aria-selected="false" aria-label="Tampilkan pesan 2" data-carousel-dot="1"></button>
          <button type="button" role="tab" aria-selected="false" aria-label="Tampilkan pesan 3" data-carousel-dot="2"></button>
        </div>
        <button class="hero-carousel-button" type="button" data-carousel-next aria-label="Pesan berikutnya">→</button>
      </div>
      <span class="hero-caption">A CLEARER PROCESS <i></i> A SHARED UNDERSTANDING</span>
    </section>

    <section class="about">
      <div class="about-inner">
        <div class="about-heading">
          <span class="section-kicker">SATU ALUR AKADEMIK</span>
          <h2>Fokus pada proses,<br><span>tanpa merasa sendirian.</span></h2>
        </div>
        <div class="about-copy">
          <p>Menjelang seminar atau sidang, pertanyaan kecil sering terasa besar: apa yang harus disiapkan, kapan jadwal berubah, dan apakah revisi sudah tercatat? SIDANG dirancang sebagai ruang bersama agar informasi penting tidak tercecer dan setiap peran dapat bergerak dengan lebih tenang.</p>
          <a class="about-link" href="<?= $baseUrl ?>/tentang">Mengapa SIDANG dibuat <span aria-hidden="true">→</span></a>
        </div>
      </div>
    </section>

    <section class="value-section">
      <div class="section-container">
        <div class="section-heading">
          <span class="section-kicker">YANG INGIN KAMI BANTU</span>
          <h2>Hal kecil yang membuat proses terasa lebih ringan.</h2>
          <p>Bukan untuk menggantikan percakapan atau keputusan akademik, tetapi untuk membuat informasi yang menyertainya lebih mudah dijangkau.</p>
        </div>
        <div class="value-grid">
          <article class="card card-border value-card">
            <div class="card-body">
              <div class="value-card-top"><span class="badge badge-soft badge-primary">01</span><span class="value-card-label">PERSIAPAN</span></div>
              <h3 class="card-title">Lebih mudah menyiapkan diri</h3>
              <p>Informasi proses, jadwal, dan tindak lanjut berada pada tempat yang sama sehingga mahasiswa dapat mempersiapkan langkah berikutnya dengan lebih jelas.</p>
            </div>
          </article>
          <article class="card card-border value-card">
            <div class="card-body">
              <div class="value-card-top"><span class="badge badge-soft badge-primary">02</span><span class="value-card-label">KOORDINASI</span></div>
              <h3 class="card-title">Koordinasi yang lebih terbuka</h3>
              <p>Mahasiswa, dosen, dan komite melihat informasi sesuai tanggung jawabnya, sehingga komunikasi dapat berangkat dari data yang sama.</p>
            </div>
          </article>
          <article class="card card-border value-card">
            <div class="card-body">
              <div class="value-card-top"><span class="badge badge-soft badge-primary">03</span><span class="value-card-label">DOKUMENTASI</span></div>
              <h3 class="card-title">Riwayat yang lebih rapi</h3>
              <p>Catatan penting dan hasil proses terdokumentasi untuk membantu pengguna kembali melihat apa yang telah dikerjakan.</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section class="consideration-section closing-section">
      <div class="section-container final-home-inner">
        <div class="consideration-inner">
          <div class="consideration-heading">
            <span class="section-kicker">HAL YANG PERLU DIINGAT</span>
            <h2>Sistem membantu, tetapi proses akademik tetap tentang manusia.</h2>
          </div>
          <div class="consideration-copy">
            <p>SIDANG tidak menentukan kelayakan akademik, menggantikan arahan dosen, atau menyelesaikan revisi secara otomatis. Keputusan dan diskusi tetap berada pada mahasiswa, dosen, serta komite.</p>
            <p>Informasi yang baik juga bergantung pada pembaruan dari setiap pihak. Karena itu, gunakan sistem sebagai pendamping untuk berkomunikasi, bukan sebagai pengganti komunikasi.</p>
          </div>
        </div>
        <div class="closing-inner">
          <div><span class="section-kicker">MULAI DI SINI</span><h2>Siap melanjutkan proses akademikmu?</h2></div>
          <a class="btn button button-light" href="<?= $baseUrl ?>/auth">Masuk ke SIDANG <span aria-hidden="true">→</span></a>
        </div>
      </div>
    </section>
  </main>
  <script>
    (() => {
      const carousel = document.querySelector('[data-carousel]');
      if (!carousel) return;
      const slides = [...carousel.querySelectorAll('.hero-slide')];
      const dots = [...carousel.querySelectorAll('[data-carousel-dot]')];
      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let current = 0;
      let timer;
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
      const showSlide = (next) => {
        current = (next + slides.length) % slides.length;
        slides.forEach((slide, index) => {
          const active = index === current;
          slide.classList.toggle('is-active', active);
          slide.setAttribute('aria-hidden', String(!active));
        });
        dots.forEach((dot, index) => {
          const active = index === current;
          dot.classList.toggle('is-active', active);
          dot.setAttribute('aria-selected', String(active));
        });
      };
      const restart = () => {
        if (reducedMotion.matches) return;
        window.clearInterval(timer);
        timer = window.setInterval(() => showSlide(current + 1), 7000);
      };
      carousel.querySelector('[data-carousel-previous]').addEventListener('click', () => { showSlide(current - 1); restart(); });
      carousel.querySelector('[data-carousel-next]').addEventListener('click', () => { showSlide(current + 1); restart(); });
      dots.forEach((dot, index) => dot.addEventListener('click', () => { showSlide(index); restart(); }));
      carousel.addEventListener('mouseenter', () => window.clearInterval(timer));
      carousel.addEventListener('mouseleave', restart);
      carousel.addEventListener('focusin', () => window.clearInterval(timer));
      carousel.addEventListener('focusout', (event) => { if (!carousel.contains(event.relatedTarget)) restart(); });
      reduceMotion.addEventListener?.('change', restart);
      restart();
    })();
  </script>
<?php require __DIR__ . '/partials/footer.php'; ?>
