/* Progressive-enhancement scroll-reveal.
   Adds a <html> "js" class and fades content in as it scrolls into view.
   Safe fallback: if JS is off, reduced-motion is preferred, or IntersectionObserver
   is unavailable, nothing is hidden and everything renders normally. */
(function () {
  'use strict';
  var selectors = [
    '.section-heading', '.learning-step', '.category-card', '.course-card',
    '.mentor-card', '.recommendation-card', '.homepage-gallery-card',
    '.article-card', '.ai-banner', '.stats-strip', '.cta-section'
  ];
  var elements = document.querySelectorAll(selectors.join(','));
  if (!elements.length) return;
  if (!('IntersectionObserver' in window)) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  document.documentElement.classList.add('js');

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

  elements.forEach(function (el) { observer.observe(el); });

  /* Graceful image fallback: if an image fails to load, hide it and show
     the sibling fallback text/initials instead of a broken-image icon. */
  document.querySelectorAll('img').forEach(function (img) {
    img.addEventListener('error', function () {
      var parent = img.parentElement;
      if (!parent) return;
      img.classList.add('image-failed');
      img.style.display = 'none';
      var fallback = parent.querySelector('span');
      if (fallback) fallback.style.display = '';
      var figure = parent.closest('figure');
      if (figure) figure.style.display = 'none';
    });
  });
})();

/* ─── Background image click-to-cycle ─── */
(function () {
  'use strict';
  var container = document.getElementById('pageBackgrounds');
  var images = document.querySelectorAll('.page-bg-img');
  if (!container || images.length === 0) return;

  container.removeAttribute('hidden');

  var current = 0;
  var total = images.length;

  function show(index) {
    images[current].classList.remove('page-bg-active');
    current = ((index % total) + total) % total;
    images[current].classList.add('page-bg-active');
  }

  /* Cycle on click — ignore clicks on interactive elements */
  document.addEventListener('click', function (event) {
    var target = event.target;
    var interactive = target.closest('a, button, input, textarea, select, label, [contenteditable="true"], .ai-widget, .ai-widget-launcher, .read-aloud-toggle, .menu-toggle, .theme-toggle');
    if (interactive) return;
    if (target.closest('.flash, .form-error, .form-success')) return;
    show(current + 1);
  });

  /* Show hint once per session */
  if (!sessionStorage.getItem('ss_bg_hint_seen')) {
    var hint = document.createElement('div');
    hint.className = 'bg-click-hint';
    hint.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><polyline points="12 6 12 12 16 14" fill="none" stroke="currentColor" stroke-width="2"/></svg><span>Click anywhere to change background</span>';
    hint.addEventListener('click', function () { hint.remove(); });
    document.body.appendChild(hint);
    setTimeout(function () { hint.remove(); }, 4000);
    sessionStorage.setItem('ss_bg_hint_seen', '1');
  }
})();

/* ─── Social media click-to-play embeds ─── */
(function () {
  'use strict';
  document.querySelectorAll('.social-embed-wrap').forEach(function (wrap) {
    var embedUrl = wrap.getAttribute('data-embed');
    if (!embedUrl) return;
    var iframe = wrap.querySelector('iframe.social-embed');
    var playBtn = wrap.querySelector('.social-play');
    if (!iframe || !playBtn) return;

    function loadEmbed() {
      if (wrap.classList.contains('playing')) return;
      wrap.classList.add('playing');
      iframe.src = embedUrl;
      iframe.style.display = 'block';
    }

    playBtn.addEventListener('click', function (event) {
      event.stopPropagation();
      loadEmbed();
    });

    wrap.addEventListener('click', function (event) {
      if (event.target.closest('a, button')) return;
      loadEmbed();
    });
  });
})();