/* Setări și stare sistem: inelul de progres al listei de lansare, cu umplere animată. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  Array.prototype.forEach.call(document.querySelectorAll('[data-launch]'), function (box) {
    var pct = Math.max(0, Math.min(100, +box.getAttribute('data-launch') || 0));
    var fg = box.querySelector('.ring-fg');
    if (!fg) { return; }
    box.classList.toggle('is-complete', pct === 100);
    var set = function () { fg.style.strokeDashoffset = String(100 - pct); };
    if (reduce) { set(); } else { requestAnimationFrame(function () { requestAnimationFrame(set); }); }
  });
  /* Elementele listei apar pe rând */
  Array.prototype.forEach.call(document.querySelectorAll('.checklist li'), function (li, i) { li.style.animationDelay = (120 + i * 45) + 'ms'; });
})();
