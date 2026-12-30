/* حنیف — نمایشگر لحظه‌ها، قاب ناچ خانه و پیش‌نمایش ۱۰ ثانیه‌ای ویدیو */
(function () {
  'use strict';
  var H = window.HANIEF || {};
  var data = window.HANIEF_MOMENTS || {};

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
    });
  }
  function ico(name) { return '<svg><use href="#' + esc(name) + '"/></svg>'; }
  function up(src) {
    if (!src) return '';
    if (H.upload) return H.upload(src);
    if (/^(https?:)?\/\//i.test(src)) return src;
    return String(src).replace(/^\/+/, '');
  }
  function isVideo(f) { return f && (f.type === 'video' || /\.(mp4|webm|m4v|mov)(\?|$)/i.test(String(f.src || ''))); }
  function badgeHtml() { return '<span class="vprev-badge"><i class="pulse"></i> پیش‌نمایش ۱۰ ثانیه</span>'; }
  function mediaHtml(f, extra) {
    var src = esc(up(f.src));
    var ex = extra || '';
    if (isVideo(f)) {
      return '<video src="' + src + '" ' + ex + ' playsinline muted autoplay loop preload="metadata" data-preview-sec="10" data-video-mode="inline"></video>' + badgeHtml();
    }
    return '<img src="' + src + '" alt="' + esc(f.title || '') + '" ' + ex + '>';
  }
  function stopMedia(root) {
    if (!root) return;
    root.querySelectorAll('video').forEach(function (v) { try { v.pause(); } catch (e) {} });
  }

  /* ── Preview click => full playback with sound (R10) ── */
  function enterFull(v) {
    if (!v) return;
    try {
      v.dataset.videoMode = 'full';
      v.loop = false;
      v.muted = false;
      v.controls = true;
      v.volume = 1;
      var wrap = v.parentElement;
      var badge = wrap ? wrap.querySelector('.vprev-badge') : null;
      if (badge) badge.hidden = true;
      v.currentTime = 0;
      var pr = v.play();
      if (pr && pr.catch) pr.catch(function () { try { v.muted = true; v.play().catch(function () {}); } catch (e) {} });
    } catch (e) {}
  }
  document.addEventListener('click', function (e) {
    var t = e.target;
    var v = t && t.closest ? t.closest('video[data-preview-sec]') : null;
    if (v && v.dataset.videoMode !== 'full') {
      e.preventDefault();
      e.stopPropagation();
      enterFull(v);
    }
  }, true);
  document.addEventListener('timeupdate', function (e) {
    var v = e.target;
    if (!v || v.tagName !== 'VIDEO') return;
    if (v.dataset.videoMode === 'inline' && v.dataset.previewSec === '10') {
      if (v.currentTime >= 10) {
        try { v.currentTime = 0; v.muted = true; } catch (err) {}
        var pr = v.play();
        if (pr && pr.catch) pr.catch(function () {});
      }
    }
  }, true);

  /* ── Hero notch crossfade (5s swap, 1s fade) ── */
  (function heroSlides() {
    var slides = Array.prototype.slice.call(document.querySelectorAll('[data-home-slides] .notch-slide'));
    if (slides.length < 2) return;
    var idx = 0;
    var capTitle = document.querySelector('[data-home-cap-title]');
    var capDate = document.querySelector('[data-home-cap-date]');
    var capLink = document.querySelector('[data-home-cap-link]');
    function activate(n) {
      slides[idx].classList.remove('is-active');
      stopMedia(slides[idx]);
      idx = n;
      slides[idx].classList.add('is-active');
      var el = slides[idx];
      if (capTitle) capTitle.textContent = el.getAttribute('data-title') || '';
      var d = el.getAttribute('data-date') || '';
      if (capDate) { capDate.textContent = d; capDate.hidden = !d; }
      if (capLink) capLink.setAttribute('href', el.getAttribute('data-link') || '#moments');
      var nv = el.querySelector('video[data-video-mode="inline"]');
      if (nv) { try { nv.currentTime = 0; nv.play().catch(function () {}); } catch (e) {} }
    }
    setInterval(function () {
      if (document.hidden) return;
      activate((idx + 1) % slides.length);
    }, 5000);
  })();

  /* ── Viewer ── */
  var viewer = document.getElementById('viewer');
  var vTitle = document.getElementById('viewerTitle');
  var vDesc = document.getElementById('viewerDesc');
  var vIco = document.getElementById('viewerIco');
  var vBody = document.getElementById('viewerBody');
  var vBack = document.getElementById('viewerBack');

  function emptyState(icon, title) {
    return '<div class="mempty"><span class="ico3d">' + ico(icon || 'i-star8') + '</span>'
      + '<b>فعلاً چیزی نیست که ببینید</b>'
      + '<p>هنوز قابی برای «' + esc(title || 'این دسته') + '» ثبت نشده است. به‌محض اینکه ادمین عکس یا فیلم جدیدی اضافه کند، اینجا نمایش داده می‌شود.</p></div>';
  }
  function openViewer() {
    if (!viewer) return;
    viewer.hidden = false;
    document.body.style.overflow = 'hidden';
  }
  function closeViewer() {
    if (!viewer) return;
    stopMedia(viewer);
    viewer.hidden = true;
    document.body.style.overflow = '';
  }
  function setBack(show, fn) {
    if (!vBack) return;
    vBack.hidden = !show;
    vBack.onclick = show ? fn : null;
  }

  function showCerList() {
    var cat = data.ceremonies;
    if (!cat || !vBody) return;
    vTitle.textContent = 'مراسم‌های حنیف';
    vDesc.textContent = cat.desc || '';
    if (vIco) vIco.innerHTML = ico(cat.icon || 'i-trophy');
    setBack(false, null);
    var list = cat.ceremonies || [];
    if (!list.length) {
      vBody.innerHTML = emptyState(cat.icon, 'مراسم‌ها');
      openViewer();
      return;
    }
    var rows = '';
    list.forEach(function (ce, i) {
      var cover = ce.cover;
      var thumb = cover && cover.src
        ? (cover.type === 'video'
            ? '<video src="' + esc(up(cover.src)) + '" muted playsinline preload="metadata"></video>'
            : '<img src="' + esc(up(cover.src)) + '" alt="" loading="lazy">')
        : '<img src="' + esc(up((H.base || '') + 'assets/img/placeholder-frame.svg')) + '" alt="">';
      var done = ce.status !== 'open';
      rows += '<button class="cer-item" type="button" data-cer="' + i + '">'
        + '<span class="cer-thumb">' + thumb + '</span>'
        + '<div class="cer-text"><b>' + esc(ce.title) + '</b>'
        + '<span class="cer-meta"><span>' + ico('i-clock') + esc(ce.when || '') + '</span>'
        + '<span>' + ico('i-star8') + esc((ce.frames ? ce.frames.length : 0) + ' قاب') + '</span></span></div>'
        + '<span class="cer-status' + (done ? ' cer-status--done' : '') + '">' + (done ? 'برگزار شد' : 'در حال ثبت‌نام') + '</span>'
        + '<span class="cer-go">' + ico('i-arrow') + '</span></button>';
    });
    vBody.innerHTML = '<div class="cer-list">' + rows + '</div>';
    vBody.querySelectorAll('[data-cer]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        btn.classList.add('cer-item--open');
        var ce = list[+btn.getAttribute('data-cer')];
        openCerGallery(ce);
      });
    });
    openViewer();
  }

  function openCerGallery(ce) {
    var cat = data.ceremonies || {};
    openGallery({
      title: ce.title,
      icon: cat.icon || 'i-trophy',
      frames: ce.frames || [],
      desc: ce.desc || '',
      when: ce.when || '',
      backKey: 'ceremonies',
      ctx: {kind: 'cer', id: ce.id, title: ce.title, status: ce.status, when: ce.when}
    });
  }

  function openGallery(g) {
    if (!vBody) return;
    vTitle.textContent = g.title || 'لحظه‌ها';
    vDesc.textContent = g.desc || '';
    if (vIco) vIco.innerHTML = ico(g.icon || 'i-star8');
    if (g.backKey === 'ceremonies') {
      setBack(true, function () { showCerList(); });
    } else {
      setBack(false, null);
    }
    var list = (g.frames || []).filter(function (f) { return f && f.src; });
    if (!list.length) {
      vBody.innerHTML = emptyState(g.icon, g.title);
      openViewer();
      return;
    }
    var sizes = ['mmedia--big', '', 'mmedia--wide', '', 'mmedia--tall', ''];
    var grid = '<div class="mgrid">';
    list.forEach(function (f, i) {
      var vid = isVideo(f);
      var kindBadge = vid ? 'فیلم' : (f.type === 'gif' ? 'گیف' : 'عکس');
      grid += '<button class="mmedia ' + sizes[i % sizes.length] + '" type="button" data-frame="' + i + '">'
        + mediaHtml(f, 'loading="lazy"')
        + (vid ? '<span class="mmedia-play">' + ico('i-send') + '</span>' : '')
        + '<span class="mmedia-badge">' + kindBadge + '</span>'
        + '<span class="mmedia-meta"><b>' + esc(f.title || g.title || '') + '</b><small>' + ico('i-clock') + esc(f.when || g.when || 'قاب یادگاری') + '</small></span>'
        + '</button>';
    });
    grid += '</div>';
    vBody.innerHTML = grid;
    vBody.querySelectorAll('[data-frame]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        if (e.target && e.target.closest && e.target.closest('video')) return;
        var f = list[+btn.getAttribute('data-frame')];
        showDetail(f, g, list);
      });
    });
    openViewer();
  }

  function showDetail(f, g) {
    vTitle.textContent = f.title || g.title || 'قاب لحظه';
    vDesc.textContent = f.desc || g.desc || '';
    if (vIco) vIco.innerHTML = ico(g.icon || 'i-star8');
    setBack(true, function () { openGallery(g); });
    var actions = '<button type="button" class="btn btn--soft" id="mdetailBack">بازگشت به قاب‌ها</button>';
    if (g.ctx && g.ctx.kind === 'cer') {
      if (g.ctx.status === 'open') {
        actions += '<a class="btn btn--primary" href="' + esc((H.base || '/') + 'tournaments/' + g.ctx.id) + '">ثبت‌نام در مراسم</a>';
      }
      actions += '<button type="button" class="btn btn--outline" id="mdetailCerList">دیدن همهٔ مراسم‌ها</button>';
    }
    vBody.innerHTML = '<div class="mdetail"><div class="mdetail-media' + (isVideo(f) ? ' mdetail-media--video' : '') + '">'
      + mediaHtml(f, '')
      + '</div><div class="mdetail-info">'
      + (f.when || g.when ? '<span class="mdetail-date">' + ico('i-clock') + esc(f.when || g.when) + '</span>' : '')
      + '<h4>' + esc(f.title || g.title || '') + '</h4>'
      + ((f.desc || g.desc) ? '<p>' + esc(f.desc || g.desc) + '</p>' : '')
      + '<div class="mdetail-actions">' + actions + '</div></div></div>';
    var b = document.getElementById('mdetailBack');
    if (b) b.addEventListener('click', function () { openGallery(g); });
    var cl = document.getElementById('mdetailCerList');
    if (cl) cl.addEventListener('click', function () { showCerList(); });
    openViewer();
  }

  function showCategory(key) {
    var cat = data[key];
    if (!cat || !vBody) return;
    if (key === 'ceremonies') {
      showCerList();
      return;
    }
    openGallery({
      title: cat.title,
      icon: cat.icon,
      frames: cat.frames || [],
      desc: cat.desc || '',
      when: '',
      backKey: key,
      ctx: null
    });
  }

  document.querySelectorAll('[data-cat]').forEach(function (btn) {
    btn.addEventListener('click', function () { showCategory(btn.getAttribute('data-cat')); });
  });
  if (viewer) {
    viewer.querySelectorAll('[data-close]').forEach(function (el) {
      el.addEventListener('click', closeViewer);
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && viewer && !viewer.hidden) closeViewer();
  });
})();
