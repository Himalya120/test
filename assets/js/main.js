/* حنیف — اسکریپت پایهٔ همهٔ صفحات: هیچ بخشی را پنهان نمی‌کند و هر ویجت را جداگانه و بی‌خطر اجرا می‌کند. */
(function () {
  'use strict';

  /* Reveal safety: هر عنصر .reveal را همیشه نمایان می‌کند (هیچ بخشی برای همیشه پنهان نمی‌ماند). */
  function revealAllSafety() {
    try {
      var list = document.querySelectorAll('.reveal');
      for (var i = 0; i < list.length; i++) {
        list[i].classList.add('in');
        list[i].style.opacity = '';
        list[i].style.transform = '';
      }
    } catch (e) {}
  }
  window.revealAllSafety = revealAllSafety;

  function safe(name, fn) {
    try { fn(); } catch (e) {
      if (window.console && console.warn) console.warn('[hanief] ' + name + ' skipped:', e);
    }
  }

  function boot() {
    safe('reveal', revealAllSafety);
    /* mobile taskbar menu fallback (concept_shell.js also handles it) */
    safe('menu', function () {
      var btn = document.getElementById('menuBtn');
      var nav = document.getElementById('taskNav');
      var bar = document.getElementById('top');
      if (!btn || !nav || !bar) return;
      function close() { bar.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
      document.addEventListener('click', function (e) {
        if (!bar.classList.contains('open')) return;
        if (e.target && e.target.closest && (e.target.closest('#taskNav') || e.target.closest('#menuBtn'))) return;
        close();
      });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
  window.addEventListener('load', function () {
    safe('reveal-load', revealAllSafety);
    setTimeout(function () { safe('reveal-timeout', revealAllSafety); }, 900);
  });
  setTimeout(function () { safe('reveal-timeout2', revealAllSafety); }, 1800);
})();
