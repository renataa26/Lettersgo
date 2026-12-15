/* preview.js - pratinjau iPhone: bingkai ponsel + tampilan tiap media sosial, Notes, dan kartu tokoh.
   Semua tampilan dibuat dari data AU aktif (NT.col / NT.get) dan keadaan layar (NT.view). */
window.NT = window.NT || {};
(function () {
  var NT = window.NT, esc = NT.esc, icon = NT.icon;

  /* ---------- konfigurasi bersama (dipakai juga oleh editor) ---------- */
  NT.PLAT = {
    wa: { name: 'WhatsApp', emoji: '💬', desc: 'Chat, status, saluran, telepon' },
    ig: { name: 'Instagram', emoji: '📷', desc: 'Unggahan, DM, profil, Notes' },
    tt: { name: 'TikTok', emoji: '🎵', desc: 'Video, story, chat, profil' },
    x: { name: 'X / Twitter', emoji: '✖️', desc: 'Postingan dan profil' },
    fb: { name: 'Facebook', emoji: '👥', desc: 'Postingan dan profil' },
    dc: { name: 'Discord', emoji: '🎮', desc: 'Server, kanal, profil' }
  };
  NT.TABS = {
    wa: [{ id: 'chat', label: 'Chat', icon: 'chat' }, { id: 'status', label: 'Status', icon: 'ring' }, { id: 'channel', label: 'Saluran', icon: 'hash' }, { id: 'calls', label: 'Telepon', icon: 'phone' }, { id: 'wallpaper', label: 'Wallpaper', icon: 'image' }],
    ig: [{ id: 'home', label: 'Beranda', icon: 'home' }, { id: 'dm', label: 'DM', icon: 'send' }, { id: 'live', label: 'Live', icon: 'video' }, { id: 'notes', label: 'Notes', icon: 'music' }, { id: 'profile', label: 'Profil', icon: 'user' }],
    tt: [{ id: 'home', label: 'Video', icon: 'play' }, { id: 'story', label: 'Story', icon: 'ring' }, { id: 'chat', label: 'Chat', icon: 'chat' }, { id: 'profile', label: 'Profil', icon: 'user' }],
    x: [{ id: 'home', label: 'Beranda', icon: 'home' }, { id: 'profile', label: 'Profil', icon: 'user' }],
    fb: [{ id: 'home', label: 'Beranda', icon: 'home' }, { id: 'profile', label: 'Profil', icon: 'user' }],
    dc: [{ id: 'home', label: 'Server', icon: 'hash' }, { id: 'profile', label: 'Profil', icon: 'user' }]
  };
  NT.DEFAULT_TAB = { wa: 'chat', ig: 'home', tt: 'home', x: 'home', fb: 'home', dc: 'home' };
  NT.TEMPLATES = [['narasi', 'Narasi pendek'], ['pov', 'Sudut pandang tokoh'], ['pembuka', 'Pembuka adegan'], ['percakapan', 'Percakapan'], ['monolog', 'Monolog batin'], ['waktu', 'Catatan waktu & tempat']];
  NT.PATTERNS = [['dots', 'Titik'], ['stripes', 'Garis miring'], ['grid', 'Kotak'], ['waves', 'Gelombang'], ['hearts', 'Hati']];
  NT.sim = { call: null, live: false, timer: null };

  /* ---------- pembantu ---------- */
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  var MONL = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  function pd(d) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d || ''); return m ? { y: +m[1], m: +m[2] - 1, d: +m[3] } : null; }
  NT.fmtDate = function (d) { var p = pd(d); return p ? p.d + ' ' + MON[p.m] + ' ' + p.y : ''; };
  function fmtLong(d) { var p = pd(d); return p ? p.d + ' ' + MONL[p.m] + ' ' + p.y : 'Tanpa tanggal'; }
  NT.fmtCount = function (n) {
    n = Number(n) || 0; var s;
    if (n >= 1e6) s = (n / 1e6).toFixed(n >= 1e7 ? 0 : 1) + 'jt';
    else if (n >= 1e3) s = (n / 1e3).toFixed(n >= 1e4 ? 0 : 1) + 'rb';
    else return String(n);
    return s.replace('.', ',').replace(',0', '');
  };
  var fmtCount = NT.fmtCount;
  var V = function () { return NT.view; };
  function ch(id) { return NT.get('characters', id) || { id: 'x', name: 'Tokoh terhapus', username: 'terhapus', bio: '', rel: {} }; }
  var PAL = ['#f6c1d1', '#f9d5b8', '#ecd0b8', '#e3c3d0', '#f3cdc6', '#e6c9e0', '#d9c7bd'];
  function hc(s) { var h = 0; s = String(s); for (var i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) | 0; return PAL[Math.abs(h) % PAL.length]; }
  function avatar(c, s) {
    s = s || 40; if (NT.inPhone && s < 100) s = Math.round(s * (NT.display().avatarScale || 100) / 100);
    var st = 'width:' + s + 'px;height:' + s + 'px;font-size:' + Math.round(s * 0.42) + 'px';
    if (c.avatar) return '<span class="av" style="' + st + '"><img src="' + esc(c.avatar) + '" alt=""></span>';
    return '<span class="av init" style="' + st + ';background:' + hc(c.id || c.name) + '">' + esc((c.name || '?').trim().charAt(0).toUpperCase()) + '</span>';
  }
  NT.avatar = avatar;
  function cmtN(p) { return NT.col('comments').filter(function (c) { return c.postId === p.id; }).length + (Number(p.extraComments) || 0); }
  function isLight(hex) { var m = /^#?([0-9a-f]{6})$/i.exec(hex || ''); if (!m) return true; var n = parseInt(m[1], 16); return (0.299 * (n >> 16) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) > 150; }
  function mini(t) { return '<div class="empty-mini">' + t + '</div>'; }

  /* wallpaper -> CSS */
  var HEART = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="46" height="46"><text x="8" y="34" font-size="22" fill="#e2859f" fill-opacity="0.38">♥</text></svg>');
  var PATS = {
    dots: function (c) { return 'background-color:' + c + ';background-image:radial-gradient(rgba(74,47,39,.15) 1.6px,transparent 1.7px);background-size:18px 18px'; },
    stripes: function (c) { return 'background-color:' + c + ';background-image:repeating-linear-gradient(45deg,rgba(74,47,39,.07) 0 8px,transparent 8px 18px)'; },
    grid: function (c) { return 'background-color:' + c + ';background-image:linear-gradient(rgba(74,47,39,.08) 1px,transparent 1px),linear-gradient(90deg,rgba(74,47,39,.08) 1px,transparent 1px);background-size:22px 22px'; },
    waves: function (c) { return 'background-color:' + c + ';background-image:radial-gradient(circle at 100% 50%,transparent 20%,rgba(74,47,39,.08) 21%,rgba(74,47,39,.08) 34%,transparent 35%),radial-gradient(circle at 0% 50%,transparent 20%,rgba(74,47,39,.08) 21%,rgba(74,47,39,.08) 34%,transparent 35%);background-size:40px 40px'; },
    hearts: function (c) { return 'background-color:' + c + ";background-image:url('" + HEART + "');background-size:46px 46px"; }
  };
  // Lapisan (overlay) dibuat dengan bayangan dalam supaya bekerja di atas warna, pola, maupun foto
  function overlayCss(wp) {
    if (!wp || !wp.overlay || wp.overlay === 'none' || !Number(wp.overlayAmt)) return '';
    var a = Math.min(0.85, Number(wp.overlayAmt) / 100).toFixed(2), c = wp.overlay === 'dark' ? '24,12,9' : '255,255,255';
    return ';box-shadow:inset 0 0 0 3000px rgba(' + c + ',' + a + ')';
  }
  NT.wpCss = function (wp) {
    if (!wp) return 'background:var(--p-chat)';
    var base;
    if (wp.type === 'image' && wp.image) base = "background:#fff7f9 url('" + wp.image + "') center/cover no-repeat";
    else if (wp.type === 'pattern') base = (PATS[wp.pattern] || PATS.dots)(wp.color || '#fff5f8');
    else base = 'background:' + (wp.color || '#fff7f9');
    return base + overlayCss(wp);
  };

  /* chat */
  NT.chatName = function (c) {
    if (c.title) return c.title;
    var m = c.memberIds || [], viewer = c.viewerId || m[0];
    var others = m.filter(function (i) { return i !== viewer; });
    return others.length ? others.map(function (i) { return ch(i).name; }).join(', ') : 'Chat baru';
  };
  function lastMsg(c) {
    var ms = NT.col('messages').filter(function (m) { return m.chatId === c.id; }), m = ms[ms.length - 1];
    if (!m) return { text: 'Belum ada pesan', time: '', stamp: '' };
    var t = m.style === 'dihapus' ? '🚫 Pesan dihapus' : (m.text || (m.image ? '📷 Foto' : ''));
    return { text: t, time: m.time || '', stamp: (m.date || '') + (m.time || '') };
  }
  NT.filteredChats = function (platform) {
    var v = V(), q = (v.q || '').toLowerCase();
    var list = NT.col('chats').filter(function (c) { return c.platform === platform; });
    if (q) list = list.filter(function (c) {
      return NT.chatName(c).toLowerCase().indexOf(q) >= 0 || NT.col('messages').some(function (m) { return m.chatId === c.id && (m.text || '').toLowerCase().indexOf(q) >= 0; });
    });
    if (v.sort === 'name') list = list.slice().sort(function (a, b) { return NT.chatName(a).localeCompare(NT.chatName(b)); });
    else if (v.sort === 'recent') list = list.slice().sort(function (a, b) { return lastMsg(b).stamp < lastMsg(a).stamp ? -1 : 1; });
    return list;
  };
  NT.filteredPosts = function (pf) {
    var v = V(), q = (v.q || '').toLowerCase();
    return NT.col('posts').filter(function (p) {
      if (p.platform !== pf) return false;
      if (v.owner && p.ownerId !== v.owner) return false;
      var o = ch(p.ownerId);
      if (q && (p.text || '').toLowerCase().indexOf(q) < 0 && o.name.toLowerCase().indexOf(q) < 0 && o.username.toLowerCase().indexOf(q) < 0) return false;
      return true;
    });
  };

  /* ---------- bingkai ponsel ---------- */
  var ACCENTS = { pink: ['#e2859f', '#f4a8bd'], coklat: ['#8a5a44', '#c9a38d'], lavender: ['#8b6fcf', '#cbb8ee'], mint: ['#3f9d73', '#bfe3cf'], biru: ['#4a8fd1', '#bcd6f1'] };
  NT.ACCENTS = ACCENTS;
  NT.resolveTheme = function (t) { if (t === 'auto') return NT.appTheme() === 'dark' ? 'dark' : 'light'; return t === 'dark' ? 'dark' : 'light'; };
  function batterySvg(pct) {
    var w = Math.max(1, Math.round(17 * pct / 100)), low = pct <= 20;
    return '<svg width="26" height="12" viewBox="0 0 26 12" fill="currentColor" aria-label="Baterai ' + pct + ' persen"><rect x="0.5" y="0.5" width="21" height="11" rx="3.5" fill="none" stroke="currentColor" opacity=".5"/><rect x="2" y="2" width="' + w + '" height="8" rx="2" fill="' + (low ? '#e0504e' : 'currentColor') + '"/><rect x="23" y="4" width="2" height="4" rx="1" opacity=".5"/></svg>';
  }
  function statusbar(d) {
    var au = NT.au(), clock = (au && au.settings && au.settings.clock) || '09:41';
    if (d.statusbar === 'sembunyi') return '<div class="statusbar"></div>';
    var full = d.statusbar !== 'minimal';
    return '<div class="statusbar"><span class="sb-time">' + esc(clock) + '</span><span class="sb-ic">' +
      (full ? '<svg width="18" height="12" viewBox="0 0 18 12" fill="currentColor" aria-label="Sinyal"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5" width="3" height="7" rx="1"/><rect x="10" y="2" width="3" height="10" rx="1" opacity=".35"/><rect x="15" y="0" width="3" height="12" rx="1" opacity=".35"/></svg>' +
        '<svg width="16" height="12" viewBox="0 0 16 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-label="Wi-Fi"><path d="M1.5 4.2a9.5 9.5 0 0 1 13 0"/><path d="M4 7a6 6 0 0 1 8 0"/><circle cx="8" cy="10" r="1" fill="currentColor" stroke="none"/></svg>' : '') + batterySvg(d.battery) + '</span></div>';
  }
  function shell(spec) {
    var d = NT.display(), theme = NT.resolveTheme(spec.theme || d.theme), ac = ACCENTS[d.accent] || ACCENTS.pink;
    var r = d.avatarShape === 'kotak' ? '8px' : d.avatarShape === 'membulat' ? '30%' : '50%';
    var style = '--p-ac:' + ac[0] + ';--p-ac-soft:' + ac[1] + ';--av-r:' + r + ';--fs:' + (d.textScale / 100);
    return '<div class="phone-wrap"><div class="phone"><span class="cam ' + (d.camera === 'island' ? 'island' : 'notch') + '"></span><div class="screen theme-' + theme + ' ' + (spec.ink ? 'ink-' + spec.ink : '') + ' ' + (spec.cls || '') + (NT.sim.call ? ' calling' : '') + '" style="' + style + '" data-pf="' + (spec.pf || '') + '">' + statusbar(d) + spec.html + callOverlay() + '<button type="button" class="homebar" data-act="p:home" aria-label="Kembali ke layar utama ponsel"></button></div></div></div>';
  }
  function app(pf, o) {
    return '<div class="app app-' + pf + ' ' + (o.cls || '') + '">' + (o.head || '') + '<div class="app-body ' + (o.bodyCls || '') + '"' + (o.bodyStyle ? ' style="' + esc(o.bodyStyle) + '"' : '') + '>' + o.body + '</div>' + (o.nav || '') + (o.overlay || '') + '</div>';
  }
  function nav(pf, cur) {
    return '<nav class="app-nav">' + NT.TABS[pf].filter(function (t) { return t.id !== 'wallpaper'; }).map(function (t) {
      return '<button type="button" class="nav-it ' + (t.id === cur ? 'on' : '') + '" data-act="p:tab" data-tab="' + t.id + '" aria-label="' + t.label + '">' + icon(t.icon, 22) + '<span>' + t.label + '</span></button>';
    }).join('') + '</nav>';
  }
  function head(title, o) {
    o = o || {};
    return '<header class="app-head">' + (o.back ? '<button type="button" class="ibtn" data-act="p:back" aria-label="Kembali">' + icon('left', 22) + '</button>' : '') + '<b class="ttl ' + (o.cls || '') + '">' + title + '</b>' + (o.right || '') + '</header>';
  }
  function search(ph) { return '<label class="psearch">' + icon('search', 14) + '<input type="search" data-input="q" data-keep="q-p" value="' + esc(V().q) + '" placeholder="' + esc(ph) + '" aria-label="' + esc(ph) + '"></label>'; }
  function emptyApp(pf, text, extra) { return { pf: pf, html: app(pf, { head: head(NT.PLAT[pf] ? NT.PLAT[pf].name : 'needtalk'), body: mini(text), nav: extra || '' }) }; }
  function firstChar() { return NT.col('characters')[0] || null; }

  /* ---------- panggilan simulasi ---------- */
  function fmtT(t) { return String(Math.floor(t / 60)).padStart(2, '0') + ':' + String(t % 60).padStart(2, '0'); }
  function callOverlay() {
    var s = NT.sim.call; if (!s) return '';
    var c = ch(s.charId), rec = s.callId ? NT.get('calls', s.callId) : null, timer = (rec && rec.timerText) || '00:42';
    var end = '<button type="button" class="cb end" data-act="p:callend" aria-label="Akhiri panggilan">' + icon('phone', 26) + '</button>';
    if (s.kind === 'video') {
      var bg = (rec && rec.bgImage) || c.avatar, bgs = bg ? 'background:#111 url(\'' + bg + '\') center/cover no-repeat' : 'background:linear-gradient(160deg,' + hc(c.id) + ',#3a2620)';
      var self = rec && rec.selfImage ? '<img src="' + esc(rec.selfImage) + '" alt="Tampilan kamu">' : '<span>🙂</span>';
      return '<div class="overlay callv" style="' + esc(bgs) + '"><div class="cv-shade"></div><div class="cv-top"><span class="cv-who"><b>' + esc(c.name) + '</b><small>' + esc(timer) + '</small></span><span class="cv-r">' + waCirc('userplus', 'glass', '', 'Tambah orang') + waCirc('chat', 'glass', 'p:callend', 'Kembali ke chat') + '</span></div>' +
        '<div class="cv-self">' + self + '</div><div class="cv-bar"><span class="cb" aria-hidden="true">' + icon('more', 22) + '</span><span class="cb" aria-hidden="true">' + icon('video', 22) + '</span><span class="cb white" aria-hidden="true">' + icon('volume', 22) + '</span><span class="cb" aria-hidden="true">' + icon('micoff', 22) + '</span>' + end + '</div></div>';
    }
    var btn = function (ic, lbl, cls) { return '<span class="ca-b ' + (cls || '') + '"><i>' + icon(ic, 26) + '</i><small>' + lbl + '</small></span>'; };
    return '<div class="overlay calla"><div class="ca-top"><b>' + esc(c.name) + '</b><small>WhatsApp Audio</small></div><div class="ca-time"><span>' + esc(timer) + '</span>' + (rec && rec.emoji ? '<em>' + esc(rec.emoji) + '</em>' : '<em>💗</em>') + '</div>' +
      '<div class="ca-grid">' + btn('volume', 'speaker') + btn('video', 'video') + btn('micoff', 'bisukan') + btn('more', 'lainnya') + '<span class="ca-b"><button type="button" class="cb end" data-act="p:callend" aria-label="Akhiri panggilan">' + icon('phone', 26) + '</button><small>akhiri</small></span>' + btn('keypad', 'keypad') + '</div></div>';
  }

  /* ---------- gelembung chat ---------- */
  function bubbles(chat, pf) {
    var v = V(), msgs = NT.col('messages').filter(function (m) { return m.chatId === chat.id; });
    var members = chat.memberIds || [], viewer = chat.viewerId || members[0], group = members.length > 2;
    if (!msgs.length) return mini('Belum ada pesan di sini.<br>Tambahkan pesan dari editor.');
    var last = null, out = '';
    msgs.forEach(function (m) {
      if (m.date !== last) { last = m.date; out += '<div class="dsep"><span>' + esc(fmtLong(m.date)) + '</span></div>'; }
      var hl = v.msg === m.id ? ' hl' : '';
      if (m.style === 'sistem') { out += '<div class="sysmsg' + hl + '">' + esc(m.text) + '</div>'; return; }
      var mine = m.senderId === viewer, s = ch(m.senderId), body;
      if (m.style === 'dihapus') body = '<i class="deleted">🚫 Pesan ini telah dihapus</i>';
      else body = (m.image ? '<img class="bimg" src="' + esc(m.image) + '" alt="Foto dalam pesan">' : '') + (m.text ? '<span class="btxt">' + NT.nl2br(m.text) + '</span>' : '');
      var tick = (mine && pf === 'wa' && m.style !== 'dihapus') ? '<span class="tick ' + (m.status === 'read' ? 'rd' : '') + '">' + (m.status === 'sent' ? '✓' : '✓✓') + '</span>' : '';
      out += '<div class="brow ' + (mine ? 'me' : 'them') + hl + '">' + ((!mine && group) ? avatar(s, 24) : '') + '<div class="bub' + (m.style === 'penting' ? ' imp' : '') + '">' + ((group && !mine) ? '<b class="who">' + esc(s.name) + '</b>' : '') + body + '<span class="meta">' + esc(m.time || '') + tick + '</span></div></div>';
    });
    return out;
  }
  function chatScreen(chat, pf, opts) {
    opts = opts || {};
    var members = chat.memberIds || [], viewer = chat.viewerId || members[0];
    var others = members.filter(function (i) { return i !== viewer; }), peer = ch(others[0] || viewer), group = members.length > 2 || !!chat.title;
    var wp = opts.wp || NT.get('wallpapers', chat.wallpaperId), name = NT.chatName(chat);
    var calls = (pf === 'wa' || pf === 'ig') ? '<button type="button" class="ibtn" data-act="p:call" data-id="' + peer.id + '" data-kind="video" aria-label="Video call dengan ' + esc(peer.name) + '">' + icon('video', 20) + '</button><button type="button" class="ibtn" data-act="p:call" data-id="' + peer.id + '" data-kind="voice" aria-label="Telepon ' + esc(peer.name) + '">' + icon('phone', 19) + '</button>' : '';
    var h = '<header class="app-head chat-head"><button type="button" class="ibtn" data-act="p:back" aria-label="Kembali ke daftar chat">' + icon('left', 22) + '</button>' + (group ? avatar({ id: chat.id, name: name }, 34) : avatar(peer, 34)) +
      '<div class="hd-t ' + (chat.typing ? 'typing' : '') + '"><b>' + esc(name) + '</b><small>' + (chat.typing && !group ? 'sedang mengetik…' : group ? members.length + ' anggota' : (pf === 'wa' ? 'online' : 'aktif sekarang')) + '</small></div>' + calls + '</header>';
    var comp = '<div class="composer" aria-hidden="true"><span class="ci">' + icon('plus', 20) + '</span><span class="cin">Ketik pesan…</span><span class="ci">' + icon('mic', 20) + '</span></div>';
    return { pf: pf, stick: true, theme: chat.theme || '', html: app(pf, { head: h, bodyCls: 'chat-body', bodyStyle: NT.wpCss(wp), body: bubbles(chat, pf), nav: comp }) };
  }
  function chatRow(c) {
    var v = V(), last = lastMsg(c), members = c.memberIds || [], viewer = c.viewerId || members[0];
    var peer = ch(members.filter(function (i) { return i !== viewer; })[0] || viewer), group = members.length > 2 || !!c.title, name = NT.chatName(c), sel = v.sel === c.id;
    return '<button type="button" class="crow ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + ' data-act="p:open" data-id="' + c.id + '">' + (group ? avatar({ id: c.id, name: name }, 46) : avatar(peer, 46)) +
      '<span class="cmain"><span class="ctop"><b>' + esc(name) + (c.platform === 'tt' && c.streak ? ' <em class="streak">🔥' + esc(c.streak) + '</em>' : '') + '</b><time>' + esc(last.time) + '</time></span><span class="cbot"><span class="snip">' + esc(last.text) + '</span>' + (Number(c.unread) > 0 ? '<span class="badge">' + esc(c.unread) + '</span>' : '') + '</span></span></button>';
  }
  function chatList(pf, title, navHtml, topExtra) {
    var list = NT.filteredChats(pf), any = NT.col('chats').some(function (c) { return c.platform === pf; });
    var body = (topExtra || '') + search('Cari chat') + (list.length ? list.map(chatRow).join('') : mini(any ? 'Chat tidak ditemukan.' : 'Belum ada chat.<br>Buat chat pertama dari editor.'));
    return { pf: pf, html: app(pf, { head: head(title), body: body, nav: navHtml }) };
  }

  /* ---------- story / status ---------- */
  function ringsAndList(pf, label) {
    var st = NT.col('stories').filter(function (s) { return s.platform === pf; }), v = V(), seen = {}, owners = [];
    st.forEach(function (s) { if (!seen[s.ownerId]) { seen[s.ownerId] = s.id; owners.push(s); } });
    if (!st.length) return mini('Belum ada ' + label + '.<br>Buat ' + label + ' pertama dari editor.');
    var rings = '<div class="rings">' + owners.map(function (s) { var o = ch(s.ownerId); return '<button type="button" class="ring" data-act="p:open" data-id="' + s.id + '" aria-label="Lihat ' + label + ' ' + esc(o.name) + '"><span class="ring-b">' + avatar(o, 54) + '</span><small>' + esc(o.name.split(' ')[0]) + '</small></button>'; }).join('') + '</div>';
    var rows = st.map(function (s) {
      var o = ch(s.ownerId), sel = v.sel === s.id;
      return '<button type="button" class="crow ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + ' data-act="p:open" data-id="' + s.id + '"><span class="ring-b sm">' + avatar(o, 42) + '</span><span class="cmain"><span class="ctop"><b>' + esc(o.name) + '</b></span><span class="cbot"><span class="snip">' + esc(s.text || '📷 Foto') + ' · ' + esc(s.time || '') + '</span></span></span></button>';
    }).join('');
    return rings + '<h4 class="sect">Terbaru</h4>' + rows;
  }
  function storyOverlay(pf) {
    var s = NT.get('stories', V().sel); if (!s || s.platform !== pf) return '';
    var o = ch(s.ownerId), light = s.image ? false : isLight(s.bg);
    var bg = s.image ? 'background:#1b110e url(\'' + s.image + '\') center/contain no-repeat' : 'background:' + (s.bg || '#f4a8bd');
    return '<div class="overlay story ' + (light ? 'light' : 'dark') + '" style="' + esc(bg) + '"><div class="story-bar"><i></i></div><div class="story-head">' + avatar(o, 34) + '<span><b>' + esc(o.name) + '</b><small>' + esc(NT.fmtDate(s.date)) + ' · ' + esc(s.time || '') + '</small></span><button type="button" class="ibtn" data-act="p:back" aria-label="Tutup">' + icon('x', 22) + '</button></div>' +
      (s.image ? (s.text ? '<p class="story-cap">' + esc(s.text) + '</p>' : '') : '<p class="story-text">' + NT.nl2br(s.text || '') + '</p>') + '</div>';
  }
  function storyScreen(pf, title, navHtml) {
    var ov = storyOverlay(pf);
    return { pf: pf, cls: ov ? 'dark-top' : '', html: app(pf, { head: head(title), body: ringsAndList(pf, pf === 'wa' ? 'status' : 'story'), nav: navHtml, overlay: ov }) };
  }

  /* ---------- profil umum ---------- */
  function relOf(c, pf) { return (c.rel || {})[pf] || 'none'; }
  function followBtn(c, pf) {
    var r = relOf(c, pf), label = r === 'following' ? 'Mengikuti' : r === 'unfollowed' ? 'Ikuti Kembali' : 'Ikuti';
    return '<button type="button" class="fbtn ' + (r === 'following' ? 'on' : '') + '" data-act="p:follow" data-id="' + c.id + '" data-plat="' + pf + '">' + label + '</button>';
  }
  function profileHidden(c, pf) { return !!c.isPrivate && relOf(c, pf) !== 'following'; }
  function profileChar() { var v = V(); return NT.get('characters', v.sel) || firstChar(); }
  function igNoteBubble(c) {
    var n = NT.col('igNotes').filter(function (x) { return x.ownerId === c.id; })[0]; if (!n) return '';
    return '<div class="ig-note"><span>' + esc(n.text) + '</span>' + (n.song ? '<small>' + icon('music', 10) + ' ' + esc(n.song) + (n.singer ? ' · ' + esc(n.singer) : '') + '</small>' : '') + '</div>';
  }

  /* ---------- WhatsApp (gaya iOS) ---------- */
  function waCirc(ic, cls, act, label, extra) { return '<button type="button" class="wcirc ' + (cls || '') + '"' + (act ? ' data-act="' + act + '"' : '') + ' aria-label="' + label + '"' + (extra || '') + '>' + icon(ic, 19) + '</button>'; }
  function waTop(title, o) {
    o = o || {};
    return '<header class="wa-top"><div class="wa-bar">' + (o.back ? waCirc('left', '', 'p:back', 'Kembali') : waCirc('more', '', '', 'Menu lainnya')) + '<span class="sp"></span>' + (o.right !== undefined ? o.right : waCirc('camera', '', '', 'Kamera') + waCirc('plus', 'green', '', 'Baru')) + '</div><h1 class="wa-title">' + title + '</h1>' + (o.sub || '') + '</header>';
  }
  function waUnreadTotal() { return NT.col('chats').filter(function (c) { return c.platform === 'wa' && !c.archived; }).reduce(function (n, c) { return n + (Number(c.unread) || 0); }, 0); }
  function waNav(cur) {
    var items = [['status', 'Pembaruan', 'ring'], ['calls', 'Panggilan', 'phone'], ['channel', 'Saluran', 'hash'], ['chat', 'Chat', 'chat'], ['wallpaper', 'Setelan', 'gear']], u = waUnreadTotal();
    return '<nav class="wa-tabs">' + items.map(function (t) {
      return '<button type="button" class="wa-tab ' + (t[0] === cur ? 'on' : '') + '" data-act="p:tab" data-tab="' + t[0] + '" aria-label="' + t[1] + '"><span class="wa-ti">' + icon(t[2], 23) + (t[0] === 'chat' && u > 0 ? '<em>' + (u > 99 ? '99+' : u) + '</em>' : '') + '</span><span>' + t[1] + '</span></button>';
    }).join('') + '</nav>';
  }
  function waTicks(m) { return '<span class="wtick ' + (m.status === 'read' ? 'rd' : '') + '">' + (m.status === 'sent' ? '✓' : '✓✓') + '</span>'; }
  function waRow(c) {
    var v = V(), members = c.memberIds || [], viewer = c.viewerId || members[0];
    var peer = ch(members.filter(function (i) { return i !== viewer; })[0] || viewer), group = members.length > 2 || !!c.title, name = NT.chatName(c), sel = v.sel === c.id;
    var ms = NT.col('messages').filter(function (m) { return m.chatId === c.id; }), m = ms[ms.length - 1];
    var txt = !m ? 'Belum ada pesan' : m.style === 'dihapus' ? '🚫 Pesan ini telah dihapus' : (m.text || (m.image ? '📷 Foto' : ''));
    var mine = m && m.senderId === viewer && m.style !== 'sistem' && m.style !== 'dihapus';
    var hasSt = NT.col('stories').some(function (s) { return s.platform === 'wa' && s.ownerId === peer.id; }) && !group;
    var un = Number(c.unread) || 0, av = (group ? avatar({ id: c.id, name: name }, 50) : avatar(peer, 50));
    return '<button type="button" class="wa-row ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + ' data-act="p:open" data-id="' + c.id + '"><span class="wa-av ' + (hasSt ? 'st' : '') + '">' + av + '</span><span class="wa-main"><span class="wa-l1"><b>' + esc(name) + '</b><time class="' + (un ? 'g' : '') + '">' + esc(m ? m.time : '') + '</time></span><span class="wa-l2"><span class="snip">' + (mine ? waTicks(m) : '') + (group && m && !mine && m.style !== 'sistem' ? esc(ch(m.senderId).name.split(' ')[0]) + ': ' : '') + esc(txt) + '</span>' + (c.pinned ? '<i class="wa-pin">' + icon('pin', 14) + '</i>' : '') + (un ? '<span class="wbadge">' + un + '</span>' : '') + '</span></span></button>';
  }
  function waSearch() { return '<label class="wa-search">' + icon('search', 15) + '<input type="search" data-input="q" data-keep="q-p" value="' + esc(V().q) + '" placeholder="Cari" aria-label="Cari chat"></label>'; }
  function waChatList() {
    var v = V(), all = NT.filteredChats('wa'), any = NT.col('chats').some(function (c) { return c.platform === 'wa'; });
    var arch = all.filter(function (c) { return c.archived; }), list = all.filter(function (c) { return !c.archived; });
    list = list.filter(function (c) { return !!c.pinned; }).concat(list.filter(function (c) { return !c.pinned; }));
    var showArch = !!v.showArch && arch.length;
    var top = showArch ? waTop('Diarsipkan', { back: true, right: '' }) : waTop('Chat');
    var archRow = (!showArch && arch.length) ? '<button type="button" class="wa-arch" data-act="p:arch">' + icon('archive', 19) + '<span>Diarsipkan</span><b>' + arch.length + '</b></button>' : '';
    var rows = (showArch ? arch : list).map(waRow).join('') || mini(any ? 'Chat tidak ditemukan.' : 'Belum ada chat.<br>Buat chat pertama dari editor.');
    return { pf: 'wa', cls: 'wa-ios', html: app('wa', { head: top, body: waSearch() + archRow + rows, nav: waNav('chat') }) };
  }
  function waScreen(v) {
    var tab = v.tab || 'chat';
    if (tab === 'wallpaper') {
      var c0 = NT.col('chats').filter(function (c) { return c.platform === 'wa'; })[0];
      if (!c0) return { pf: 'wa', cls: 'wa-ios', html: app('wa', { head: waTop('Setelan', { right: '' }), body: mini('Belum ada chat WhatsApp untuk memperlihatkan wallpaper.<br>Buat chat dulu di tab Chat.'), nav: waNav('wallpaper') }) };
      return chatScreen(c0, 'wa', { wp: NT.get('wallpapers', v.sel) });
    }
    if (tab === 'chat') {
      var c = NT.get('chats', v.sel); if (c && c.platform === 'wa') return chatScreen(c, 'wa');
      return waChatList();
    }
    if (tab === 'status') {
      var me = NT.col('characters')[0], mine = me ? '<div class="wa-my"><span class="wa-plus">' + avatar(me, 50) + '<i>' + icon('plus', 11) + '</i></span><span><b>Status saya</b><small>Ketuk untuk menambahkan pembaruan</small></span></div>' : '';
      var st = storyScreen('wa', '', waNav('status'));
      return { pf: 'wa', cls: 'wa-ios ' + st.cls, html: app('wa', { head: waTop('Pembaruan'), body: mine + ringsAndList('wa', 'status'), nav: waNav('status'), overlay: storyOverlay('wa') }) };
    }
    if (tab === 'channel') {
      var w = NT.get('wchannels', v.sel);
      if (w) {
        var ps = NT.col('wcposts').filter(function (p) { return p.channelId === w.id; });
        var body = '<div class="wc-hero">' + avatar({ id: w.id, name: w.name, avatar: w.avatar }, 64) + '<h3>' + esc(w.name) + '</h3><small>' + esc(w.desc || 'Saluran') + '</small></div>' +
          (ps.length ? ps.map(function (p) {
            return '<div class="wc-post ' + (v.msg === p.id ? 'hl' : '') + '">' + (p.image ? '<img src="' + esc(p.image) + '" alt="Foto postingan saluran">' : '') + (p.text ? '<p>' + NT.nl2br(p.text) + '</p>' : '') + '<div class="wc-r"><span>👍 ' + fmtCount(p.r1) + '</span><span>❤️ ' + fmtCount(p.r2) + '</span><span>😂 ' + fmtCount(p.r3) + '</span><time>' + esc(NT.fmtDate(p.date)) + ' ' + esc(p.time || '') + '</time></div></div>';
          }).join('') : mini('Belum ada postingan di saluran ini.'));
        return { pf: 'wa', cls: 'wa-ios', html: app('wa', { head: waTop(esc(w.name), { back: true, right: '' }), body: body, nav: waNav('channel') }) };
      }
      var cs = NT.col('wchannels');
      var rows = cs.length ? cs.map(function (c2) {
        var last = NT.col('wcposts').filter(function (p) { return p.channelId === c2.id; }).pop(), sel = v.sel === c2.id;
        return '<button type="button" class="wa-row ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + ' data-act="p:open" data-id="' + c2.id + '"><span class="wa-av">' + avatar({ id: c2.id, name: c2.name, avatar: c2.avatar }, 50) + '</span><span class="wa-main"><span class="wa-l1"><b>' + esc(c2.name) + '</b></span><span class="wa-l2"><span class="snip">' + esc(last ? (last.text || '📷 Foto') : 'Belum ada postingan') + '</span></span></span></button>';
      }).join('') : mini('Belum ada saluran.<br>Buat saluran pertama dari editor.');
      return { pf: 'wa', cls: 'wa-ios', html: app('wa', { head: waTop('Saluran'), body: rows, nav: waNav('channel') }) };
    }
    // panggilan
    var calls = NT.col('calls').filter(function (c) { return c.platform === 'wa'; });
    var seg = '<div class="wa-seg"><span class="on">Semua</span><span>Tak terjawab</span></div>';
    var crow = calls.length ? calls.map(function (k) {
      var o = ch(k.charId), sel = v.sel === k.id, miss = k.dir === 'missed';
      return '<button type="button" class="wa-row ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + ' data-act="p:call" data-id="' + o.id + '" data-kind="' + (k.kind === 'video' ? 'video' : 'voice') + '" data-call="' + k.id + '"><span class="wa-av">' + avatar(o, 50) + '</span><span class="wa-main"><span class="wa-l1"><b class="' + (miss ? 'missed' : '') + '">' + esc(o.name) + '</b><time>' + esc(NT.fmtDate(k.date)) + '</time></span><span class="wa-l2"><span class="snip">' + icon(k.kind === 'video' ? 'video' : 'phone', 13) + ' ' + (miss ? 'Tak terjawab' : k.dir === 'in' ? 'Masuk' : 'Keluar') + (k.duration ? ' · ' + esc(k.duration) : '') + '</span><i class="wa-info">' + icon('info', 18) + '</i></span></span></button>';
    }).join('') : mini('Belum ada riwayat panggilan.<br>Buat panggilan fiktif dari editor.');
    return { pf: 'wa', cls: 'wa-ios', html: app('wa', { head: waTop('Panggilan', { right: waCirc('phone', 'green', '', 'Panggilan baru') }), body: seg + crow, nav: waNav('calls') }) };
  }

  /* ---------- Instagram ---------- */
  function commentList(p) {
    var cs = NT.col('comments').filter(function (c) { return c.postId === p.id; });
    if (!cs.length) return '<p class="muted sm">Belum ada komentar.</p>';
    return cs.map(function (c) { var a = ch(c.authorId); return '<div class="cm ' + (V().msg === c.id ? 'hl' : '') + '">' + avatar(a, 26) + '<div><b>' + esc(a.username) + '</b> ' + esc(c.text) + (c.likes ? '<small>' + fmtCount(c.likes) + ' suka</small>' : '') + '</div></div>'; }).join('');
  }
  function igPost(p) {
    var o = ch(p.ownerId), n = cmtN(p), sel = V().sel === p.id;
    var media = p.image ? '<img class="ig-img" src="' + esc(p.image) + '" alt="Foto unggahan ' + esc(o.username) + '">' : '<div class="ig-img ph" style="background:linear-gradient(135deg,' + hc(p.id) + ',#fde8ef)"><span>' + esc(p.text) + '</span></div>';
    return '<article class="ig-post ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + '><div class="ig-ph"><button type="button" class="lnk" data-act="p:profile" data-id="' + o.id + '">' + avatar(o, 30) + '<b>' + esc(o.username) + '</b></button>' + icon('more', 18) + '</div>' + media +
      '<div class="ig-act"><button type="button" class="' + (p.liked ? 'on' : '') + '" data-act="p:like" data-id="' + p.id + '" aria-label="Suka" aria-pressed="' + !!p.liked + '">' + icon('heart', 24, p.liked ? 'fill' : '') + '</button><button type="button" data-act="p:open" data-id="' + p.id + '" aria-label="Komentar">' + icon('chat', 24) + '</button><span>' + icon('send', 24) + '</span></div>' +
      '<div class="ig-likes">' + fmtCount(p.likes) + ' suka</div>' + (p.image && p.text ? '<p class="ig-cap"><b>' + esc(o.username) + '</b> ' + esc(p.text) + '</p>' : '') +
      (sel ? '<div class="ig-cms">' + commentList(p) + '</div>' : (n ? '<button type="button" class="lnk muted" data-act="p:open" data-id="' + p.id + '">Lihat ' + fmtCount(n) + ' komentar</button>' : '')) + '<div class="muted sm">' + esc(NT.fmtDate(p.date)) + '</div></article>';
  }
  function postsEmpty(pf, any) { return mini(any ? 'Tidak ada unggahan yang cocok.' : 'Belum ada unggahan.<br>Buat unggahan pertama dari editor.'); }
  function igScreen(v) {
    var tab = v.tab || 'home', N = igNav(tab);
    if (tab === 'live') return igLive(v);
    if (tab === 'home') {
      var list = NT.filteredPosts('ig'), any = NT.col('posts').some(function (p) { return p.platform === 'ig'; });
      return { pf: 'ig', cls: 'ig-ios', html: app('ig', { head: head('needgram', { cls: 'logo' }), body: search('Cari unggahan') + (list.length ? list.map(igPost).join('') : postsEmpty('ig', any)), nav: N }) };
    }
    if (tab === 'dm') {
      var notes = NT.col('igNotes'), row = notes.length ? '<div class="notes-row">' + notes.map(function (n) { var o = ch(n.ownerId); return '<div class="note-it">' + igNoteBubble(o) + avatar(o, 54) + '<small>' + esc(o.name.split(' ')[0]) + '</small></div>'; }).join('') + '</div>' : '';
      var c = NT.get('chats', v.sel); if (c && c.platform === 'ig') return chatScreen(c, 'ig');
      var cl = chatList('ig', 'Pesan', N, row); cl.cls = 'ig-ios'; return cl;
    }
    if (tab === 'notes') {
      var ns = NT.col('igNotes');
      var body = ns.length ? '<div class="notes-big">' + ns.map(function (n) {
        var o = ch(n.ownerId), sel = v.sel === n.id;
        return '<div class="nb ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + '><button type="button" class="lnk" data-act="p:profile" data-id="' + o.id + '">' + avatar(o, 54) + '</button><div><b>' + esc(o.username) + '</b><div class="nbub">' + esc(n.text) + '</div>' + (n.song ? '<div class="song">' + icon('music', 13) + ' ' + esc(n.song) + (n.singer ? ' · ' + esc(n.singer) : '') + '</div>' : '') + '</div></div>';
      }).join('') + '<p class="story-tag">♪ Lagu hanyalah bagian dari cerita, bukan pemutar musik sungguhan.</p></div>' : mini('Belum ada Notes.<br>Buat Notes pertama dari editor.');
      return { pf: 'ig', cls: 'ig-ios', html: app('ig', { head: head('Notes'), body: body, nav: N }) };
    }
    var c2 = profileChar(); if (!c2) return emptyApp('ig', 'Belum ada tokoh.<br>Buat tokoh dulu di menu Tokoh.', N);
    var posts = NT.col('posts').filter(function (p) { return p.platform === 'ig' && p.ownerId === c2.id; }), hid = profileHidden(c2, 'ig'), pt = v.igTab || 'grid';
    var cell = function (p, tall) { return '<button type="button" class="pcell ' + (tall ? 'tall' : '') + '" data-act="p:open-post" data-id="' + p.id + '" aria-label="Buka unggahan">' + (p.image ? '<img src="' + esc(p.image) + '" alt="">' : '<span>' + esc(p.text) + '</span>') + '</button>'; };
    var grid = hid ? '<div class="priv">' + icon('lock', 26) + '<b>Akun ini privat</b><small>Ikuti untuk melihat unggahannya.</small></div>' : pt === 'tagged' ? mini('Belum ada foto yang menandai ' + esc(c2.name) + '.') : (posts.length ? '<div class="pgrid">' + posts.map(function (p) { return cell(p, pt === 'reels'); }).join('') + '</div>' : mini('Belum ada unggahan.'));
    var hls = NT.col('highlights').filter(function (h) { return h.ownerId === c2.id; });
    var hlRow = hls.length ? '<div class="ig-hl">' + hls.map(function (h) { return '<span class="ig-hli"><i>' + (h.image ? '<img src="' + esc(h.image) + '" alt="">' : esc(h.emoji || '✨')) + '</i><small>' + esc(h.title) + '</small></span>'; }).join('') + '</div>' : '';
    var r = relOf(c2, 'ig'), foll = r === 'following';
    var btns = '<div class="ig-btns"><button type="button" class="ig-b ' + (foll ? '' : 'blue') + '" data-act="p:follow" data-id="' + c2.id + '" data-plat="ig">' + (foll ? 'Mengikuti ⌄' : r === 'unfollowed' ? 'Ikuti Kembali' : 'Ikuti') + '</button><span class="ig-b">Kirim pesan</span><span class="ig-b">Kontak</span></div>';
    var bioLines = String(c2.bio || '').split('\n').filter(Boolean).map(function (l) { return '<p>' + esc(l) + '</p>'; }).join('');
    var pr = '<div class="ig-prof"><div class="ig-pt"><div class="av-wrap">' + igNoteBubble(c2) + '<span class="ig-ring">' + avatar(c2, 80) + '</span></div><div class="ig-stats"><span><b>' + fmtCount(posts.length) + '</b>unggahan</span><span><b>' + fmtCount(c2.followers) + '</b>pengikut</span><span><b>' + fmtCount(c2.following) + '</b>mengikuti</span></div></div>' +
      '<div class="ig-bio"><b>' + esc(c2.name) + (c2.verified ? ' <span class="vb">' + icon('verified', 14) + '</span>' : '') + '</b>' + (c2.pronouns ? ' <small class="muted">' + esc(c2.pronouns) + '</small>' : '') + bioLines + (c2.website ? '<p class="lnk-t">🔗 ' + esc(c2.website) + '</p>' : '') + '</div>' + btns + '</div>' + hlRow +
      '<div class="ig-tabs"><button type="button" class="' + (pt === 'grid' ? 'on' : '') + '" data-act="p:igtab" data-t="grid" aria-label="Unggahan">' + icon('grid', 22) + '</button><button type="button" class="' + (pt === 'reels' ? 'on' : '') + '" data-act="p:igtab" data-t="reels" aria-label="Reels">' + icon('reels', 22) + '</button><button type="button" class="' + (pt === 'tagged' ? 'on' : '') + '" data-act="p:igtab" data-t="tagged" aria-label="Ditandai">' + icon('tag', 22) + '</button></div>' + grid;
    var top = '<header class="ig-top"><b>' + (c2.isPrivate ? icon('lock', 14) + ' ' : '') + esc(c2.username) + (c2.verified ? ' <span class="vb">' + icon('verified', 15) + '</span>' : '') + ' <small>⌄</small></b><span>' + icon('plus', 24) + icon('more', 24) + '</span></header>';
    return { pf: 'ig', cls: 'ig-ios', html: app('ig', { head: top, body: pr, nav: N }) };
  }
  function igNav(cur) {
    var me = firstChar();
    var items = [['home', 'home'], ['dm', 'send'], ['live', 'video'], ['notes', 'music']];
    return '<nav class="ig-nav">' + items.map(function (t) { return '<button type="button" class="ig-ni ' + (t[0] === cur ? 'on' : '') + '" data-act="p:tab" data-tab="' + t[0] + '" aria-label="' + t[0] + '">' + icon(t[1], 26, t[0] === cur ? 'bold' : '') + '</button>'; }).join('') + '<button type="button" class="ig-ni ' + (cur === 'profile' ? 'on' : '') + '" data-act="p:tab" data-tab="profile" aria-label="Profil"><span class="ig-me">' + (me ? avatar(me, 26) : '') + '</span></button></nav>';
  }
  function igLive(v) {
    var live = NT.get('lives', v.sel) || NT.col('lives')[0], N = igNav('live');
    if (!live) return { pf: 'ig', cls: 'ig-ios', html: app('ig', { head: head('Live'), body: mini('Belum ada Live.<br>Buat Live dari editor, tab Live.'), nav: N }) };
    var o = ch(live.ownerId), cs = NT.col('livecomments').filter(function (c) { return c.liveId === live.id; });
    var bg = live.image ? 'background:#000 url(\'' + live.image + '\') center/cover no-repeat' : 'background:#000';
    var hearts = ['❤️', '🧡', '💗', '❤️', '💖'].map(function (h, i) { return '<i class="lh" style="bottom:' + (84 + i * 38) + 'px;right:' + (14 + (i % 2) * 22) + 'px;font-size:' + (20 + (i % 3) * 6) + 'px;opacity:' + (1 - i * .13) + '">' + h + '</i>'; }).join('');
    var body = '<div class="lv" style="' + esc(bg) + '"><div class="lv-top"><span class="lv-who">' + avatar(o, 34) + '<b>' + esc(o.username) + '</b></span><span class="lv-badge">LIVE</span><span class="lv-eye">' + icon('eye', 14) + ' ' + fmtCount(live.viewers) + '</span><button type="button" class="lv-x" data-act="p:tab" data-tab="home" aria-label="Tutup Live">' + icon('x', 24) + '</button></div>' + hearts +
      '<div class="lv-cms">' + (cs.map(function (c) { var a = ch(c.authorId); return '<div class="lv-c ' + (v.msg === c.id ? 'hl' : '') + '">' + avatar(a, 30) + '<span><b>' + esc(a.username) + '</b><em>' + esc(c.text) + '</em></span></div>'; }).join('') || '<p class="lv-empty">Belum ada komentar.</p>') + '</div>' +
      '<div class="lv-bar"><span class="lv-in">Komentar</span><span class="lv-ic">' + icon('more', 22) + '</span><span class="lv-ic">' + icon('heart', 26) + '</span></div></div>';
    return { pf: 'ig', cls: 'ig-ios dark-top ig-live', html: app('ig', { head: '', body: body, bodyCls: 'lv-body' }) };
  }

  /* ---------- TikTok ---------- */
  function ttCard(p) {
    var o = ch(p.ownerId), n = cmtN(p), sel = V().sel === p.id;
    var cover = p.image ? 'background:#3a2620 url(\'' + p.image + '\') center/cover' : 'background:linear-gradient(160deg,' + hc(p.id) + ',#e2859f)';
    return '<article class="tt-card ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + ' style="' + esc(cover) + '"><div class="tt-shade"></div>' +
      '<div class="tt-rail"><button type="button" data-act="p:profile" data-id="' + o.id + '" aria-label="Profil ' + esc(o.name) + '">' + avatar(o, 42) + '</button><button type="button" class="' + (p.liked ? 'on' : '') + '" data-act="p:like" data-id="' + p.id + '" aria-label="Suka" aria-pressed="' + !!p.liked + '">' + icon('heart', 28, p.liked ? 'fill' : '') + '<small>' + fmtCount(p.likes) + '</small></button><button type="button" data-act="p:open" data-id="' + p.id + '" aria-label="Komentar">' + icon('chat', 28) + '<small>' + fmtCount(n) + '</small></button><span>' + icon('share', 26) + '</span></div>' +
      '<div class="tt-info"><b>@' + esc(o.username) + '</b><p>' + esc(p.text) + '</p><span class="tt-music">' + icon('music', 12) + ' suara asli · ' + esc(o.name) + '</span></div>' +
      (sel ? '<div class="tt-cm"><b>' + fmtCount(n) + ' komentar</b>' + commentList(p) + '</div>' : '') + '</article>';
  }
  function ttScreen(v) {
    var tab = v.tab || 'home', N = nav('tt', tab);
    if (tab === 'home') {
      var list = NT.filteredPosts('tt'), any = NT.col('posts').some(function (p) { return p.platform === 'tt'; });
      var body = list.length ? list.map(ttCard).join('') : '<div class="tt-empty"><span>🎬</span><b>Belum ada video</b><p>Unggah foto sampul dari editor untuk membuat kartu video pertamamu.</p></div>';
      return { pf: 'tt', html: app('tt', { head: '<header class="app-head tt-head"><span>Mengikuti</span><b>Untuk Kamu</b></header>', body: (any ? search('Cari video') : '') + body, nav: N }) };
    }
    if (tab === 'story') return storyScreen('tt', 'Story', N);
    if (tab === 'chat') { var c = NT.get('chats', v.sel); if (c && c.platform === 'tt') return chatScreen(c, 'tt'); return chatList('tt', 'Kotak Masuk', N); }
    var c2 = profileChar(); if (!c2) return emptyApp('tt', 'Belum ada tokoh.', N);
    var posts = NT.col('posts').filter(function (p) { return p.platform === 'tt' && p.ownerId === c2.id; }), hid = profileHidden(c2, 'tt');
    var likes = posts.reduce(function (s, p) { return s + (Number(p.likes) || 0); }, 0);
    var grid = hid ? '<div class="priv">' + icon('lock', 26) + '<b>Akun ini privat</b></div>' : (posts.length ? '<div class="pgrid tall">' + posts.map(function (p) { return '<button type="button" class="pcell" data-act="p:open-post" data-id="' + p.id + '" aria-label="Buka video">' + (p.image ? '<img src="' + esc(p.image) + '" alt="">' : '<span>' + esc(p.text) + '</span>') + '<em>' + icon('play', 10) + ' ' + fmtCount(p.likes) + '</em></button>'; }).join('') + '</div>' : mini('Belum ada video.'));
    var pr = '<div class="prof center">' + avatar(c2, 84) + '<b class="big">@' + esc(c2.username) + '</b><div class="stats"><span><b>' + fmtCount(c2.following) + '</b>mengikuti</span><span><b>' + fmtCount(c2.followers) + '</b>pengikut</span><span><b>' + fmtCount(likes) + '</b>suka</span></div><div class="prof-btns">' + followBtn(c2, 'tt') + '</div><p class="bio">' + NT.nl2br(c2.bio) + '</p></div>' + grid;
    return { pf: 'tt', html: app('tt', { head: head(esc(c2.name)), body: pr, nav: N }) };
  }

  /* ---------- X / Twitter ---------- */
  function xRow(p) {
    var o = ch(p.ownerId), n = cmtN(p), sel = V().sel === p.id;
    return '<article class="x-post ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + '><button type="button" class="lnk" data-act="p:profile" data-id="' + o.id + '" aria-label="Profil ' + esc(o.name) + '">' + avatar(o, 40) + '</button><div class="x-main"><div class="x-who"><b>' + esc(o.name) + '</b>' + (o.verified ? '<span class="xv">' + icon('verified', 14) + '</span>' : '') + (o.isPrivate ? icon('lock', 11) : '') + '<span>@' + esc(o.username) + ' · ' + esc(NT.fmtDate(p.date)) + '</span></div><p>' + NT.nl2br(p.text) + '</p>' + (p.image ? '<img class="x-img" src="' + esc(p.image) + '" alt="Gambar postingan">' : '') +
      '<div class="x-act"><button type="button" data-act="p:open" data-id="' + p.id + '" aria-label="Balasan">' + icon('chat', 16) + fmtCount(n) + '</button><button type="button" class="' + (p.reposted ? 'on rp' : '') + '" data-act="p:repost" data-id="' + p.id + '" aria-label="Repost" aria-pressed="' + !!p.reposted + '">' + icon('repeat', 16) + fmtCount(p.reposts) + '</button><button type="button" class="' + (p.liked ? 'on' : '') + '" data-act="p:like" data-id="' + p.id + '" aria-label="Suka" aria-pressed="' + !!p.liked + '">' + icon('heart', 16, p.liked ? 'fill' : '') + fmtCount(p.likes) + '</button><span>' + icon('share', 16) + '</span></div>' +
      (sel ? '<div class="x-replies">' + commentList(p) + '</div>' : '') + '</div></article>';
  }
  function xNav(cur) {
    return '<nav class="x-nav">' + [['home', 'home'], ['profile', 'user']].map(function (t) { return '<button type="button" class="' + (t[0] === cur ? 'on' : '') + '" data-act="p:tab" data-tab="' + t[0] + '" aria-label="' + t[0] + '">' + icon(t[1], 26) + '</button>'; }).join('') + '</nav>';
  }
  function xScreen(v) {
    var tab = v.tab || 'home', N = xNav(tab);
    if (tab === 'home') {
      var list = NT.filteredPosts('x'), any = NT.col('posts').some(function (p) { return p.platform === 'x'; });
      if (v.xTab === 'following') list = list.filter(function (p) { return relOf(ch(p.ownerId), 'x') === 'following'; });
      var tabs = '<div class="x-tabs"><button type="button" class="' + (v.xTab !== 'following' ? 'on' : '') + '" data-act="p:xtab" data-t="all">Untuk Anda</button><button type="button" class="' + (v.xTab === 'following' ? 'on' : '') + '" data-act="p:xtab" data-t="following">Diikuti</button></div>';
      return { pf: 'x', cls: 'x-ios', html: app('x', { head: head('Beranda'), body: tabs + search('Cari postingan') + (list.length ? list.map(xRow).join('') : postsEmpty('x', any)), nav: N }) };
    }
    var c = profileChar(); if (!c) return emptyApp('x', 'Belum ada tokoh.', N);
    var allp = NT.col('posts').filter(function (p) { return p.platform === 'x' && p.ownerId === c.id; }), hid = profileHidden(c, 'x'), xt = v.xpTab || 'posts';
    var posts = xt === 'media' ? allp.filter(function (p) { return p.image; }) : xt === 'posts' ? allp : [];
    var bn = c.banner ? 'background:#2f3336 url(\'' + c.banner + '\') center/cover no-repeat' : 'background:linear-gradient(120deg,' + hc(c.id) + ',#e2859f)';
    var r = relOf(c, 'x'), foll = r === 'following';
    var tab = function (id, l) { return '<button type="button" class="' + (xt === id ? 'on' : '') + '" data-act="p:xptab" data-t="' + id + '"><span>' + l + '</span></button>'; };
    var meta = (c.location ? '<span>' + icon('pin', 14) + ' ' + esc(c.location) + '</span>' : '') + (c.website ? '<span class="lk">' + icon('share', 14) + ' ' + esc(c.website) + '</span>' : '') + (c.joined ? '<span>📅 Bergabung ' + esc(c.joined) + '</span>' : '');
    var body = '<div class="xp-banner" style="' + esc(bn) + '"><span class="xp-back">' + icon('left', 20) + '</span><span class="xp-sr">' + icon('search', 18) + '</span></div><div class="xp"><div class="xp-avrow"><span class="xp-av">' + avatar(c, 78) + '</span><span class="xp-act"><span class="xp-ic">' + icon('more', 18) + '</span><span class="xp-ic">' + icon('bell', 17) + '</span><button type="button" class="xp-follow ' + (foll ? 'on' : '') + '" data-act="p:follow" data-id="' + c.id + '" data-plat="x">' + (foll ? 'Mengikuti' : r === 'unfollowed' ? 'Ikuti Kembali' : 'Ikuti') + '</button></span></div>' +
      '<h2 class="xp-name">' + esc(c.name) + (c.verified ? ' <span class="xv">' + icon('verified', 19) + '</span>' : '') + (c.isPrivate ? ' ' + icon('lock', 15) : '') + '</h2><div class="xp-un">@' + esc(c.username) + (c.pronouns ? ' · ' + esc(c.pronouns) : '') + '</div>' +
      '<p class="xp-bio">' + NT.nl2br(c.bio) + '</p>' + (meta ? '<div class="xp-meta">' + meta + '</div>' : '') + '<div class="xp-fol"><span><b>' + fmtCount(c.following) + '</b> Mengikuti</span><span><b>' + fmtCount(c.followers) + '</b> Pengikut</span></div></div>' +
      '<div class="xp-tabs">' + tab('posts', 'Postingan') + tab('replies', 'Balasan') + tab('media', 'Media') + tab('likes', 'Suka') + '</div>' +
      (hid ? '<div class="priv">' + icon('lock', 26) + '<b>Postingan ini dilindungi</b><small>Ikuti akun ini untuk melihat postingannya.</small></div>' : (posts.length ? posts.map(xRow).join('') : mini(xt === 'replies' ? 'Belum ada balasan.' : xt === 'likes' ? 'Belum ada postingan yang disukai.' : 'Belum ada postingan.')));
    return { pf: 'x', cls: 'x-ios dark-top', html: app('x', { head: '', body: body, bodyCls: 'xp-body', nav: N }) };
  }

  /* ---------- Facebook ---------- */
  var REACT = { suka: '👍 Suka', hati: '❤️ Hati' };
  function fbPost(p) {
    var o = ch(p.ownerId), n = cmtN(p), sel = V().sel === p.id, tot = (Number(p.likes) || 0) + (Number(p.hearts) || 0);
    var privIc = p.privacy === 'privat' ? 'lock' : p.privacy === 'teman' ? 'users' : 'globe';
    return '<article class="fb-post ' + (sel ? 'sel' : '') + '"' + (sel ? ' data-sel' : '') + '><div class="fb-h"><button type="button" class="lnk" data-act="p:profile" data-id="' + o.id + '">' + avatar(o, 38) + '</button><div><b>' + esc(o.name) + '</b><small>' + esc(NT.fmtDate(p.date)) + ' ' + esc(p.time || '') + ' · ' + icon(privIc, 11) + '</small></div></div>' +
      (p.text ? '<p>' + NT.nl2br(p.text) + '</p>' : '') + (p.image ? '<img class="fb-img" src="' + esc(p.image) + '" alt="Foto postingan">' : '') +
      '<div class="fb-cnt"><span>' + (Number(p.likes) ? '👍' : '') + (Number(p.hearts) ? '❤️' : '') + ' ' + fmtCount(tot) + '</span><button type="button" class="lnk muted" data-act="p:open" data-id="' + p.id + '">' + fmtCount(n) + ' komentar</button></div>' +
      '<div class="fb-act"><button type="button" class="' + (p.reacted ? 'on' : '') + '" data-act="p:react" data-id="' + p.id + '" aria-label="Reaksi">' + (REACT[p.reacted] || '👍 Suka') + '</button><button type="button" data-act="p:open" data-id="' + p.id + '">' + icon('chat', 16) + ' Komentar</button><span>' + icon('share', 16) + ' Bagikan</span></div>' +
      (sel ? '<div class="fb-cms">' + commentList(p) + '</div>' : '') + '</article>';
  }
  function fbScreen(v) {
    var tab = v.tab || 'home', N = nav('fb', tab);
    if (tab === 'home') {
      var list = NT.filteredPosts('fb'), any = NT.col('posts').some(function (p) { return p.platform === 'fb'; });
      var first = firstChar(), comp = first ? '<div class="fb-comp">' + avatar(first, 34) + '<span>Apa yang kamu pikirkan?</span></div>' : '';
      return { pf: 'fb', html: app('fb', { head: head('needbook', { cls: 'logo' }), body: comp + search('Cari postingan') + (list.length ? list.map(fbPost).join('') : postsEmpty('fb', any)), nav: N }) };
    }
    var c = profileChar(); if (!c) return emptyApp('fb', 'Belum ada tokoh.', N);
    var posts = NT.col('posts').filter(function (p) { return p.platform === 'fb' && p.ownerId === c.id; }), hid = profileHidden(c, 'fb');
    var body = '<div class="fb-cover" style="background:linear-gradient(120deg,' + hc(c.id) + ',#f4a8bd)"></div><div class="prof center"><div class="fb-av">' + avatar(c, 92) + '</div><b class="big">' + esc(c.name) + '</b><p class="bio">' + NT.nl2br(c.bio) + '</p><div class="prof-btns">' + followBtn(c, 'fb') + '<span class="fbtn ghost">' + (c.isPrivate ? icon('lock', 12) + ' Privat' : icon('globe', 12) + ' Publik') + '</span></div></div>' +
      (hid ? '<div class="priv">' + icon('lock', 26) + '<b>Profil ini privat</b><small>Ikuti untuk melihat postingannya.</small></div>' : (posts.length ? posts.map(fbPost).join('') : mini('Belum ada postingan.')));
    return { pf: 'fb', html: app('fb', { head: head(esc(c.name)), body: body, nav: N }) };
  }

  /* ---------- Discord ---------- */
  var DSTAT = { online: ['Online', '#4fae7b'], idle: ['Away', '#e0a84a'], dnd: ['Jangan ganggu', '#cf5c5c'], offline: ['Offline', '#9a8a84'] };
  function dcIcon(s) { return s.icon ? '<img src="' + esc(s.icon) + '" alt="">' : '<span style="font-size:20px">' + esc(s.emoji || s.name.charAt(0).toUpperCase()) + '</span>'; }
  function nameColor(id) { var cols = ['#b5476b', '#8a5a44', '#a15a8f', '#c06a4b', '#6b6bb0', '#4e8a73']; var h = 0; String(id).split('').forEach(function (c) { h = (h * 31 + c.charCodeAt(0)) | 0; }); return cols[Math.abs(h) % cols.length]; }
  function dcScreen(v) {
    var tab = v.tab || 'home', N = nav('dc', tab);
    if (tab === 'profile') {
      var c = profileChar(); if (!c) return emptyApp('dc', 'Belum ada tokoh.', N);
      var st = DSTAT[c.dstatus] || DSTAT.online;
      var body = '<div class="dc-banner" style="background:linear-gradient(120deg,' + hc(c.id) + ',#e2859f)"></div><div class="dc-card"><div class="dc-avw">' + avatar(c, 80) + '<i class="dot" style="background:' + st[1] + '" title="' + st[0] + '"></i></div><b class="big">' + esc(c.name) + '</b><div class="muted">' + esc(c.username) + (c.pronouns ? ' · ' + esc(c.pronouns) : '') + '</div><div class="dc-st"><i style="background:' + st[1] + '"></i> ' + st[0] + (c.cstatus ? ' · ' + esc(c.cstatus) : '') + '</div><h5>Tentang saya</h5><p>' + NT.nl2br(c.bio || 'Belum ada bio.') + '</p></div>';
      return { pf: 'dc', html: app('dc', { head: head('Profil'), body: body, nav: N }) };
    }
    var servers = NT.col('servers');
    if (!servers.length) return emptyApp('dc', 'Belum ada server.<br>Buat server pertama dari editor.', N);
    var sv = NT.get('servers', v.sel) || servers[0];
    var rail = '<aside class="dc-rail">' + servers.map(function (s) { return '<button type="button" class="dc-srv ' + (s.id === sv.id ? 'on' : '') + '" style="background:' + esc(s.color || '#f4a8bd') + '" data-act="p:server" data-id="' + s.id + '" aria-label="Server ' + esc(s.name) + '">' + dcIcon(s) + '</button>'; }).join('') + '</aside>';
    var chs = NT.col('channels').filter(function (x) { return x.serverId === sv.id; });
    var cur = NT.get('channels', v.sel2);
    if (cur && cur.serverId === sv.id && cur.kind === 'text') {
      var ms = NT.col('messages').filter(function (m) { return m.chatId === cur.id; }), last = null;
      var list = ms.length ? ms.map(function (m) {
        var a = ch(m.senderId), hl = v.msg === m.id ? ' hl' : '', sep = '';
        if (m.date !== last) { last = m.date; sep = '<div class="dsep"><span>' + esc(fmtLong(m.date)) + '</span></div>'; }
        return sep + '<div class="dc-msg' + hl + '">' + avatar(a, 36) + '<div><b style="color:' + nameColor(a.id) + '">' + esc(a.name) + '</b> <time>' + esc(m.time || '') + '</time><p>' + (m.style === 'dihapus' ? '<i class="deleted">🚫 Pesan dihapus</i>' : NT.nl2br(m.text)) + '</p>' + (m.image ? '<img class="bimg" src="' + esc(m.image) + '" alt="Foto dalam pesan">' : '') + '</div></div>';
      }).join('') : mini('Belum ada pesan di #' + esc(cur.name) + '.<br>Tulis pesan pertama dari editor.');
      var h = '<header class="app-head"><button type="button" class="ibtn" data-act="p:back" aria-label="Kembali ke daftar kanal">' + icon('left', 22) + '</button><b class="ttl">' + icon('hash', 16) + ' ' + esc(cur.name) + '</b></header>';
      return { pf: 'dc', stick: true, html: app('dc', { head: h, body: list, bodyCls: 'dc-chat', nav: '<div class="composer" aria-hidden="true"><span class="cin">Kirim pesan ke #' + esc(cur.name) + '</span></div>' }) };
    }
    var texts = chs.filter(function (x) { return x.kind !== 'voice'; }), voices = chs.filter(function (x) { return x.kind === 'voice'; });
    var chRow = function (x) { var on = v.sel2 === x.id; return '<button type="button" class="dc-ch ' + (on ? 'sel' : '') + '"' + (on ? ' data-sel' : '') + ' data-act="p:channel" data-id="' + x.id + '">' + icon(x.kind === 'voice' ? 'volume' : 'hash', 16) + ' ' + esc(x.name) + '</button>'; };
    var panel = '<div class="dc-panel"><div class="dc-sh"><b>' + esc(sv.name) + '</b></div>' + (sv.desc ? '<small class="muted pad">' + esc(sv.desc) + '</small>' : '') + '<h5>Kanal teks</h5>' + (texts.length ? texts.map(chRow).join('') : '<small class="muted pad">Belum ada kanal teks.</small>') + '<h5>Kanal suara</h5>' + (voices.length ? voices.map(chRow).join('') : '<small class="muted pad">Belum ada kanal suara.</small>') + '</div>';
    var ov = '';
    if (cur && cur.serverId === sv.id && cur.kind === 'voice') {
      var people = NT.col('characters').slice(0, 5);
      ov = '<div class="overlay dcv"><small>Kanal suara · simulasi</small><h3>' + icon('volume', 18) + ' ' + esc(cur.name) + '</h3><div class="dcv-people">' + people.map(function (p) { return '<span class="' + (NT.sim.live ? 'live' : '') + '">' + avatar(p, 56) + '<small>' + esc(p.name.split(' ')[0]) + '</small></span>'; }).join('') + '</div>' + (NT.sim.live ? '<p class="live-tag">● Sedang streaming (simulasi)</p>' : '') +
        '<div class="call-btns"><button type="button" class="cbtn ' + (NT.sim.live ? 'end' : 'go') + '" data-act="p:live">' + icon(NT.sim.live ? 'x' : 'play', 22) + '<span>' + (NT.sim.live ? 'Akhiri' : 'Mulai Streaming') + '</span></button><button type="button" class="cbtn" data-act="p:back">' + icon('left', 22) + '<span>Keluar</span></button></div><p class="call-note">Mikrofon, kamera, dan layar tidak dipakai.</p></div>';
    }
    return { pf: 'dc', cls: ov ? 'dark-top' : '', html: app('dc', { bodyCls: 'dc-wrap', body: '<div class="dc-split">' + rail + panel + '</div>', nav: N, overlay: ov }) };
  }

  /* ---------- Notes, kartu tokoh, layar utama ---------- */
  function noteHtml(n) {
    var b = n.body || '', t = n.template;
    var paras = function (s) { var a = s.split(/\n+/).filter(function (x) { return x.trim(); }); return a.length ? a.map(function (x) { return '<p>' + esc(x) + '</p>'; }).join('') : '<p class="muted">Belum ada isi.</p>'; };
    var tag = '<span class="n-tag">' + esc((NT.TEMPLATES.filter(function (x) { return x[0] === t; })[0] || ['', 'Catatan'])[1]) + '</span>';
    var inner;
    if (t === 'percakapan') {
      var spk = [];
      inner = b.split('\n').filter(function (x) { return x.trim(); }).map(function (line) {
        var m = /^([^:\n]{1,30}):\s*(.*)$/.exec(line); if (!m) return '<p class="nar">' + esc(line) + '</p>';
        var i = spk.indexOf(m[1].trim()); if (i < 0) { spk.push(m[1].trim()); i = spk.length - 1; }
        return '<div class="n-line ' + (i % 2 ? 'r' : 'l') + '"><small>' + esc(m[1]) + '</small><span>' + esc(m[2]) + '</span></div>';
      }).join('') || '<p class="muted">Belum ada percakapan. Tulis satu baris per ucapan, contoh: Raya: Halo.</p>';
    } else if (t === 'pov') { var c = ch(n.povId); inner = '<div class="n-pov">' + avatar(c, 28) + '<span>Sudut pandang <b>' + esc(c.name) + '</b></span></div>' + paras(b); }
    else if (t === 'pembuka') inner = '<div class="n-scene">' + (n.place ? '<span>📍 ' + esc(n.place) + '</span>' : '') + (n.whenText ? '<span>🕒 ' + esc(n.whenText) + '</span>' : '') + '</div>' + paras(b);
    else if (t === 'monolog') inner = '<div class="n-mono">' + paras(b) + '</div>';
    else if (t === 'waktu') inner = '<div class="n-card"><div>📍 <b>' + esc(n.place || 'Tempat belum diisi') + '</b></div><div>🕒 <b>' + esc(n.whenText || 'Waktu belum diisi') + '</b></div></div>' + paras(b);
    else inner = paras(b);
    return tag + inner;
  }
  function notesApp(v) {
    var au = NT.au(), n = NT.get('notes', v.sel);
    if (n) return { pf: 'notes', html: app('notes', { head: head(esc(n.title || 'Tanpa judul'), { back: true }), body: '<div class="note-page"><h2>' + esc(n.title || 'Tanpa judul') + '</h2>' + noteHtml(n) + '</div>' }) };
    var ns = NT.col('notes');
    var body = ns.length ? ns.map(function (x) { return '<button type="button" class="note-card" data-act="p:open" data-id="' + x.id + '"><b>' + esc(x.title || 'Tanpa judul') + '</b><small>' + esc((x.body || '').replace(/\s+/g, ' ').slice(0, 70)) + '</small></button>'; }).join('') : mini('Belum ada Notes cerita.<br>Buat Notes pertama dari editor.');
    return { pf: 'notes', html: app('notes', { head: head('Notes'), body: '<h4 class="sect">' + esc(au ? au.title : '') + '</h4>' + body }) };
  }
  function contactsApp(v) {
    var c = NT.get('characters', v.sel);
    if (c) {
      var rels = [['ig', 'Instagram'], ['tt', 'TikTok'], ['x', 'X'], ['fb', 'Facebook']].map(function (p) { var r = relOf(c, p[0]); return '<div class="kv"><span>' + p[1] + '</span><b>' + (r === 'following' ? 'Mengikuti' : r === 'unfollowed' ? 'Berhenti mengikuti' : 'Belum diikuti') + '</b></div>'; }).join('');
      var body = '<div class="prof center">' + avatar(c, 96) + '<b class="big">' + esc(c.name) + '</b><div class="muted">@' + esc(c.username) + (c.pronouns ? ' · ' + esc(c.pronouns) : '') + '</div><p class="bio">' + NT.nl2br(c.bio) + '</p></div><div class="kv-box"><h5>Informasi singkat</h5><p>' + NT.nl2br(c.info || 'Belum diisi.') + '</p><h5>Angka profil</h5><div class="kv"><span>Pengikut</span><b>' + fmtCount(c.followers) + '</b></div><div class="kv"><span>Mengikuti</span><b>' + fmtCount(c.following) + '</b></div><div class="kv"><span>Privasi</span><b>' + (c.isPrivate ? 'Privat' : 'Publik') + '</b></div>' + rels + '</div>';
      return { pf: 'contacts', html: app('contacts', { head: head('Kartu Tokoh', { back: true }), body: body }) };
    }
    var cs = NT.col('characters'), q = (v.q || '').toLowerCase();
    cs = cs.filter(function (x) { return !q || x.name.toLowerCase().indexOf(q) >= 0 || x.username.toLowerCase().indexOf(q) >= 0; });
    return { pf: 'contacts', html: app('contacts', { head: head('Tokoh'), body: search('Cari tokoh') + (cs.length ? cs.map(function (x) { return '<button type="button" class="crow" data-act="p:open" data-id="' + x.id + '">' + avatar(x, 46) + '<span class="cmain"><span class="ctop"><b>' + esc(x.name) + '</b></span><span class="cbot"><span class="snip">@' + esc(x.username) + '</span></span></span></button>'; }).join('') : mini('Belum ada tokoh.<br>Buat tokoh pertama dari editor.')) }) };
  }
  /* ---------- layar utama dan layar kunci (meniru susunan iPhone pada gambar referensi) ---------- */
  var DOW = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], DOWS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  function pfUnread(pf) { return NT.col('chats').filter(function (c) { return c.platform === pf; }).reduce(function (n, c) { return n + (Number(c.unread) || 0); }, 0); }
  // Memilih warna teks yang terbaca di atas wallpaper: 'w' = putih, 'd' = cokelat tua
  function wallFor(wp, theme) {
    if (!wp) return { html: '<div class="wall def"></div>', ink: theme === 'dark' ? 'w' : 'd' };
    var a = Number(wp.overlayAmt) || 0, ov = wp.overlay, ink;
    if (ov === 'dark' && a >= 35) ink = 'w'; else if (ov === 'light' && a >= 35) ink = 'd';
    else if (wp.type !== 'image') ink = isLight(wp.color) ? 'd' : 'w'; else ink = 'w';
    return { html: '<div class="wall" style="' + esc(NT.wpCss(wp)) + '"></div>', ink: ink };
  }
  function appIcon(o) {
    var da = ''; Object.keys(o.data || {}).forEach(function (k) { da += ' data-' + k + '="' + esc(o.data[k]) + '"'; });
    return '<button type="button" class="hs-app ' + (o.cls || '') + '" data-act="' + o.act + '"' + da + '><span class="hs-ic" style="background:' + o.bg + '">' + o.glyph + (o.badge ? '<em class="hs-badge">' + o.badge + '</em>' : '') + '</span>' + (o.noLabel ? '' : '<small>' + esc(o.label) + '</small>') + '</button>';
  }
  var G = {
    wa: '<span class="g-emoji">💬</span>', ig: '<span class="g-emoji">📷</span>', tt: '<span class="g-emoji">🎵</span>', x: '<span class="g-emoji">✖️</span>', fb: '<span class="g-emoji">👥</span>', dc: '<span class="g-emoji">🎮</span>'
  };
  var PFBG = { wa: '#bfe3cf', ig: '#f9c6d6', tt: '#e6cfc4', x: '#d9cbc5', fb: '#c9d6ec', dc: '#d3d1f0' };
  function socialIcon(pf, o) { o = o || {}; var n = pfUnread(pf); return appIcon({ act: 'p:app', data: { p: pf }, bg: PFBG[pf], glyph: G[pf], label: NT.PLAT[pf].name.split(' ')[0], badge: n > 0 ? n : 0, noLabel: o.noLabel }); }
  function ring(pct, size, stroke, color) {
    var r = (size - stroke) / 2, c = 2 * Math.PI * r;
    return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 ' + size + ' ' + size + '" aria-hidden="true"><circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="' + color + '" stroke-opacity=".25" stroke-width="' + stroke + '"/><circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="' + color + '" stroke-width="' + stroke + '" stroke-linecap="round" stroke-dasharray="' + (c * pct / 100).toFixed(1) + ' ' + c.toFixed(1) + '" transform="rotate(-90 ' + size / 2 + ' ' + size / 2 + ')"/></svg>';
  }
  var DECO = {
    cal: function (dt) { return '<span class="ic-cal"><i>' + DOWS[dt.getDay()].toUpperCase() + '</i><b>' + dt.getDate() + '</b></span>'; },
    photos: '<span class="g-emoji" style="font-size:34px">🌸</span>',
    camera: '<svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><rect x="3" y="9" width="28" height="19" rx="5" fill="#2b2b2e"/><circle cx="17" cy="18.5" r="6" fill="#d9d9de"/><circle cx="17" cy="18.5" r="3.5" fill="#2b2b2e"/><rect x="21" y="6" width="7" height="3" rx="1.5" fill="#2b2b2e"/></svg>',
    clock: '<svg width="46" height="46" viewBox="0 0 46 46" aria-hidden="true"><circle cx="23" cy="23" r="20" fill="#fff"/><line x1="23" y1="23" x2="23" y2="10" stroke="#222" stroke-width="2.4" stroke-linecap="round"/><line x1="23" y1="23" x2="32" y2="27" stroke="#222" stroke-width="2.4" stroke-linecap="round"/><line x1="23" y1="23" x2="14" y2="31" stroke="#f08a2b" stroke-width="1.4" stroke-linecap="round"/><circle cx="23" cy="23" r="1.8" fill="#222"/></svg>',
    gear: '<span class="g-emoji" style="font-size:34px">⚙️</span>',
    safari: '<svg width="44" height="44" viewBox="0 0 44 44" aria-hidden="true"><circle cx="22" cy="22" r="16" fill="#e8f2ff" stroke="#3b8ef0" stroke-width="3"/><polygon points="22,10 26,22 22,34 18,22" fill="#ee5a5a"/><polygon points="22,34 18,22 22,10" fill="#fff" opacity=".0"/><polygon points="10,22 22,18 34,22 22,26" fill="#3b8ef0" opacity=".85"/></svg>',
    phone: '<svg width="32" height="32" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.58 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.58 3.6a1 1 0 0 1-.25 1z"/></svg>'
  };
  function homeScreen() {
    var v = V(), d = NT.display(), theme = NT.resolveTheme(d.theme), au = NT.au();
    var preview = (v.section === 'settings' && v.tab === 'wallpaper' && NT.get('wallpapers', v.sel)) || NT.get('wallpapers', d.homeWp);
    var w = wallFor(preview, theme), dt = new Date();
    var wa = pfUnread('wa'), batPct = d.battery;
    var widgets = '<div class="widgets"><div><div class="wg wg-bat"><span class="wg-ring">' + ring(batPct, 56, 7, '#3fae5c') + '<span class="wg-ph">' + icon('phone', 18) + '</span></span><b>' + batPct + ' %</b></div><p class="wg-l">Baterai</p></div>' +
      '<div><div class="wg wg-cal"><div><em>' + DOW[dt.getDay()].toUpperCase() + '</em><b>' + dt.getDate() + '</b></div><span>Tidak ada acara lagi hari ini</span></div><p class="wg-l">Kalender</p></div></div>';
    var deco = function (key, label, bg, glyph) { return appIcon({ act: 'p:deco', bg: bg, glyph: glyph, label: label }); };
    var row1 = deco('cal', 'Kalender', '#fff', DECO.cal(dt)) + deco('photos', 'Foto', '#fff', DECO.photos) + deco('camera', 'Kamera', 'linear-gradient(#e4e4e8,#b9b9c0)', DECO.camera) + deco('clock', 'Jam', '#111', DECO.clock);
    var folder = '<button type="button" class="hs-app" data-act="p:folder" aria-label="Buka folder social"><span class="hs-ic folder"><i style="background:#f9c6d6">📷</i><i style="background:#c9d6ec">👥</i><i style="background:#d9cbc5">✖️</i><i style="background:#e6cfc4">🎵</i><i style="background:#d3d1f0">🎮</i><i></i></span><small>social</small></button>';
    var row2 = appIcon({ act: 'p:app', data: { p: 'notes' }, bg: '#fbe9a8', glyph: '<span class="g-emoji">📝</span>', label: 'Notes' }) + appIcon({ act: 'p:settings', bg: 'linear-gradient(#d4d4d9,#9c9ca4)', glyph: DECO.gear, label: 'Pengaturan' }) + folder + appIcon({ act: 'p:app', data: { p: 'contacts' }, bg: '#fcd5df', glyph: '<span class="g-emoji">🧑</span>', label: 'Tokoh' });
    var dock = appIcon({ act: 'p:app', data: { p: 'wa', tab: 'calls' }, bg: '#35c759', glyph: DECO.phone, label: 'Telepon', noLabel: true }) + appIcon({ act: 'p:deco', bg: '#fff', glyph: DECO.safari, label: 'Safari', noLabel: true }) + socialIcon('wa', { noLabel: true }) + socialIcon('ig', { noLabel: true });
    var fo = '';
    if (NT.sim.folder) fo = '<div class="overlay folder" data-act="p:folder"><div class="folder-card"><b>social</b><div class="folder-grid">' + ['ig', 'tt', 'x', 'fb', 'dc'].map(function (k) { return socialIcon(k); }).join('') + '</div></div></div>';
    var html = w.html + '<div class="hs hs-ink-' + w.ink + '">' + widgets + '<div class="hs-grid">' + row1 + row2 + '</div><div class="dock">' + dock + '</div></div>' + fo;
    return { pf: 'home', cls: 'wallscr', ink: w.ink, html: html };
  }
  function lockScreen() {
    var d = NT.display(), theme = NT.resolveTheme(d.theme), au = NT.au(), dt = new Date();
    var w = wallFor(NT.get('wallpapers', d.lockWp), theme), clock = ((au && au.settings && au.settings.clock) || '09:41').replace(':', '.');
    // notifikasi: pesan WhatsApp terbaru dari tokoh lain
    var chats = {}; NT.col('chats').filter(function (c) { return c.platform === 'wa'; }).forEach(function (c) { chats[c.id] = c; });
    var ms = NT.col('messages').filter(function (m) { var c = chats[m.chatId]; return c && m.senderId !== (c.viewerId || (c.memberIds || [])[0]) && m.style !== 'sistem' && m.style !== 'dihapus'; })
      .sort(function (a, b) { return ((a.date || '') + (a.time || '')) < ((b.date || '') + (b.time || '')) ? -1 : 1; }).slice(-3).reverse();
    var notifs = ms.length ? ms.map(function (m, i) {
      var s = ch(m.senderId);
      return '<div class="notif ' + (i === 2 ? 'peek' : '') + '"><span class="n-av">' + avatar(s, 38) + '<i class="n-wa">' + icon('chat', 10) + '</i></span><span class="n-t"><b>' + esc(s.name) + '</b><span>' + esc(m.text || '📷 Foto') + '</span></span><time>sekarang</time></div>';
    }).join('') : '<div class="notif empty-n"><span class="n-t"><b>Belum ada notifikasi</b><span>Pesan WhatsApp dari tokoh lain akan muncul di sini.</span></span></div>';
    var note = NT.col('igNotes').filter(function (n) { return n.song; })[0], music = '';
    if (note) music = '<div class="music"><div class="mu-top">' + avatar(ch(note.ownerId), 56) + '<span class="mu-t"><b>' + esc(note.song) + '</b><span>' + esc(note.singer || 'Penyanyi fiktif') + '</span></span>' + icon('music', 18) + '</div><div class="mu-bar"><small>1.12</small><i><u></u></i><small>-2.07</small></div><div class="mu-ctl"><svg width="30" height="22" viewBox="0 0 30 22" fill="currentColor" aria-hidden="true"><polygon points="15,2 15,20 2,11"/><polygon points="28,2 28,20 15,11"/></svg><svg width="22" height="26" viewBox="0 0 22 26" fill="currentColor" aria-hidden="true"><rect x="2" y="2" width="6" height="22" rx="2"/><rect x="14" y="2" width="6" height="22" rx="2"/></svg><svg width="30" height="22" viewBox="0 0 30 22" fill="currentColor" aria-hidden="true"><polygon points="15,2 15,20 28,11"/><polygon points="2,2 2,20 15,11"/></svg></div><p class="mu-tag">Lagu hanyalah bagian cerita, bukan pemutar sungguhan.</p></div>';
    var html = w.html + '<div class="lock"><p class="lk-date">' + DOWS[dt.getDay()] + ' ' + dt.getDate() + ' <span>☀</span> 29°</p><div class="lk-clock" aria-label="Jam ' + esc(clock) + '">' + esc(clock) + '</div>' +
      '<div class="lk-w"><span class="lk-ring">' + ring(d.battery, 64, 5, 'currentColor') + '<i>' + icon('phone', 20) + '</i></span><span class="lk-ring plain"><i>' + icon('music', 24) + '</i></span></div>' + music +
      '<div class="notifs"><div class="notif-h"><b>WhatsApp</b><span class="pillx">Lihat lebih sedikit</span></div>' + notifs + '</div>' +
      '<div class="lk-btns"><span aria-hidden="true">' + icon('sun', 22) + '</span><span aria-hidden="true">' + icon('image', 22) + '</span></div></div>';
    return { pf: 'lock', cls: 'wallscr lockscr', ink: w.ink, html: html };
  }
  function screenSpec() {
    var v = V();
    if (NT.sim.lock) return lockScreen();
    if (v.section === 'characters') return contactsApp(v);
    if (v.section === 'notes') return notesApp(v);
    if (v.section === 'settings') return homeScreen();
    if (!v.platform) return homeScreen();
    return ({ wa: waScreen, ig: igScreen, tt: ttScreen, x: xScreen, fb: fbScreen, dc: dcScreen })[v.platform](v);
  }

  /* ---------- tampilkan ke layar ---------- */
  NT.renderPhone = function () {
    var host = document.getElementById('phone-host'); if (!host) return;
    var v = V(), old = host.querySelector('.app-body');
    var prevTop = old ? old.scrollTop : 0, wasBottom = old ? (old.scrollHeight - old.scrollTop - old.clientHeight < 60) : false;
    NT.inPhone = true; var spec; try { spec = screenSpec(); } finally { NT.inPhone = false; }
    var key = [v.section, v.platform, v.tab, v.sel, v.sel2, NT.sim.lock].join('|'), same = key === host.dataset.key, msgChanged = String(v.msg) !== host.dataset.msg;
    host.dataset.key = key; host.dataset.msg = String(v.msg);
    NT.inPhone = true; try { host.innerHTML = shell(spec); } finally { NT.inPhone = false; }
    var body = host.querySelector('.app-body');
    if (body) {
      var hl = body.querySelector('.hl'), sel = body.querySelector('[data-sel]'), target = (msgChanged && hl) ? hl : (!same ? sel : null);
      if (target) body.scrollTop = Math.max(0, target.offsetTop - (body.clientHeight - target.offsetHeight) / 2);
      else if (same) body.scrollTop = (spec.stick && wasBottom) ? body.scrollHeight : prevTop;
      else if (spec.stick) body.scrollTop = body.scrollHeight;
    }
    NT.fitPhone();
  };
  var PW = 390, PH = 800;
  NT.fitPhone = function () {
    var host = document.getElementById('phone-host'); if (!host) return;
    var wrap = host.querySelector('.phone-wrap'), phone = host.querySelector('.phone'), stage = host.parentElement; if (!wrap || !stage) return;
    var k = Math.min(1, (stage.clientWidth - 12) / PW, (stage.clientHeight - 12) / PH);
    if (!(k > 0.2)) k = 0.2;
    wrap.style.width = Math.round(PW * k) + 'px'; wrap.style.height = Math.round(PH * k) + 'px'; phone.style.transform = 'scale(' + k + ')';
  };
  window.addEventListener('resize', function () { NT.fitPhone(); });

  /* ---------- interaksi di dalam ponsel ---------- */
  function guard(id) { if (!NT.isReal('posts', id) && !NT.isReal('characters', id)) { NT.toast('Simpan dulu isi formulirnya, baru bisa dicoba di ponsel.', 'warn'); return false; } return true; }
  NT.act('p:home', function () {
    NT.sim.call = null;
    if (V().section === 'settings') { NT.sim.lock = false; NT.sim.folder = false; NT.refreshPreview(); return; } // tetap di panel Tampilan
    NT.go({ section: 'social', platform: null, tab: null });
  });
  NT.act('p:lock', function () { NT.stopCall(); NT.sim.lock = !NT.sim.lock; NT.sim.folder = false; NT.refreshPreview(); });
  NT.act('p:folder', function () { NT.sim.folder = !NT.sim.folder; NT.renderPhone(); });
  NT.act('p:deco', function () { NT.toast('Ikon ini hanya hiasan layar ponsel. Pilih WhatsApp, Instagram, Notes, atau aplikasi cerita lainnya.', 'ok'); });
  NT.act('p:settings', function () { NT.go({ section: 'settings', tab: 'display' }); });
  NT.act('p:app', function (el) {
    var p = el.dataset.p;
    if (p === 'notes') NT.go({ section: 'notes' }); else if (p === 'contacts') NT.go({ section: 'characters' });
    else { var patch = { section: 'social', platform: p }; if (el.dataset.tab) patch.tab = el.dataset.tab; NT.go(patch); }
  });
  NT.act('p:tab', function (el) { NT.go({ tab: el.dataset.tab, sel: null, sel2: null, msg: null }); });
  NT.act('p:open', function (el) { NT.go({ sel: el.dataset.id, msg: null }); });
  NT.act('p:open-post', function (el) { NT.go({ tab: 'home', sel: el.dataset.id, msg: null }); });
  NT.act('p:back', function () { var v = V(); if (v.sel2) NT.go({ sel2: null, msg: null }); else NT.go({ sel: null, msg: null }); });
  NT.act('p:profile', function (el) { NT.go({ tab: 'profile', sel: el.dataset.id, msg: null }); });
  NT.act('p:server', function (el) { NT.go({ sel: el.dataset.id, sel2: null, msg: null }); });
  NT.act('p:channel', function (el) { NT.go({ sel2: el.dataset.id, msg: null }); });
  NT.act('p:igtab', function (el) { V().igTab = el.dataset.t; NT.refresh(); });
  NT.act('p:xptab', function (el) { V().xpTab = el.dataset.t; NT.refresh(); });
  NT.act('p:xtab', function (el) { V().xTab = el.dataset.t; NT.refresh(); });
  NT.act('p:live', function () { NT.sim.live = !NT.sim.live; NT.renderPhone(); });
  NT.act('p:like', function (el) {
    var p = NT.get('posts', el.dataset.id); if (!p || !guard(p.id)) return;
    NT.update('posts', p.id, { liked: !p.liked, likes: Math.max(0, (Number(p.likes) || 0) + (p.liked ? -1 : 1)) }); NT.refresh();
  });
  NT.act('p:repost', function (el) {
    var p = NT.get('posts', el.dataset.id); if (!p || !guard(p.id)) return;
    NT.update('posts', p.id, { reposted: !p.reposted, reposts: Math.max(0, (Number(p.reposts) || 0) + (p.reposted ? -1 : 1)) }); NT.refresh();
  });
  NT.act('p:react', function (el) { // Facebook: tidak ada -> suka -> hati -> tidak ada
    var p = NT.get('posts', el.dataset.id); if (!p || !guard(p.id)) return;
    var likes = Number(p.likes) || 0, hearts = Number(p.hearts) || 0, r = p.reacted || '', next;
    if (r === '') { next = 'suka'; likes++; } else if (r === 'suka') { next = 'hati'; likes = Math.max(0, likes - 1); hearts++; } else { next = ''; hearts = Math.max(0, hearts - 1); }
    NT.update('posts', p.id, { reacted: next, likes: likes, hearts: hearts }); NT.refresh();
  });
  NT.act('p:follow', function (el) {
    var c = NT.get('characters', el.dataset.id); if (!c || !guard(c.id)) return;
    var rel = Object.assign({ ig: 'none', tt: 'none', x: 'none', fb: 'none' }, c.rel), pf = el.dataset.plat, now = rel[pf] === 'following';
    rel[pf] = now ? 'unfollowed' : 'following';
    NT.update('characters', c.id, { rel: rel, followers: Math.max(0, (Number(c.followers) || 0) + (now ? -1 : 1)) });
    NT.toast(now ? 'Berhenti mengikuti ' + c.name + '.' : 'Sekarang mengikuti ' + c.name + '.'); NT.refresh();
  });
  NT.act('p:call', function (el) { NT.stopCall(); NT.sim.call = { charId: el.dataset.id, kind: el.dataset.kind, callId: el.dataset.call || '' }; NT.renderPhone(); });
  NT.stopCall = function () { clearInterval(NT.sim.timer); clearTimeout(NT.sim.ring); NT.sim.timer = null; NT.sim.call = null; };
  NT.act('p:arch', function () { var v = V(); v.showArch = !v.showArch; NT.refresh(); });
  NT.act('p:callend', function () { NT.stopCall(); NT.renderPhone(); });
})();
