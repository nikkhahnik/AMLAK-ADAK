(function () {
  'use strict';
  var root = document.querySelector('[data-gallery]');
  var box = document.querySelector('[data-lightbox]');
  if (!root || !box) return;

  var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
  var hero = root.querySelector('[data-hero]');
  var caption = root.querySelector('[data-caption]');
  var buttons = Array.prototype.slice.call(root.querySelectorAll('.prop-thumb'));
  var large = box.querySelector('[data-large]');
  var index = 0;

  function pictureSource(img) {
    var pic = img && img.parentNode;
    return pic && pic.tagName === 'PICTURE' ? pic.querySelector('source') : null;
  }

  function select(i) {
    if (!buttons.length) return;
    index = (i + buttons.length) % buttons.length;
    var button = buttons[index];
    var name = button.getAttribute('data-caption') || button.getAttribute('aria-label') || '';
    var jpg = button.getAttribute('data-jpg');
    var webp = button.getAttribute('data-webp');
    var heroSource = pictureSource(hero);
    if (heroSource && webp) heroSource.srcset = webp;
    if (jpg) hero.src = jpg;
    hero.alt = name;
    buttons.forEach(function (b, j) { b.setAttribute('aria-pressed', j === index ? 'true' : 'false'); });
    if (caption) caption.textContent = name + ' · ' + fa(index + 1) + ' از ' + fa(buttons.length);
    if (box.open) {
      large.src = hero.src;
      large.alt = name;
    }
  }

  buttons.forEach(function (b, i) { b.addEventListener('click', function () { select(i); }); });
  var enlarge = root.querySelector('[data-enlarge]');
  if (enlarge) enlarge.addEventListener('click', function () {
    large.src = hero.src;
    large.alt = hero.alt;
    if (typeof box.showModal === 'function') box.showModal();
  });
  var closeBtn = box.querySelector('[data-close]');
  if (closeBtn) closeBtn.addEventListener('click', function () { box.close(); });
  var nextBtn = box.querySelector('[data-next]');
  if (nextBtn) nextBtn.addEventListener('click', function () { select(index + 1); });
  var prevBtn = box.querySelector('[data-prev]');
  if (prevBtn) prevBtn.addEventListener('click', function () { select(index - 1); });
  box.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
      e.preventDefault();
      select(index + (e.key === 'ArrowLeft' ? 1 : -1));
    }
  });
  box.addEventListener('click', function (e) { if (e.target === box) box.close(); });
})();
