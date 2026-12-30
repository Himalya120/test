/* حنیف — رفتار پوستهٔ مشترک: تسک‌بار، پشتیبانی، نمایشگر و توست */
(function () {
  'use strict';
  var H = window.HANIEF || {};

  /* ── منوی موبایل تسک‌بار ── */
  var menuBtn = document.getElementById('menuBtn');
  var taskNav = document.getElementById('taskNav');
  var taskbar = document.getElementById('top');
  if (menuBtn && taskNav && taskbar) {
    var closeMenu = function () {
      taskbar.classList.remove('open');
      menuBtn.setAttribute('aria-expanded', 'false');
    };
    menuBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var on = taskbar.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
    });
    taskNav.addEventListener('click', function (e) {
      if (e.target.closest('a')) closeMenu();
    });
    document.addEventListener('click', function (e) {
      if (!taskbar.classList.contains('open')) return;
      if (e.target.closest('#taskNav') || e.target.closest('#menuBtn')) return;
      closeMenu();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && taskbar.classList.contains('open')) closeMenu();
    });
  }

  /* ── آشکارسازی بخش‌ها و کارت‌های .reveal هنگام ورود به قاب دید ── */
  var reveals = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
  if (reveals.length) {
    var revealNow = function (el) {
      el.classList.add('in');
      el.style.opacity = '';
      el.style.transform = '';
    };
    if ('IntersectionObserver' in window) {
      var revealIO = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { revealNow(en.target); revealIO.unobserve(en.target); }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
      reveals.forEach(function (el) { revealIO.observe(el); });
      var revealInView = function () {
        reveals.forEach(function (el) {
          if (el.classList.contains('in')) return;
          var r = el.getBoundingClientRect();
          if (r.top < window.innerHeight * 0.96 && r.bottom > 0) { revealNow(el); revealIO.unobserve(el); }
        });
      };
      window.addEventListener('load', revealInView);
      window.addEventListener('scroll', revealInView, { passive: true });
      window.addEventListener('resize', revealInView);
      setTimeout(revealInView, 350);
    } else {
      reveals.forEach(revealNow);
    }
  }

  /* ── هایلایت پیوند فعال تسک‌بار با اسکرول (فقط صفحهٔ خانه) ── */
  var spyLinks = Array.prototype.slice.call(document.querySelectorAll('.task-nav a'));
  var spyTargets = ['top', 'moments', 'talk', 'strip', 'about'].map(function (id) { return document.getElementById(id); }).filter(Boolean);
  if ('IntersectionObserver' in window && spyLinks.length && spyTargets.length && document.querySelector('.hero')) {
    var setSpy = function (id) {
      spyLinks.forEach(function (a) {
        var parts = (a.getAttribute('href') || '').split('#');
        var target = (parts.length > 1 && parts[1]) ? parts[1] : 'top';
        a.classList.toggle('is-active', target === id);
      });
    };
    var spy = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) setSpy(en.target.id);
      });
    }, { rootMargin: '-42% 0px -52% 0px', threshold: 0 });
    spyTargets.forEach(function (t) { spy.observe(t); });
    var spyTop = function () { if (window.pageYOffset < 120) setSpy('top'); };
    window.addEventListener('scroll', spyTop, { passive: true });
    spyTop();
  }

  /* ── توست ── */
  var toastWrap = null;
  function toast(msg, kind) {
    if (!toastWrap) {
      toastWrap = document.createElement('div');
      toastWrap.className = 'toast-wrap';
      document.body.appendChild(toastWrap);
    }
    var el = document.createElement('div');
    el.className = 'toast' + (kind ? ' toast--' + kind : '');
    el.textContent = msg;
    toastWrap.appendChild(el);
    setTimeout(function () { el.classList.add('is-out'); }, 3200);
    setTimeout(function () { el.remove(); }, 3700);
  }
  H.toast = toast;
  window.HANIEF = H;

  /* ── پشتیبانی شناور: ارسال پیام + نمایش جواب داخل همان کادر + نشانگر «جواب مشکلت اومده» ── */
  var support = document.getElementById('support');
  if (support) {
    var teaser = document.getElementById('supportTeaser');
    var teaserX = document.getElementById('supportTeaserX');
    var fab = document.getElementById('supportFab');
    var panel = document.getElementById('supportPanel');
    var closeBtn = document.getElementById('supportClose');
    var form = document.getElementById('supportForm');
    var done = document.getElementById('supportDone');
    var again = document.getElementById('supportAgain');
    var err = document.getElementById('supportErr');
    var threadEl = document.getElementById('supportThread');
    var replyBanner = document.getElementById('supportReplyBanner');
    var replyNote = document.getElementById('supportReplyNote');
    var replyNoteBtn = document.getElementById('supportReplyNoteBtn');
    var replyNoteX = document.getElementById('supportReplyNoteX');
    var fabDot = document.getElementById('supportFabDot');

    var TK_KEY = 'hanief_support_tickets';
    var SEEN_KEY = 'hanief_support_seen';
    var tickets = [];
    var noteDismissed = false;
    var loading = false;

    function readStore(key, fb) {
      try { var v = JSON.parse(localStorage.getItem(key) || 'null'); return (v === null || typeof v === 'undefined') ? fb : v; } catch (e) { return fb; }
    }
    function writeStore(key, val) {
      try { localStorage.setItem(key, JSON.stringify(val)); } catch (e) {}
    }
    function guestTokens() {
      var list = readStore(TK_KEY, []);
      return Array.isArray(list) ? list.filter(function (x) { return x && x.id && x.token; }) : [];
    }
    function tokensParam() {
      return guestTokens().map(function (x) { return x.id + ':' + x.token; }).join(',');
    }
    function unseenTickets() {
      var seen = readStore(SEEN_KEY, {});
      return tickets.filter(function (t) { return t && t.reply && String(t.replied_at || '') !== String(seen[t.id] || ''); });
    }
    function updateIndicators() {
      var has = unseenTickets().length > 0;
      if (replyNote) replyNote.hidden = !(has && !noteDismissed);
      if (fabDot) fabDot.hidden = !has;
      if (replyBanner) replyBanner.hidden = !has;
    }
    function markSeen() {
      var seen = readStore(SEEN_KEY, {});
      var changed = false;
      tickets.forEach(function (t) {
        if (t && t.reply && String(seen[t.id] || '') !== String(t.replied_at || '')) {
          seen[t.id] = String(t.replied_at || '');
          changed = true;
        }
      });
      if (changed) writeStore(SEEN_KEY, seen);
    }
    function el(tag, cls, text) {
      var n = document.createElement(tag);
      if (cls) n.className = cls;
      if (typeof text === 'string') n.textContent = text;
      return n;
    }
    function renderThread() {
      if (!threadEl) return;
      threadEl.innerHTML = '';
      if (!tickets.length) { threadEl.hidden = true; return; }
      threadEl.hidden = false;
      var list = tickets.slice().sort(function (a, b) { return (a.id || 0) - (b.id || 0); });
      list.forEach(function (t) {
        var meRow = el('div', 'support-msg support-msg--me');
        meRow.appendChild(el('div', 'support-bubble', String(t.body || '')));
        if (t.attachment_url) {
          var fLink = el('a', 'support-attach', 'پیوست: مشاهدهٔ فایل');
          fLink.href = t.attachment_url; fLink.target = '_blank'; fLink.rel = 'noopener';
          meRow.appendChild(fLink);
        }
        meRow.appendChild(el('div', 'support-msg-meta', 'شما · ' + (t.created_at_fa || '')));
        threadEl.appendChild(meRow);
        if (t.reply) {
          var adRow = el('div', 'support-msg support-msg--admin');
          adRow.appendChild(el('div', 'support-bubble', String(t.reply)));
          adRow.appendChild(el('div', 'support-msg-meta', 'پشتیبانی حنیف · ' + (t.replied_at_fa || '')));
          threadEl.appendChild(adRow);
        } else {
          var wait = el('div', 'support-msg support-msg--wait', 'هنوز جوابی نیومده؛ به محض پاسخ، همین‌جا نمایش داده می‌شود.');
          threadEl.appendChild(wait);
        }
      });
      var foot = el('div', 'support-thread-foot');
      var newBtn = el('button', 'btn btn--primary btn--sm support-thread-new', 'ارسال پیام تازه');
      newBtn.type = 'button';
      newBtn.addEventListener('click', showForm);
      foot.appendChild(newBtn);
      threadEl.appendChild(foot);
      threadEl.scrollTop = threadEl.scrollHeight;
    }
    function showForm(fresh) {
      if (done) done.hidden = true;
      if (threadEl) threadEl.hidden = true;
      if (form) {
        form.hidden = false;
        if (fresh !== false) { try { form.reset(); } catch (e) {} var _fn = document.getElementById('supportFileName'); if (_fn) _fn.textContent = ''; }
        var g = document.getElementById('supportGuest');
        var u = document.getElementById('supportUser');
        if (H.user) { if (g) g.hidden = true; if (u) u.hidden = false; }
        var first = form.querySelector('input:not([type=hidden]):not([hidden]), textarea');
        if (first) setTimeout(function () { try { first.focus(); } catch (e) {} }, 60);
      }
    }
    function loadThread() {
      var isGuest = !H.user;
      if (isGuest && !guestTokens().length) { tickets = []; updateIndicators(); return Promise.resolve(); }
      if (loading) return Promise.resolve();
      loading = true;
      var url = (H.base || '/') + 'support/thread?t=' + encodeURIComponent(isGuest ? tokensParam() : '');
      return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) {
          if (!j || !j.ok) return;
          tickets = Array.isArray(j.tickets) ? j.tickets : [];
          var open = panel && !panel.hidden;
          if (open && tickets.length) {
            renderThread();
            markSeen();
          }
          updateIndicators();
        })
        .catch(function () {})
        .finally(function () { loading = false; });
    }

    function showTeaser() {
      if (!teaser) return;
      try {
        if (sessionStorage.getItem('hanief_support_teaser_seen') === '1') return;
      } catch (e) {}
      setTimeout(function () { teaser.classList.add('is-on'); }, 1600);
    }
    function hideTeaser() {
      if (!teaser) return;
      teaser.classList.remove('is-on');
      try { sessionStorage.setItem('hanief_support_teaser_seen', '1'); } catch (e) {}
    }
    function openPanel() {
      hideTeaser();
      noteDismissed = false;
      if (panel) panel.hidden = false;
      if (fab) fab.setAttribute('aria-expanded', 'true');
      if (tickets.length) {
        if (done) done.hidden = true;
        if (form) form.hidden = true;
        renderThread();
        markSeen();
        updateIndicators();
      } else if (form && !form.hidden) {
        var first = form.querySelector('input:not([type=hidden]):not([hidden]), textarea');
        if (first) setTimeout(function () { try { first.focus(); } catch (e) {} }, 60);
      }
      loadThread();
    }
    function closePanel() {
      if (panel) panel.hidden = true;
      if (fab) fab.setAttribute('aria-expanded', 'false');
    }
    showTeaser();
    if (teaserX) teaserX.addEventListener('click', hideTeaser);
    if (fab) fab.addEventListener('click', function () {
      if (panel && panel.hidden) openPanel(); else closePanel();
    });
    if (closeBtn) closeBtn.addEventListener('click', closePanel);
    if (replyNoteBtn) replyNoteBtn.addEventListener('click', openPanel);
    if (replyNoteX) replyNoteX.addEventListener('click', function () {
      noteDismissed = true;
      if (replyNote) replyNote.hidden = true;
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closePanel();
    });
    if (again) again.addEventListener('click', function () { showForm(true); });
    var fileInput = document.getElementById('supportFile');
    var fileLabel = document.getElementById('supportFileName');
    if (fileInput) fileInput.addEventListener('change', function () {
      if (fileLabel) fileLabel.textContent = (fileInput.files && fileInput.files[0]) ? fileInput.files[0].name : '';
    });
    if (form) form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (err) { err.hidden = true; err.textContent = ''; }
      var fd = new FormData(form);
      var name = String(fd.get('name') || '').trim();
      var contact = String(fd.get('contact') || '').trim();
      var email = String(fd.get('email') || '').trim();
      var body = String(fd.get('body') || '').trim();
      var contactCheck = contact.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); }).replace(/[\s\-()]/g, '');
      if (!H.user && (!name || !contact || !body)) {
        if (err) { err.textContent = 'لطفاً نام، شمارهٔ تماس (اجباری) و پیامت را وارد کن.'; err.hidden = false; }
        return;
      }
      if (H.user && !body) {
        if (err) { err.textContent = 'پیامت را بنویس.'; err.hidden = false; }
        return;
      }
      if (contact && !/^(\+?98|0)?9\d{9}$/.test(contactCheck)) {
        if (err) { err.textContent = 'شمارهٔ تماس معتبر نیست (مثلاً ۰۹۱۲۱۲۳۴۵۶۷).'; err.hidden = false; }
        return;
      }
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        if (err) { err.textContent = 'ایمیل معتبر نیست یا خالی بگذار.'; err.hidden = false; }
        return;
      }
      var btn = form.querySelector('button[type=submit]');
      if (btn) btn.disabled = true;
      fetch((H.base || '/') + 'support', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
      }).then(function (r) {
        return r.text().then(function (txt) {
          var j = null;
          try { j = JSON.parse(txt); } catch (e2) {}
          return { ok: r.ok, status: r.status, json: j };
        });
      }).then(function (res) {
        if (res.json && res.json.ok === false) {
          if (err) { err.textContent = res.json.error || 'ارسال نشد.'; err.hidden = false; }
          return;
        }
        if (!res.ok && !res.json) throw new Error('http');
        var tk = res.json && res.json.ticket ? res.json.ticket : null;
        if (tk) {
          if (tk.token) {
            var list = guestTokens();
            list.push({ id: tk.id, token: tk.token });
            writeStore(TK_KEY, list);
          }
          tickets.push(tk);
        }
        form.hidden = true;
        if (done) done.hidden = false;
        try { form.reset(); } catch (e3) {}
        updateIndicators();
        toast('پیامت به پشتیبانی رسید', 'ok');
        setTimeout(loadThread, 600);
      }).catch(function () {
        if (err) { err.textContent = 'ارسال نشد، دوباره تلاش کن.'; err.hidden = false; }
      }).finally(function () {
        if (btn) btn.disabled = false;
      });
    });

    loadThread();
    setInterval(function () { if (!document.hidden) loadThread(); }, 12000);
  }

  /* ── پیش‌نمایش ۱۰ ثانیه‌ای ویدیوها ──
     Videos auto-play muted for the first 10 seconds (so sliders/carousels don't wait for
     the full clip). A click on an inline preview plays the complete video with sound and
     native controls. Thumbnail previews inside cards let the click open the viewer/detail. */
  var PREVIEW_SEC = 10;
  function upgradeVideo(v) {
    if (!v || v.dataset.vpReady === '1') return;
    var mode = v.dataset.videoMode || '';
    if (mode === 'full') { v.dataset.vpReady = '1'; return; }
    if (!mode) {
      if (v.hasAttribute('data-preview-sec')) {
        mode = v.closest('.mmedia, .mgrid') ? 'thumb' : 'inline';
      } else if (v.closest('.event-media, .ev-thumb, .frame')) {
        mode = 'inline';
      } else if (v.closest('.mcard-stack')) {
        mode = 'thumb';
      } else {
        v.dataset.vpReady = '1';
        return;
      }
    }
    v.dataset.vpReady = '1';
    v.dataset.videoMode = mode;
    if (mode === 'inline') {
      v.removeAttribute('controls');
      v.controls = false;
    }
    v.loop = false;
    v.muted = true;
    v.defaultMuted = true;
    v.playsInline = true;
    v.setAttribute('playsinline', '');
    v.setAttribute('muted', '');
    try { v.autoplay = true; } catch (e) {}
    var full = false;
    var badge = null;
    function tryPlay() { try { var pr = v.play(); if (pr && pr.catch) pr.catch(function () {}); } catch (e) {} }
    function addBadge() {
      if (badge) { badge.hidden = false; return; }
      var p = v.parentElement;
      if (!p) return;
      p.classList.add('vprev-host');
      badge = document.createElement('span');
      badge.className = 'vprev-badge' + (mode === 'thumb' ? ' vprev-badge--thumb' : '');
      var ic = document.createElement('i');
      badge.appendChild(ic);
      var tx = document.createElement('span');
      tx.textContent = mode === 'inline' ? '۱۰ ثانیهٔ اول · برای دیدن کامل کلیک کن' : '۱۰ ثانیهٔ اول';
      badge.appendChild(tx);
      p.appendChild(badge);
      if (mode === 'inline') {
        badge.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); goFull(); });
      }
    }
    function removeBadge() { if (badge) badge.hidden = true; }
    function pauseAt10() {
      // Pause right where the preview reached 10s; do NOT seek here, because seeking a
      // media file that isn't byte-range seekable resets currentTime to 0.
      try { v.pause(); } catch (e) {}
      v.classList.add('is-preview-paused');
      addBadge();
    }
    function goFull() {
      if (full) return;
      full = true;
      v.loop = false;
      v.muted = false;
      v.defaultMuted = false;
      v.removeAttribute('muted');
      v.controls = true;
      v.setAttribute('controls', '');
      v.classList.remove('is-preview-paused');
      v.classList.add('is-preview-full');
      removeBadge();
      try { v.currentTime = 0; } catch (e) {}
      tryPlay();
    }
    function applyLoop() {
      try { v.loop = isFinite(v.duration) && v.duration > 0 && v.duration <= PREVIEW_SEC + 0.05; } catch (e) {}
    }
    v.addEventListener('loadedmetadata', applyLoop);
    v.addEventListener('durationchange', applyLoop);
    v.addEventListener('timeupdate', function () {
      if (full || v.loop) return;
      if (v.currentTime >= PREVIEW_SEC) pauseAt10();
    });
    v.addEventListener('ended', function () {
      if (!full && !v.loop) addBadge();
    });
    v.addEventListener('play', function () {
      if (!full) { v.classList.remove('is-preview-paused'); removeBadge(); }
    });
    if (mode === 'inline') {
      v.addEventListener('click', function (e) {
        if (full) return;
        e.preventDefault();
        e.stopPropagation();
        goFull();
      });
    }
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (full) { io.disconnect(); return; }
          if (en.isIntersecting) {
            if (v.loop || v.currentTime < PREVIEW_SEC - 0.05) tryPlay();
          } else {
            try { v.pause(); } catch (e) {}
          }
        });
      }, { threshold: 0.12 });
      io.observe(v);
    } else {
      tryPlay();
    }
    if (v.readyState >= 1) { applyLoop(); tryPlay(); }
  }
  function upgradeVideos(root) {
    var scope = root && root.querySelectorAll ? root : document;
    if (scope.tagName === 'VIDEO') { upgradeVideo(scope); return; }
    var list = scope.querySelectorAll('video');
    for (var i = 0; i < list.length; i++) upgradeVideo(list[i]);
  }
  H.upgradeVideos = upgradeVideos;
  window.HANIEF = H;
  upgradeVideos(document);
  if ('MutationObserver' in window) {
    var vObserver = new MutationObserver(function (muts) {
      for (var i = 0; i < muts.length; i++) {
        var added = muts[i].addedNodes;
        for (var j = 0; j < added.length; j++) {
          var n = added[j];
          if (n.nodeType === 1 && (n.tagName === 'VIDEO' || (n.querySelector && n.querySelector('video')))) {
            upgradeVideos(n.tagName === 'VIDEO' ? n : n);
          }
        }
      }
    });
    vObserver.observe(document.body, { childList: true, subtree: true });
  }
})();
