/* store.js - penyimpanan data needtalk (localStorage) + operasi CRUD.
   Semua konten disimpan DI DALAM tiap AU (au.data), jadi tidak pernah tercampur antar-AU. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT;
  var KEY = 'needtalk.data.v1';
  NT.GUEST_KEY = 'needtalk.data.v1';
  NT.useStorage = function (k) { KEY = k; memoryOnly = false; };
  NT.storageKey = function () { return KEY; };
  var COLS = ['characters', 'chats', 'messages', 'posts', 'comments', 'stories', 'notes', 'igNotes',
    'servers', 'channels', 'wchannels', 'wcposts', 'calls', 'wallpapers', 'highlights', 'lives', 'livecomments'];
  // Jika induk dihapus/digandakan, anak-anaknya ikut: [koleksi anak, kolom penghubung]
  var CHILDREN = {
    chats: [['messages', 'chatId']],
    channels: [['messages', 'chatId']],
    servers: [['channels', 'serverId']],
    posts: [['comments', 'postId']],
    wchannels: [['wcposts', 'channelId']],
    lives: [['livecomments', 'liveId']]
  };
  var CHILD_LABEL = { messages: 'pesan', comments: 'komentar', channels: 'kanal', wcposts: 'postingan saluran', livecomments: 'komentar Live' };

  var db = { version: 1, activeAuId: null, onboarded: false, aus: [] };
  var lastGood = '';
  var memoryOnly = false;
  var draftOn = null;

  NT.COLS = COLS;
  NT.draft = null; // draf formulir yang sedang diisi (supaya pratinjau ikut berubah)
  var pad = function (n) { return String(n).padStart(2, '0'); };
  NT.uid = function (p) { return (p || 'id') + '_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7); };
  NT.today = function () {
    var d = new Date();
    return { date: d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()), time: pad(d.getHours()) + ':' + pad(d.getMinutes()) };
  };
  function emptyData() { var d = {}; COLS.forEach(function (c) { d[c] = []; }); return d; }
  function normalize() {
    if (!db || !Array.isArray(db.aus)) throw new Error('bentuk data salah');
    db.aus.forEach(function (a) {
      a.data = a.data || {};
      COLS.forEach(function (c) { if (!Array.isArray(a.data[c])) a.data[c] = []; });
      a.settings = a.settings || { clock: '09:41' };
    });
    if (db.activeAuId && !db.aus.some(function (a) { return a.id === db.activeAuId; })) db.activeAuId = null;
  }

  /* ---------- muat & simpan ---------- */
  NT.load = function () {
    var raw = null;
    try { raw = localStorage.getItem(KEY); } catch (e) { memoryOnly = true; }
    if (raw) {
      try { db = JSON.parse(raw); normalize(); lastGood = raw; return 'ok'; }
      catch (e) {
        try { localStorage.setItem(KEY + '.rusak', raw); } catch (_) {}
        db = { version: 1, activeAuId: null, onboarded: false, aus: [] }; lastGood = ''; return 'rusak';
      }
    }
    db = { version: 1, activeAuId: null, onboarded: false, aus: [NT.makeSampleAu()] };
    persist();
    return 'baru';
  };
  NT.isMemoryOnly = function () { return memoryOnly; };
  // Untuk akun: muat salinan lokal (cache) tanpa membuat contoh AU. Mengembalikan true jika ada.
  NT.loadCache = function () {
    var raw = null; try { raw = localStorage.getItem(KEY); } catch (e) { memoryOnly = true; }
    db = { version: 1, activeAuId: null, onboarded: false, aus: [] }; lastGood = '';
    if (!raw) return false;
    try { db = JSON.parse(raw); normalize(); lastGood = raw; return true; }
    catch (e) { db = { version: 1, activeAuId: null, onboarded: false, aus: [] }; return false; }
  };
  NT.readLocal = function (key) { try { var r = localStorage.getItem(key); return r ? JSON.parse(r) : null; } catch (e) { return null; } };
  NT.clearLocal = function (key) { try { localStorage.removeItem(key); } catch (e) {} };
  // Gabungkan AU dari server dengan salinan lokal: yang updatedAt-nya lebih baru menang
  NT.mergeRemote = function (remote) {
    var map = {}; db.aus.forEach(function (a) { map[a.id] = a; });
    var out = remote.map(function (r) { var l = map[r.id]; delete map[r.id]; return (l && (l.updatedAt || 0) > (r.updatedAt || 0)) ? l : r; });
    var onlyLocal = Object.keys(map).map(function (k) { return map[k]; }); // belum sempat terkirim
    db.aus = onlyLocal.concat(out); normalize(); persist();
  };
  NT.seedSample = function () { db.aus = [NT.makeSampleAu()]; persist(); };
  NT.importAus = function (list) { list.forEach(function (a) { db.aus.push(a); }); normalize(); persist(); };
  function persist() {
    try {
      var s = JSON.stringify(db);
      if (!memoryOnly) localStorage.setItem(KEY, s);
      lastGood = s; if (NT.syncSoon) NT.syncSoon(); return true;
    } catch (e) {
      if (lastGood) { try { db = JSON.parse(lastGood); } catch (_) {} } // batalkan perubahan yang gagal disimpan
      return false;
    }
  }
  function commit(a, result) {
    if (a) a.updatedAt = Date.now();
    if (persist()) return result === undefined ? true : result;
    if (NT.toast) NT.toast('Belum bisa menyimpan. Penyimpanan peramban mungkin penuh. Coba pakai foto yang lebih kecil, atau ekspor datamu lalu hapus konten lama.', 'error');
    return null;
  }
  NT.save = function () { return commit(null, true); };
  /* ---------- pengaturan Tampilan (disimpan per AU di au.settings.display) ---------- */
  NT.DISPLAY_DEFAULT = { theme: 'light', accent: 'pink', avatarShape: 'bulat', avatarScale: 100, textScale: 100, statusbar: 'normal', battery: 80, camera: 'notch', homeWp: '', lockWp: '' };
  NT.display = function () {
    var a = NT.au(); return Object.assign({}, NT.DISPLAY_DEFAULT, (a && a.settings && a.settings.display) || {});
  };
  var saveTimer = null;
  // defer=true dipakai untuk slider: ubah di memori dulu, simpan sesaat kemudian
  NT.setDisplay = function (patch, defer) {
    var a = NT.au(); if (!a) return null;
    a.settings.display = Object.assign({}, a.settings.display || {}, patch);
    if (defer) { clearTimeout(saveTimer); saveTimer = setTimeout(function () { commit(a, true); }, 350); return true; }
    return commit(a, true);
  };
  NT.resetDisplay = function () {
    var a = NT.au(); a.settings.display = {}; a.settings.clock = '09:41'; return commit(a, true);
  };
  NT.usage = function () { try { return JSON.stringify(db).length; } catch (e) { return 0; } };

  /* ---------- akses data ---------- */
  NT.db = function () { return db; };
  NT.aus = function () { return db.aus; };
  NT.au = function () { return db.aus.find(function (a) { return a.id === db.activeAuId; }) || null; };
  NT.setActive = function (id) { db.activeAuId = id; persist(); };
  NT.isOnboarded = function () { return !!db.onboarded; };
  NT.setOnboarded = function () { db.onboarded = true; persist(); };
  // NT.col memakai "draf" bila ada: item yang sedang diedit tampil apa adanya di pratinjau
  NT.col = function (name) {
    var a = NT.au(); if (!a) return [];
    var arr = a.data[name], d = NT.draft;
    if (d && d.col === name) {
      var i = arr.findIndex(function (x) { return x.id === d.id; });
      if (i >= 0) { var c = arr.slice(); c[i] = Object.assign({}, arr[i], d.values, { id: d.id }); return c; }
      return arr.concat([Object.assign({}, d.values, { id: d.id })]);
    }
    return arr;
  };
  NT.get = function (name, id) { if (!id) return null; return NT.col(name).find(function (x) { return x.id === id; }) || null; };
  NT.isReal = function (name, id) { var a = NT.au(); return !!(a && a.data[name].some(function (x) { return x.id === id; })); };

  /* ---------- CRUD ---------- */
  NT.add = function (name, obj) {
    var a = NT.au(); var item = Object.assign({}, obj, { id: NT.uid(name.slice(0, 2)) });
    a.data[name].push(item); return commit(a, item);
  };
  NT.update = function (name, id, patch) {
    var a = NT.au(); var it = a && a.data[name].find(function (x) { return x.id === id; });
    if (!it) return null;
    Object.assign(it, patch); return commit(a, it);
  };
  function collect(a, name, id, out) {
    var arr = a.data[name]; var i = arr.findIndex(function (x) { return x.id === id; });
    if (i < 0) return;
    out.push({ name: name, item: arr[i], index: i });
    (CHILDREN[name] || []).forEach(function (rel) {
      a.data[rel[0]].filter(function (x) { return x[rel[1]] === id; }).forEach(function (ch) { collect(a, rel[0], ch.id, out); });
    });
  }
  // ringkasan isi yang ikut terhapus, contoh: {messages: 12}
  NT.childInfo = function (name, id) {
    var out = [], c = {}; collect(NT.au(), name, id, out);
    out.slice(1).forEach(function (o) { c[o.name] = (c[o.name] || 0) + 1; });
    var parts = Object.keys(c).map(function (k) { return c[k] + ' ' + (CHILD_LABEL[k] || k); });
    return parts.join(', ');
  };
  NT.remove = function (name, id) {
    var a = NT.au(), list = []; collect(a, name, id, list);
    if (!list.length) return null;
    list.forEach(function (o) {
      var arr = a.data[o.name]; var i = arr.findIndex(function (x) { return x.id === o.item.id; });
      if (i >= 0) arr.splice(i, 1);
    });
    return commit(a, { auId: a.id, list: list });
  };
  NT.restore = function (snap) {
    var a = db.aus.find(function (x) { return x.id === snap.auId; }); if (!a) return null;
    snap.list.slice().sort(function (p, q) { return p.index - q.index; }).forEach(function (o) {
      var arr = a.data[o.name]; arr.splice(Math.min(o.index, arr.length), 0, o.item);
    });
    return commit(a, true);
  };
  function dup(a, name, id, over, afterOriginal) {
    var arr = a.data[name]; var i = arr.findIndex(function (x) { return x.id === id; });
    var copy = JSON.parse(JSON.stringify(arr[i])); copy.id = NT.uid(name.slice(0, 2)); Object.assign(copy, over || {});
    if (afterOriginal) arr.splice(i + 1, 0, copy); else arr.push(copy);
    (CHILDREN[name] || []).forEach(function (rel) {
      a.data[rel[0]].filter(function (x) { return x[rel[1]] === id; }).forEach(function (ch) {
        var o = {}; o[rel[1]] = copy.id; dup(a, rel[0], ch.id, o, false);
      });
    });
    return copy;
  }
  NT.duplicate = function (name, id) {
    var a = NT.au(); if (!a.data[name].some(function (x) { return x.id === id; })) return null;
    var copy = dup(a, name, id, {}, true);
    if (copy.name) copy.name += ' (salinan)';
    else if (copy.title) copy.title += ' (salinan)';
    if (name === 'characters' && copy.username) copy.username += '_salinan';
    return commit(a, copy);
  };
  NT.move = function (name, id, dir, pred) {
    var a = NT.au(), arr = a.data[name];
    var idxs = arr.map(function (x, i) { return i; }).filter(function (i) { return !pred || pred(arr[i]); });
    var pos = idxs.findIndex(function (i) { return arr[i].id === id; }), t = pos + dir;
    if (pos < 0 || t < 0 || t >= idxs.length) return false;
    var i1 = idxs[pos], i2 = idxs[t], tmp = arr[i1]; arr[i1] = arr[i2]; arr[i2] = tmp;
    return commit(a, true);
  };
  // Waktu pesan berikutnya: semenit setelah pesan terakhir supaya alur cerita rapi
  NT.nextStamp = function (chatId) {
    var a = NT.au(); var msgs = a ? a.data.messages.filter(function (m) { return m.chatId === chatId; }) : [];
    var last = msgs[msgs.length - 1]; if (!last || !last.time) return NT.today();
    var p = last.time.split(':'); var mins = Math.min(23 * 60 + 59, (+p[0]) * 60 + (+p[1]) + 1);
    return { date: last.date || NT.today().date, time: pad(Math.floor(mins / 60)) + ':' + pad(mins % 60) };
  };

  /* ---------- AU ---------- */
  NT.createAu = function (o) {
    var t = Date.now(), a;
    if (o.sample) { a = NT.makeSampleAu(); a.title = o.title || a.title; a.description = o.description || a.description; }
    else a = { id: NT.uid('au'), title: o.title, description: o.description || '', createdAt: t, updatedAt: t, settings: { clock: '09:41' }, data: emptyData() };
    db.aus.unshift(a); return commit(a, a);
  };
  NT.updateAu = function (id, patch) {
    var a = db.aus.find(function (x) { return x.id === id; }); if (!a) return null;
    Object.assign(a, patch); return commit(a, a);
  };
  NT.removeAu = function (id) {
    var i = db.aus.findIndex(function (x) { return x.id === id; }); if (i < 0) return null;
    var au = db.aus.splice(i, 1)[0]; if (db.activeAuId === id) db.activeAuId = null;
    return commit(null, { au: au, index: i });
  };
  NT.restoreAu = function (s) { db.aus.splice(Math.min(s.index, db.aus.length), 0, s.au); return commit(s.au, true); };
  NT.duplicateAu = function (id) {
    var a = db.aus.find(function (x) { return x.id === id; }); if (!a) return null;
    var c = JSON.parse(JSON.stringify(a)); c.id = NT.uid('au'); c.title += ' (salinan)'; c.createdAt = c.updatedAt = Date.now();
    db.aus.unshift(c); return commit(c, c);
  };
  NT.countContent = function (a) {
    return COLS.reduce(function (n, c) { return n + (c === 'wallpapers' ? 0 : a.data[c].length); }, 0);
  };

  /* ---------- ekspor, impor, atur ulang ---------- */
  function download(name, text) {
    var blob = new Blob([text], { type: 'application/json' });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
    document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 1500);
  }
  NT.exportAll = function () {
    download('needtalk-data-' + NT.today().date + '.json', JSON.stringify({ app: 'needtalk', version: 1, exportedAt: new Date().toISOString(), aus: db.aus }, null, 2));
  };
  NT.exportAu = function (id) {
    var a = db.aus.find(function (x) { return x.id === id; }); if (!a) return;
    var safe = a.title.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '').toLowerCase() || 'au';
    download('needtalk-' + safe + '.json', JSON.stringify({ app: 'needtalk', version: 1, exportedAt: new Date().toISOString(), aus: [a] }, null, 2));
  };
  NT.importText = function (text) {
    var obj; try { obj = JSON.parse(text); } catch (e) { throw new Error('File ini bukan data needtalk yang valid (isinya tidak terbaca).'); }
    var list = Array.isArray(obj.aus) ? obj.aus : (obj && obj.data && obj.title ? [obj] : null);
    if (!list || !list.length) throw new Error('Tidak ada AU di dalam file ini.');
    var added = 0;
    list.forEach(function (src) {
      if (!src || typeof src.title !== 'string' || typeof src.data !== 'object' || !src.data) return;
      var a = { id: src.id || NT.uid('au'), title: src.title, description: String(src.description || ''), createdAt: src.createdAt || Date.now(), updatedAt: Date.now(), settings: src.settings || { clock: '09:41' }, data: emptyData() };
      if (db.aus.some(function (x) { return x.id === a.id; })) a.id = NT.uid('au');
      COLS.forEach(function (c) {
        if (Array.isArray(src.data[c])) a.data[c] = src.data[c].filter(function (x) { return x && typeof x === 'object' && typeof x.id === 'string'; });
      });
      db.aus.unshift(a); added++;
    });
    if (!added) throw new Error('Tidak ada AU yang bisa dibaca di file ini.');
    return commit(null, added);
  };
  NT.resetAll = function () {
    db = { version: 1, activeAuId: null, onboarded: true, aus: [] };
    try { localStorage.removeItem(KEY); } catch (e) {}
    return commit(null, true);
  };
})();
