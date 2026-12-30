/* Hanief – admin online class room: WebRTC mesh (camera / mic / screen share) + text chat. */
(function () {
  'use strict';
  var root = document.getElementById('classRoom');
  var cfgEl = document.getElementById('classCfg');
  if (!root || !cfgEl) { return; }
  var cfg;
  try { cfg = JSON.parse(cfgEl.textContent); } catch (e) { return; }
  var i18n = cfg.i18n || {};

  var grid = root.querySelector('[data-class-grid]');
  var selfTile = root.querySelector('[data-self-tile]');
  var selfVideo = root.querySelector('[data-self-video]');
  var statusEl = root.querySelector('[data-class-status]');
  var endedEl = root.querySelector('[data-class-ended]');
  var partBox = root.querySelector('[data-class-participants]');
  var countEl = root.querySelector('[data-class-count]');
  var chatBox = root.querySelector('[data-class-chat]');
  var chatForm = root.querySelector('[data-class-chat-form]');
  var chatInput = root.querySelector('[data-class-chat-input]');
  var btnEnable = root.querySelector('[data-class-enable]');
  var btnMic = root.querySelector('[data-class-mic]');
  var btnCam = root.querySelector('[data-class-cam]');
  var btnScreen = root.querySelector('[data-class-screen]');
  var btnLeave = root.querySelector('[data-class-leave]');
  var btnEnd = root.querySelector('[data-class-end]');

  var peerId = 'p' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36).slice(-4);
  var peers = {};          // peerId -> { info, pc, tile, video, stream }
  var pendingIce = {};     // peerId -> [candidate] (before pc exists)
  var localStream = new MediaStream();
  var camTrack = null, micTrack = null, screenTrack = null;
  var joined = false, ended = false, polling = false, lastMsgId = 0, pollTimer = null, mediaFlag = 0;
  var chatIds = {};
  var RTC_CFG = { iceServers: [{ urls: ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302'] }] };

  function setStatus(text) { if (statusEl) { statusEl.textContent = text || ''; } }

  function notify(msg, type) {
    if (window.haniefNotify) { window.haniefNotify(msg, type); return; }
    if (type === 'error') { setStatus(msg); }
    if (window.console) { console.log('[class]', msg); }
  }

  function post(action, data, extraQuery) {
    var fd = new FormData();
    fd.append('_csrf', cfg.csrf);
    fd.append('action', action);
    if (data) {
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    }
    var url = cfg.api + (extraQuery ? ('?' + extraQuery) : '');
    return fetch(url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'bad_response' }; });
    });
  }

  function get(action, query) {
    return fetch(cfg.api + '?action=' + action + '&' + query, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'bad_response' }; });
    });
  }

  /* ---------------- media helpers ---------------- */
  function outVideoTrack() { return screenTrack || camTrack; }
  function outAudioTrack() { return micTrack; }
  function hasLocalMedia() { return !!(camTrack || micTrack || screenTrack); }
  function updateMediaFlag() { mediaFlag = hasLocalMedia() ? 1 : 0; }

  function updateSelfPreview() {
    if (!selfVideo || !selfTile) { return; }
    if (screenTrack && screenTrack.readyState === 'live') {
      selfVideo.srcObject = new MediaStream([screenTrack]);
      selfVideo.setAttribute('data-active', '1');
      selfTile.classList.add('is-screen');
    } else if (camTrack) {
      var s = new MediaStream();
      s.addTrack(camTrack);
      if (micTrack) { s.addTrack(micTrack); }
      selfVideo.srcObject = s;
      if (camTrack.enabled) { selfVideo.setAttribute('data-active', '1'); }
      else { selfVideo.removeAttribute('data-active'); }
      selfTile.classList.remove('is-screen');
    } else {
      selfVideo.srcObject = null;
      selfVideo.removeAttribute('data-active');
      selfTile.classList.remove('is-screen');
    }
  }

  function updateButtons() {
    if (btnEnable) { btnEnable.hidden = !!(camTrack || micTrack || screenTrack); }
    if (btnMic) {
      btnMic.hidden = !micTrack;
      if (micTrack) { btnMic.classList.toggle('off', !micTrack.enabled); btnMic.classList.toggle('active', micTrack.enabled); }
    }
    if (btnCam) {
      btnCam.hidden = !camTrack;
      if (camTrack) { btnCam.classList.toggle('off', !camTrack.enabled); btnCam.classList.toggle('active', camTrack.enabled); }
    }
    // Screen sharing works independently of camera/mic, so never hide it behind the camera.
    if (btnScreen) { btnScreen.hidden = false; }
    refreshStatus();
  }

  function refreshStatus() {
    if (ended) { return; }
    var n = Object.keys(peers).length;
    if (!joined) { setStatus(i18n.connecting || ''); return; }
    if (n === 0) { setStatus(i18n.waiting || ''); return; }
    if (!screenTrack && !(camTrack && camTrack.enabled) && !(micTrack && micTrack.enabled)) {
      setStatus(i18n.mediaOff || '');
    } else {
      setStatus('');
    }
  }

  function setScreenButton(active) {
    if (!btnScreen) { return; }
    btnScreen.classList.toggle('screen-on', !!active);
    var span = btnScreen.querySelector('span');
    if (span) { span.textContent = active ? (i18n.stopScreen || '') : (i18n.shareScreen || ''); }
  }

  /* ---------------- peer connections ---------------- */
  function avatarUrlOf(info) { return (info && info.avatar) ? info.avatar : ''; }

  function makeTile(info) {
    var tile = document.createElement('div');
    tile.className = 'class-tile';
    tile.setAttribute('data-peer', info.peer);
    var video = document.createElement('video');
    video.autoplay = true;
    video.playsInline = true;
    tile.appendChild(video);
    var ph = document.createElement('div');
    ph.className = 'class-tile-ph';
    var av = document.createElement('span');
    av.className = 'avatar';
    var url = avatarUrlOf(info);
    if (url) {
      av.style.backgroundImage = "url('" + url.replace(/'/g, '%27') + "')";
    } else {
      av.textContent = (info.name || '?').trim().charAt(0) || '?';
    }
    var nm = document.createElement('span');
    nm.textContent = info.name || '';
    ph.appendChild(av);
    ph.appendChild(nm);
    tile.appendChild(ph);
    var label = document.createElement('span');
    label.className = 'class-tile-name';
    label.textContent = info.name || '';
    tile.appendChild(label);
    return tile;
  }

  function ensurePeer(info) {
    var pid = info.peer;
    var p = peers[pid];
    if (p) { p.info = info; return p; }
    var tile = makeTile(info);
    if (grid) { grid.appendChild(tile); }
    p = { info: info, pc: null, tile: tile, video: tile.querySelector('video'), stream: null };
    peers[pid] = p;
    renderParticipants();
    return p;
  }

  function removePeer(pid) {
    var p = peers[pid];
    if (!p) { return; }
    if (p.pc) {
      try { p.pc.onicecandidate = null; p.pc.onnegotiationneeded = null; p.pc.ontrack = null; p.pc.close(); } catch (e) {}
    }
    if (p.tile && p.tile.parentNode) { p.tile.parentNode.removeChild(p.tile); }
    delete peers[pid];
    delete pendingIce[pid];
    renderParticipants();
  }

  function syncSenders(pc) {
    if (!pc || pc.signalingState === 'closed') { return; }
    pc._senders = pc._senders || {};
    var want = { video: outVideoTrack(), audio: outAudioTrack() };
    Object.keys(want).forEach(function (kind) {
      var desired = want[kind];
      var sender = pc._senders[kind];
      try {
        if (desired && !sender) {
          sender = pc.addTrack(desired, localStream);
          pc._senders[kind] = sender;
        } else if (desired && sender) {
          if (sender.track !== desired) {
            sender.replaceTrack(desired);
            if (kind === 'video') { delete sender._forScreen; }
          }
        } else if (!desired && sender) {
          pc.removeTrack(sender);
          delete pc._senders[kind];
        }
      } catch (e) { /* ignore */ }
    });
  }

  function ensurePC(info, initiator) {
    var p = ensurePeer(info);
    if (p.pc) { return p; }
    var pc = new RTCPeerConnection(RTC_CFG);
    pc._senders = {};
    pc._makingOffer = false;
    pc._ignoreOffer = false;
    pc._pendingIce = [];

    pc.onicecandidate = function (ev) {
      if (ev.candidate) {
        sendSignal(info.peer, 'ice', ev.candidate.toJSON ? ev.candidate.toJSON() : ev.candidate);
      }
    };
    pc.onnegotiationneeded = function () {
      if (ended || pc.signalingState !== 'stable') { return; }
      (async function () {
        try {
          pc._makingOffer = true;
          await pc.setLocalDescription();
          if (pc.localDescription) {
            sendSignal(info.peer, pc.localDescription.type, { type: pc.localDescription.type, sdp: pc.localDescription.sdp });
          }
        } catch (e) { /* ignore */ } finally { pc._makingOffer = false; }
      })();
    };
    pc.ontrack = function (ev) {
      var st = ev.streams && ev.streams[0];
      if (st) { p.stream = st; }
      else {
        if (!p.stream) { p.stream = new MediaStream(); }
        p.stream.addTrack(ev.track);
      }
      if (p.video) {
        p.video.srcObject = p.stream;
        p.video.setAttribute('data-active', '1');
        var ph = p.tile ? p.tile.querySelector('.class-tile-ph') : null;
        if (ph) { ph.style.display = 'none'; }
        var play = p.video.play();
        if (play && play.catch) { play.catch(function () {}); }
      }
    };
    pc.onconnectionstatechange = function () {
      if (pc.connectionState === 'failed') {
        try { pc.restartIce(); } catch (e) {}
      }
    };
    p.pc = pc;
    if (initiator) { syncSenders(pc); }
    return p;
  }

  function flushIce(p) {
    if (!p || !p.pc) { return; }
    var q = pendingIce[p.info.peer] || [];
    pendingIce[p.info.peer] = [];
    q.forEach(function (c) {
      try { p.pc.addIceCandidate(c).catch(function () {}); } catch (e) {}
    });
  }

  function sendSignal(to, kind, payload) {
    if (ended) { return; }
    post('signal', { from: peerId, to: to, kind: kind, payload: JSON.stringify(payload) }).then(function (res) {
      if (res && res.ok === false && res.error === 'ended') { onEnded(); }
    }).catch(function () {});
  }

  async function handleSignal(sig) {
    if (ended || !sig || !sig.from || !sig.payload) { return; }
    var from = sig.from;
    var info = { peer: from, name: (peers[from] && peers[from].info.name) || '', avatar: (peers[from] && peers[from].info.avatar) || '' };
    if (sig.kind === 'ice') {
      var p0 = peers[from];
      if (!p0 || !p0.pc || !p0.pc.remoteDescription) {
        pendingIce[from] = pendingIce[from] || [];
        pendingIce[from].push(sig.payload);
        return;
      }
      try { await p0.pc.addIceCandidate(sig.payload); } catch (e) {}
      return;
    }
    if (sig.kind !== 'offer' && sig.kind !== 'answer') { return; }
    var p = ensurePC(info, false);
    var pc = p.pc;
    var desc = { type: sig.kind, sdp: sig.payload.sdp };
    var polite = peerId > from;
    var readyForOffer = !pc._makingOffer && (pc.signalingState === 'stable' || pc._ignoreOffer);
    var collision = desc.type === 'offer' && !readyForOffer;
    pc._ignoreOffer = !polite && collision;
    if (pc._ignoreOffer) { return; }
    try {
      if (collision) {
        await Promise.all([pc.setLocalDescription({ type: 'rollback' }), pc.setRemoteDescription(desc)]);
      } else {
        await pc.setRemoteDescription(desc);
      }
      if (desc.type === 'offer') {
        await pc.setLocalDescription();
        if (pc.localDescription) {
          sendSignal(from, 'answer', { type: 'answer', sdp: pc.localDescription.sdp });
        }
        flushIce(p);
        // Push our local tracks (if any) after answering; this triggers a renegotiation.
        syncSenders(pc);
        // Process candidates that were buffered before the offer arrived.
        var early = pendingIce[from] || [];
        pendingIce[from] = [];
        for (var i = 0; i < early.length; i++) {
          try { await pc.addIceCandidate(early[i]); } catch (e) {}
        }
      } else {
        flushIce(p);
      }
    } catch (e) { /* ignore negotiation errors, next poll renegotiates */ }
  }

  function applyPeerList(list) {
    var seen = {};
    (list || []).forEach(function (info) {
      if (!info || !info.peer || info.peer === peerId) { return; }
      seen[info.peer] = true;
      var existed = !!peers[info.peer];
      var p = ensurePeer(info);
      if (p.video) {
        var ph = p.tile ? p.tile.querySelector('.class-tile-ph') : null;
        if (p.video.getAttribute('data-active') && ph) { ph.style.display = 'none'; }
      }
      // If we already publish media, make sure a connection exists and carries our tracks.
      if (!p.pc && hasLocalMedia()) {
        var np = ensurePC(info, true);
        syncSenders(np.pc);
      }
    });
    Object.keys(peers).forEach(function (pid) {
      if (!seen[pid]) { removePeer(pid); }
    });
    refreshStatus();
  }

  /* ---------------- participants + chat ---------------- */
  function renderParticipants() {
    if (!partBox) { return; }
    partBox.innerHTML = '';
    var self = document.createElement('div');
    self.className = 'class-participant';
    var av = document.createElement('span');
    av.className = 'avatar';
    av.style.background = 'linear-gradient(135deg,#2563eb,#59a8ff)';
    av.textContent = (cfg.userName || '?').trim().charAt(0) || '?';
    var nm = document.createElement('span');
    nm.textContent = (cfg.userName || '') + ' (' + (i18n.you || '') + ')';
    var dot = document.createElement('span');
    dot.className = 'dot';
    self.appendChild(av);
    self.appendChild(nm);
    self.appendChild(dot);
    partBox.appendChild(self);
    Object.keys(peers).forEach(function (pid) {
      var info = peers[pid].info || {};
      var row = document.createElement('div');
      row.className = 'class-participant';
      var a = document.createElement('span');
      a.className = 'avatar';
      var url = avatarUrlOf(info);
      if (url) { a.style.backgroundImage = "url('" + url.replace(/'/g, '%27') + "')"; }
      else { a.textContent = (info.name || '?').trim().charAt(0) || '?'; }
      var n = document.createElement('span');
      n.textContent = info.name || '';
      var d = document.createElement('span');
      d.className = 'dot';
      row.appendChild(a);
      row.appendChild(n);
      row.appendChild(d);
      partBox.appendChild(row);
    });
    if (countEl) { countEl.textContent = String(Object.keys(peers).length + 1); }
  }

  function appendChat(m) {
    if (!m || chatIds[m.id]) { return; }
    chatIds[m.id] = true;
    if (chatBox) {
      var empty = chatBox.querySelector('[data-class-chat-empty]');
      if (empty) { empty.parentNode.removeChild(empty); }
      var row = document.createElement('div');
      row.className = 'class-chat-msg' + (parseInt(m.user_id, 10) === parseInt(cfg.userId, 10) ? ' mine' : '');
      var nm = document.createElement('span');
      nm.className = 'cc-name';
      nm.textContent = m.name || '';
      var body = document.createElement('span');
      body.textContent = m.body || '';
      var tm = document.createElement('span');
      tm.className = 'cc-time';
      tm.textContent = m.time || '';
      row.appendChild(nm);
      row.appendChild(body);
      row.appendChild(tm);
      chatBox.appendChild(row);
      chatBox.scrollTop = chatBox.scrollHeight;
    }
    if (m.id > lastMsgId) { lastMsgId = m.id; }
  }

  /* ---------------- polling ---------------- */
  function schedulePoll(ms) {
    clearTimeout(pollTimer);
    if (ended) { return; }
    pollTimer = setTimeout(pollOnce, ms || 1500);
  }

  async function pollOnce() {
    if (ended) { return; }
    if (polling) { schedulePoll(800); return; }
    if (document.hidden) { schedulePoll(1500); return; }
    polling = true;
    try {
      var res = await get('poll', 'peer=' + encodeURIComponent(peerId) + '&media=' + mediaFlag + '&after=' + lastMsgId);
      if (res && res.ok) {
        if (res.room && res.room.status !== 'open') { polling = false; onEnded(); return; }
        applyPeerList(res.peers || []);
        var sigs = res.signals || [];
        for (var i = 0; i < sigs.length; i++) {
          await handleSignal(sigs[i]);
        }
        (res.messages || []).forEach(appendChat);
      } else if (res && res.error === 'ended') {
        polling = false; onEnded(); return;
      }
    } catch (e) { /* network hiccup – retry */ }
    polling = false;
    schedulePoll(1500);
  }

  /* ---------------- media actions ---------------- */
  function syncAllSenders() {
    Object.keys(peers).forEach(function (pid) {
      var p = peers[pid];
      if (p.pc) { syncSenders(p.pc); }
    });
  }

  async function enableMedia() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      notify(i18n.mediaError || 'Media error', 'error');
      return;
    }
    var stream = null;
    // Prefer camera + microphone, but fall back to audio-only (or video-only) so a
    // missing/busy camera never blocks the microphone, and vice versa.
    var attempts = [
      { video: { width: { ideal: 1280 }, height: { ideal: 720 } }, audio: true },
      { audio: true },
      { video: { width: { ideal: 1280 }, height: { ideal: 720 } } }
    ];
    for (var i = 0; i < attempts.length && !stream; i++) {
      try { stream = await navigator.mediaDevices.getUserMedia(attempts[i]); } catch (e) { stream = null; }
    }
    if (!stream) {
      notify(i18n.mediaError || 'Media error', 'error');
      return;
    }
    stream.getVideoTracks().forEach(function (t) { if (!camTrack) { camTrack = t; localStream.addTrack(t); } else { try { t.stop(); } catch (e) {} } });
    stream.getAudioTracks().forEach(function (t) { if (!micTrack) { micTrack = t; localStream.addTrack(t); } else { try { t.stop(); } catch (e) {} } });
    updateMediaFlag();
    updateSelfPreview();
    updateButtons();
    // Create connections (as initiator) with every online peer.
    Object.keys(peers).forEach(function (pid) {
      var p = ensurePC(peers[pid].info, true);
      syncSenders(p.pc);
    });
  }

  function toggleMic() {
    if (!micTrack) { return; }
    micTrack.enabled = !micTrack.enabled;
    updateButtons();
  }

  function toggleCam() {
    if (!camTrack) { return; }
    camTrack.enabled = !camTrack.enabled;
    updateSelfPreview();
    updateButtons();
  }

  async function startScreen() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
      notify(i18n.screenUnsupported || 'Screen share is not supported', 'error');
      return;
    }
    try {
      var st = await navigator.mediaDevices.getDisplayMedia({ video: { frameRate: { ideal: 15 } }, audio: false });
      screenTrack = st.getVideoTracks()[0] || null;
    } catch (e) {
      return;
    }
    if (!screenTrack) { return; }
    screenTrack.addEventListener('ended', function () { stopScreen(); });
    // Replace (or add) the outgoing video track on every connection: screen > camera.
    // Existing senders use replaceTrack (no renegotiation needed); peers without a
    // video sender negotiate a new one via syncSenders.
    Object.keys(peers).forEach(function (pid) {
      var p = peers[pid];
      var np = ensurePC(p.info, true);
      syncSenders(np.pc);
    });
    updateMediaFlag();
    updateSelfPreview();
    updateButtons();
    setScreenButton(true);
  }

  function stopScreen() {
    if (!screenTrack) { return; }
    var st = screenTrack;
    screenTrack = null;
    // Fall back to the camera if present, otherwise remove the video sender.
    Object.keys(peers).forEach(function (pid) {
      var p = peers[pid];
      if (!p.pc) { return; }
      syncSenders(p.pc);
    });
    try { st.stop(); } catch (e) {}
    updateMediaFlag();
    updateSelfPreview();
    updateButtons();
    setScreenButton(false);
  }

  /* ---------------- lifecycle ---------------- */
  function teardown() {
    clearTimeout(pollTimer);
    Object.keys(peers).forEach(removePeer);
    [camTrack, micTrack, screenTrack].forEach(function (t) { if (t) { try { t.stop(); } catch (e) {} } });
    camTrack = micTrack = screenTrack = null;
    if (selfVideo) { selfVideo.srcObject = null; selfVideo.removeAttribute('data-active'); }
  }

  function onEnded() {
    if (ended) { return; }
    ended = true;
    teardown();
    if (endedEl) { endedEl.hidden = false; }
    var controls = root.querySelector('.class-controls');
    if (controls) { controls.style.display = 'none'; }
    setStatus('');
  }

  function leave() {
    if (ended) { return; }
    ended = true;
    clearTimeout(pollTimer);
    try {
      var fd = new FormData();
      fd.append('_csrf', cfg.csrf);
      fd.append('action', 'leave');
      fd.append('peer', peerId);
      if (navigator.sendBeacon) { navigator.sendBeacon(cfg.api, fd); }
    } catch (e) {}
    teardown();
    window.location.href = cfg.backUrl;
  }

  async function join() {
    try {
      var res = await post('join', { peer: peerId });
      if (!res || !res.ok) {
        if (res && res.error === 'ended') { onEnded(); return; }
        notify((res && res.error) || i18n.connError || 'Error', 'error');
        setTimeout(join, 2500);
        return;
      }
      joined = true;
      if (res.room && res.room.status !== 'open') { onEnded(); return; }
      applyPeerList(res.peers || []);
      (res.messages || []).forEach(appendChat);
      refreshStatus();
      schedulePoll(400);
    } catch (e) {
      setTimeout(join, 2500);
    }
  }

  /* ---------------- bindings ---------------- */
  if (btnEnable) { btnEnable.addEventListener('click', function () { enableMedia(); }); }
  if (btnMic) { btnMic.addEventListener('click', toggleMic); }
  if (btnCam) { btnCam.addEventListener('click', toggleCam); }
  if (btnScreen) { btnScreen.addEventListener('click', function () { if (screenTrack) { stopScreen(); } else { startScreen(); } }); }
  if (btnLeave) {
    btnLeave.addEventListener('click', function () {
      if (window.confirm(i18n.confirmLeave || '')) { leave(); }
      else { window.location.href = cfg.backUrl; }
    });
  }
  if (btnEnd) {
    btnEnd.addEventListener('click', function () {
      if (!window.confirm(i18n.confirmEnd || '')) { return; }
      post('end', {}).then(function (res) {
        if (res && res.ok) { onEnded(); setTimeout(function () { window.location.href = cfg.listUrl; }, 1400); }
        else { notify((res && res.error) || 'Error', 'error'); }
      }).catch(function () {});
    });
  }
  if (chatForm) {
    chatForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var body = chatInput ? chatInput.value.trim() : '';
      if (!body || ended) { return; }
      if (chatInput) { chatInput.value = ''; }
      post('chat', { body: body }).then(function (res) {
        if (res && res.ok && res.message) { appendChat(res.message); }
        else if (res && res.error === 'ended') { onEnded(); }
        else { notify((res && res.error) || 'Error', 'error'); }
      }).catch(function () {});
    });
  }

  window.addEventListener('beforeunload', function () {
    if (ended || !joined) { return; }
    try {
      var fd = new FormData();
      fd.append('_csrf', cfg.csrf);
      fd.append('action', 'leave');
      fd.append('peer', peerId);
      if (navigator.sendBeacon) { navigator.sendBeacon(cfg.api, fd); }
    } catch (e) {}
  });
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && !ended && joined) { schedulePoll(100); }
  });

  renderParticipants();
  updateButtons();
  join();
})();
