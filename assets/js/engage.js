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