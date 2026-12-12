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
            <h1>Every milestone<br>deserves a <em>clearer path.</em></h1>
            <p>SIDANG membantu setiap orang yang terlibat tetap memahami langkah berikutnya dalam perjalanan seminar proposal dan skripsi.</p>
            <a class="btn button button-light" href="<?= $baseUrl ?>/auth">Masuk ke SIDANG <span aria-hidden="true">→</span></a>
          </div>
        </article>
        <article class="hero-slide" aria-hidden="true">
          <img class="hero-photo hero-photo-shift" src="<?= $baseUrl ?>/assets/img/hero-collaboration.jpg" alt="Mahasiswa berkolaborasi dalam diskusi akademik" loading="lazy">
          <div class="hero-overlay hero-overlay-warm" aria-hidden="true"></div>
          <div class="hero-content">
            <span class="hero-kicker"><span></span> BERSAMA DALAM PROSES</span>
            <h1>Progress is better<br>when it is <em>shared.</em></h1>
            <p>Dari mahasiswa hingga komite, informasi yang sama membantu percakapan dimulai dari pemahaman yang sama.</p>
            <a class="btn button button-light" href="<?= $baseUrl ?>/tentang">Kenali latar belakangnya <span aria-hidden="true">→</span></a>
          </div>
        </article>
        <article class="hero-slide" aria-hidden="true">
          <img class="hero-photo hero-photo-close" src="<?= $baseUrl ?>/assets/img/hero-presentation.jpg" alt="Mahasiswa mempresentasikan hasil kerja di kelas" loading="lazy">
          <div class="hero-overlay hero-overlay-soft" aria-hidden="true"></div>
          <div class="hero-content">
            <span class="hero-kicker"><span></span> RUANG UNTUK FOKUS</span>
            <h1>Clarity makes room<br>for better <em>work.</em></h1>
            <p>Biarkan informasi proses tersusun rapi, agar perhatian dapat kembali pada persiapan, bimbingan, dan karya terbaikmu.</p>
            <a class="btn button button-light" href="<?= $baseUrl ?>/fitur">Lihat dukungan yang tersedia <span aria-hidden="true">→</span></a>
          </div>
        </article>
      </div>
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
            <span>01</span>
            <h3>Lebih mudah menyiapkan diri</h3>
            <p>Informasi proses, jadwal, dan tindak lanjut berada pada tempat yang sama sehingga mahasiswa dapat mempersiapkan langkah berikutnya dengan lebih jelas.</p>
          </article>
          <article class="card card-border value-card">
            <span>02</span>
            <h3>Koordinasi yang lebih terbuka</h3>
            <p>Mahasiswa, dosen, dan komite melihat informasi sesuai tanggung jawabnya, sehingga komunikasi dapat berangkat dari data yang sama.</p>
          </article>
          <article class="card card-border value-card">
            <span>03</span>
            <h3>Riwayat yang lebih rapi</h3>
            <p>Catatan penting dan hasil proses terdokumentasi untuk membantu pengguna kembali melihat apa yang telah dikerjakan.</p>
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
