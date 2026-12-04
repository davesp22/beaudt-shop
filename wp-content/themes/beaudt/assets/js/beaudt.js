/* Beaud't : apparition au défilement et lightbox de la galerie. Sans dépendance. */
(function () {
  // Apparition douce des sections
  var items = document.querySelectorAll('.beaudt-reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-visible'); });
  }

  // Lightbox : clic sur une photo de la galerie
  var gallery = document.querySelectorAll('.beaudt-gallery img');
  if (!gallery.length) return;
  var box = document.createElement('div');
  box.className = 'beaudt-lightbox';
  box.setAttribute('role', 'dialog');
  box.setAttribute('aria-modal', 'true');
  box.innerHTML = '<button type="button" aria-label="Fermer">&times;</button><img alt="">';
  document.body.appendChild(box);
  var big = box.querySelector('img');
  var close = function () { box.classList.remove('is-open'); };
  gallery.forEach(function (img) {
    img.setAttribute('tabindex', '0');
    var open = function () { big.src = img.currentSrc || img.src; big.alt = img.alt; box.classList.add('is-open'); box.querySelector('button').focus(); };
    img.addEventListener('click', open);
    img.addEventListener('keydown', function (e) { if (e.key === 'Enter') open(); });
  });
  box.addEventListener('click', function (e) { if (e.target !== big) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
