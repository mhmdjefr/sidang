<?php $baseUrl = htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>
  <footer class="site-footer">
    <div class="footer-inner">
      <a class="footer-brand" href="<?= $baseUrl ?>/"><img src="<?= $baseUrl ?>/assets/img/logoPNJ.png" alt=""><span>Politeknik Negeri Jakarta</span></a>
      <span>SIDANG · Sistem Penilaian Sempro dan Skripsi</span>
    </div>
  </footer>
  <script>
    (() => {
      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const revealTargets = document.querySelectorAll([
        '.page-banner-inner',
        '.about-heading', '.about-copy',
        '.value-section .section-heading', '.value-card',
        '.consideration-heading', '.consideration-copy',
        '.closing-inner > *',
        '.about-detail > *',
        '.purpose-section .section-heading', '.purpose-card',
        '.about-callout > *',
        '.feature-details .section-heading', '.feature-detail-card',
        '.feature-roles-inner > *'
      ].join(','));
      const revealContent = () => {
        if (reducedMotion) return;
        const directions = ['from-left', 'from-right', 'from-bottom'];
        revealTargets.forEach((element, index) => {
          element.classList.add('reveal-item', directions[index % directions.length]);
          element.style.setProperty('--reveal-delay', `${(index % 4) * 80}ms`);
        });
        const show = (element) => element.classList.add('is-revealed');
        if (!('IntersectionObserver' in window)) {
          revealTargets.forEach(show);
          return;
        }
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            show(entry.target);
            observer.unobserve(entry.target);
          });
        }, { threshold: .12 });
        revealTargets.forEach((element) => observer.observe(element));
      };
      if (reducedMotion) {
        revealTargets.forEach((element) => element.classList.add('is-revealed'));
        return;
      }
      revealContent();
      document.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', (event) => {
          const destination = new URL(link.href, window.location.href);
          const samePage = destination.href === window.location.href || destination.hash;
          const opensNewContext = link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0;
          if (samePage || opensNewContext || destination.origin !== window.location.origin) return;
          event.preventDefault();
          window.location.href = destination.href;
        });
      });
    })();
  </script>
</body>
</html>
