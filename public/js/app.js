/* app.js - kerangka aplikasi: dashboard, ruang kerja AU, navigasi, dan pengaturan AU. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT, esc = NT.esc, icon = NT.icon;
  var $ = function (id) { return document.getElementById(id); };
  var NAV = [['characters', 'Tokoh', 'users'], ['social', 'Media Sosial', 'phone'], ['notes', 'Notes Cerita', 'file'], ['settings', 'Pengaturan', 'sliders']];
  var mobileTab = 'editor', fullscreen = false;

  NT.view = blankView('social');
  function blankView(section) { return { section: section, platform: null, tab: null, sel: null, sel2: null, msg: null, q: '', sort: 'manual', owner: '', xTab: 'all', lastSender: '' }; }
  NT.notify = function (m) { NT.toast(m, 'ok'); };

  /* tema needtalk (terang/gelap) disimpan di peramban ini, bukan di data AU */
  var appTheme = 'light';
  try { appTheme = localStorage.getItem('needtalk.theme') === 'dark' ? 'dark' : 'light'; } catch (e) {}
  NT.appTheme = function () { return appTheme; };
  function applyTheme() {
    document.documentElement.dataset.theme = appTheme;
    [].forEach.call(document.querySelectorAll('.theme-btn'), function (b) {
      b.innerHTML = icon(appTheme === 'dark' ? 'sun' : 'moon', 20);
      b.setAttribute('aria-label', appTheme === 'dark' ? 'Ganti ke tema terang needtalk' : 'Ganti ke tema gelap needtalk');
    });
  }
  function themeBtn() { return '<button type="button" class="icon-btn theme-btn" data-act="toggle-theme" aria-label="Ganti tema needtalk"></button>'; }
  NT.act('toggle-theme', function () {
    appTheme = appTheme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('needtalk.theme', appTheme); } catch (e) {}
    applyTheme(); if (NT.au() && NT.renderPhone) NT.renderPhone();
  });

  /* ---------- navigasi di dalam AU ---------- */
  NT.go = function (patch) {
    var v = NT.view, n = Object.assign({}, patch);
    NT.sim.lock = false; NT.sim.folder = false; // berpindah konten selalu kembali dari layar kunci
    if ('section' in n && n.section !== v.section) {
      Object.assign(v, { sel: null, sel2: null, msg: null, q: '', owner: '' });
      v.tab = n.section === 'settings' ? 'display' : null;
      if (n.section !== 'social') v.platform = null;
    }
    if ('platform' in n && n.platform !== v.platform) {
      Object.assign(v, { sel: null, sel2: null, msg: null, q: '', owner: '', xTab: 'all' });
      v.tab = n.platform ? NT.DEFAULT_TAB[n.platform] : null; NT.stopCall(); NT.sim.live = false;
    }
    if ('tab' in n && n.tab !== v.tab) {
      v.q = ''; v.owner = ''; v.msg = null;
      if (!('sel' in n)) v.sel = null; if (!('sel2' in n)) v.sel2 = null;
      NT.stopCall();
    }
    if (('sel' in n) && n.sel !== v.sel) { v.msg = null; if (!('sel2' in n)) v.sel2 = null; NT.stopCall(); }
    Object.assign(v, n);
    NT.refresh();
  };

  /* ---------- gambar ulang tampilan ---------- */
  function keepFocus(fn) {
    var a = document.activeElement, key = a && a.dataset && a.dataset.keep, s = null, e = null;
    if (key) { try { s = a.selectionStart; e = a.selectionEnd; } catch (x) {} }
    fn();
    var want = NT.focusKey || key; NT.focusKey = null;
    if (want) {
      var el = document.querySelector('[data-keep="' + want + '"]');
      if (el) { el.focus(); if (s != null && el.setSelectionRange && !NT.focusKey) { try { el.setSelectionRange(s, e); } catch (x) {} } }
    }
  }
  NT.refreshPreview = function () { NT.renderPhone(); updatePreviewTitle(); };
  NT.refresh = function () {
    if (!NT.au()) { renderDashboard(); return; }
    keepFocus(function () {
      var ed = $('editor-body'); if (ed) { var top = ed.scrollTop; ed.innerHTML = NT.renderEditor(); ed.scrollTop = top; }
      NT.renderPhone();
    });
    renderNavState(); updatePreviewTitle();
  };
  function updatePreviewTitle() {
    var t = $('pv-title'); if (!t) return; var v = NT.view;
    t.textContent = NT.sim.lock ? 'Layar kunci' : v.section === 'notes' ? 'Notes' : v.section === 'characters' ? 'Kartu tokoh' : (v.section === 'social' && v.platform ? NT.PLAT[v.platform].name : 'Layar utama');
    var lb = $('lock-btn'); if (lb) lb.innerHTML = NT.sim.lock ? icon('phone', 16) + ' <span>Layar utama</span>' : icon('lock', 16) + ' <span>Layar kunci</span>';
  }
  function renderNavState() {
    var v = NT.view;
    [].forEach.call(document.querySelectorAll('[data-nav]'), function (b) { var on = b.dataset.nav === v.section; b.classList.toggle('on', on); b.setAttribute('aria-current', on ? 'page' : 'false'); });
    var ws = $('workspace'); if (ws) { ws.dataset.mobile = mobileTab; ws.classList.toggle('fs', fullscreen); }
    [].forEach.call(document.querySelectorAll('[data-mtab]'), function (b) { var on = b.dataset.mtab === mobileTab; b.classList.toggle('on', on); b.setAttribute('aria-selected', on); });
    var fb = $('fs-btn'); if (fb) fb.innerHTML = fullscreen ? icon('minimize', 16) + ' Kembali ke editor' : icon('maximize', 16) + ' Layar penuh';
  }

  /* ---------- dashboard ---------- */
  function greeting() { var h = new Date().getHours(); return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 19 ? 'Selamat sore' : 'Selamat malam'; }
  var auQuery = '';
  function renderDashboard() {
    document.body.dataset.screen = 'dashboard'; fullscreen = false;
    var aus = NT.aus(), q = auQuery.toLowerCase();
    var list = aus.filter(function (a) { return !q || a.title.toLowerCase().indexOf(q) >= 0 || (a.description || '').toLowerCase().indexOf(q) >= 0; });
    var chars = aus.reduce(function (n, a) { return n + a.data.characters.length; }, 0), content = aus.reduce(function (n, a) { return n + NT.countContent(a); }, 0);
    var cards = list.map(function (a) {
      var d = new Date(a.updatedAt || Date.now()), when = d.getDate() + ' ' + ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][d.getMonth()] + ' ' + d.getFullYear();
      var avs = a.data.characters.slice(0, 3).map(function (c) { return NT.avatar(c, 30); }).join('');
      var b = function (act, ic, lbl) { return '<button type="button" class="btn ghost sm" data-act="' + act + '" data-id="' + a.id + '" aria-label="' + lbl + ' ' + esc(a.title) + '">' + icon(ic, 15) + ' ' + lbl + '</button>'; };
      return '<article class="au-card"><div class="au-top"><div class="av-stack">' + (avs || '<span class="av-empty">' + icon('book', 22) + '</span>') + '</div><span class="au-date">Diperbarui ' + when + '</span></div><h3>' + esc(a.title) + '</h3><p>' + esc(a.description || 'Belum ada deskripsi.') + '</p><div class="au-meta"><span>' + NT.countContent(a) + ' konten</span><span>' + a.data.characters.length + ' tokoh</span></div>' +
        '<div class="au-btns"><button type="button" class="btn primary" data-act="open-au" data-id="' + a.id + '">' + icon('right', 16) + ' Buka</button>' + b('edit-au', 'edit', 'Ubah') + b('dup-au', 'copy', 'Buat Salinan') + b('del-au', 'trash', 'Hapus') + '</div></article>';
    }).join('');
    var body = !aus.length ? '<div class="empty big">' + icon('book', 48) + '<h3>Belum ada AU</h3><p>Mulai ceritamu dengan membuat AU pertama. Kamu bisa memakai contoh isi supaya langsung ada gambaran.</p><button type="button" class="btn primary" data-act="new-au">' + icon('plus', 18) + ' Buat AU Baru</button></div>' :
      (aus.length > 4 ? '<label class="search wide">' + icon('search', 16) + '<input type="search" data-input="auq" data-keep="auq" value="' + esc(auQuery) + '" placeholder="Cari judul AU…" aria-label="Cari AU"></label>' : '') + (list.length ? '<div class="au-grid">' + cards + '</div>' : '<div class="empty small">' + icon('search', 30) + '<p>Tidak ada AU yang cocok dengan pencarianmu.</p></div>');
    $('app').innerHTML = '<div class="dash"><header class="dash-head"><button type="button" class="brand brand-btn" data-act="to-landing" aria-label="Ke beranda needtalk">' + logo() + '<b>needtalk</b></button><div class="dash-tools">' + themeBtn() + '<button type="button" class="btn ghost sm" data-act="show-guide">' + icon('book', 16) + ' Panduan</button><button type="button" class="btn ghost sm" data-act="import-pick">' + icon('upload', 16) + ' Impor</button><button type="button" class="btn ghost sm" data-act="export-all"' + (aus.length ? '' : ' disabled') + '>' + icon('download', 16) + ' Ekspor</button></div></header>' +
      '<section class="hero"><div><p class="eyebrow">' + greeting() + ' 👋</p><h1>Mau menulis cerita apa hari ini?</h1><p class="sub">Kamu punya <b>' + aus.length + ' AU</b>, <b>' + chars + ' tokoh</b>, dan <b>' + content + ' konten</b>. ' + (NT.api.user ? 'Semuanya tersimpan di akunmu.' : 'Semuanya tersimpan di peramban ini.') + '</p></div><button type="button" class="btn primary lg" data-act="new-au">' + icon('plus', 20) + ' Buat AU Baru</button></section>' +
      '<section aria-labelledby="au-h"><h2 id="au-h" class="sec-h">AU-mu</h2>' + body + '</section><footer class="foot">needtalk adalah alat menulis cerita fiktif. Tampilannya hanya terinspirasi aplikasi sosial media, bukan aplikasi resmi, dan tidak terhubung ke akun sungguhan.</footer></div>';
    applyTheme();
    var el = document.querySelector('[data-keep="auq"]'); if (el && document.activeElement === document.body && NT.focusKey === 'auq') { el.focus(); NT.focusKey = null; }
  }
  NT.logoHtml = function () { return logo(); };
  NT.applyTheme = function () { applyTheme(); };
  function logo() { return '<span class="logo-mark" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 32 32"><rect width="32" height="32" rx="10" fill="#f4a8bd"/><path d="M9 10.5A3.5 3.5 0 0 1 12.5 7h7A3.5 3.5 0 0 1 23 10.5v5a3.5 3.5 0 0 1-3.5 3.5H15l-4 3.5V19a3.5 3.5 0 0 1-2-3z" fill="#fff"/><circle cx="13" cy="13" r="1.2" fill="#6b3f2e"/><circle cx="16" cy="13" r="1.2" fill="#6b3f2e"/><circle cx="19" cy="13" r="1.2" fill="#6b3f2e"/></svg></span>'; }
  NT.onInput('auq', function (el) { auQuery = el.value; NT.focusKey = 'auq'; renderDashboard(); var e = document.querySelector('[data-keep="auq"]'); if (e) { e.focus(); e.setSelectionRange(e.value.length, e.value.length); } });

  /* ---------- ruang kerja ---------- */
  function renderWorkspace() {
    var au = NT.au(); document.body.dataset.screen = 'workspace';
    var opts = NT.aus().map(function (a) { return '<option value="' + a.id + '"' + (a.id === au.id ? ' selected' : '') + '>' + esc(a.title) + '</option>'; }).join('');
    $('app').innerHTML = '<div id="workspace" class="workspace" data-mobile="' + mobileTab + '">' +
      '<header class="ws-head"><button type="button" class="btn ghost sm" data-act="to-dash" aria-label="Kembali ke dashboard">' + icon('left', 16) + ' <span class="hide-s">Dashboard</span></button><div class="ws-title"><b>' + esc(au.title) + '</b><small>' + esc(au.description || '') + '</small></div>'+NT.accountButton()+themeBtn()+'<label class="ws-switch"><span class="sr-only">Ganti AU aktif</span><select data-input="switch-au" aria-label="Ganti AU aktif">' + opts + '</select></label></header>' +
      '<nav class="ws-nav" aria-label="Menu AU">' + NAV.map(function (n) { return '<button type="button" data-nav="' + n[0] + '" data-act="nav" data-s="' + n[0] + '">' + icon(n[2], 18) + '<span>' + n[1] + '</span></button>'; }).join('') + '</nav>' +
      '<div class="mtabs" role="tablist"><button type="button" role="tab" data-mtab="editor" data-act="mtab" data-t="editor">' + icon('edit', 16) + ' Editor</button><button type="button" role="tab" data-mtab="preview" data-act="mtab" data-t="preview">' + icon('phone', 16) + ' Pratinjau iPhone</button></div>' +
      '<div class="ws-main"><section class="editor" aria-label="Editor"><div id="editor-body" class="editor-body"></div></section><section class="preview" aria-label="Pratinjau iPhone"><div class="pv-bar"><div><small>Pratinjau</small><b id="pv-title"></b></div><div class="pv-btns"><button type="button" class="btn soft sm" id="lock-btn" data-act="p:lock"></button><button type="button" class="btn soft sm" data-act="open-display">' + icon('spark', 16) + ' <span>Tampilan</span></button><button type="button" class="btn soft sm" data-act="export-png">' + icon('download', 16) + ' <span>Unduh gambar</span></button><button type="button" class="btn soft sm" id="fs-btn" data-act="fs"></button></div></div><div class="stage"><div id="phone-host"></div></div><p class="pv-note">Simulasi tampilan. Tidak terhubung ke akun sungguhan.</p></section></div></div>';
    NT.refresh(); applyTheme();
  }
  NT.onInput('switch-au', function (el) { openAu(el.value); });
  function openAu(id) {
    NT.setActive(id); NT.view = blankView('social'); mobileTab = 'editor'; fullscreen = false; NT.stopCall(); NT.draft = null;
    renderWorkspace(); window.scrollTo(0, 0);
  }

  /* ---------- aksi dashboard / AU ---------- */
  NT.act('open-au', function (el) { openAu(el.dataset.id); });
  NT.act('to-dash', function () { NT.setActive(null); NT.draft = null; fullscreen = false; NT.stopCall(); renderDashboard(); window.scrollTo(0, 0); });
  NT.act('nav', function (el) { mobileTab = 'editor'; NT.go({ section: el.dataset.s }); });
  NT.act('mtab', function (el) { mobileTab = el.dataset.t; renderNavState(); NT.fitPhone(); });
  NT.act('fs', function () { fullscreen = !fullscreen; renderNavState(); setTimeout(NT.fitPhone, 30); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && fullscreen && !document.querySelector('.modal-back')) { fullscreen = false; renderNavState(); setTimeout(NT.fitPhone, 30); } });
  NT.act('peek', function (el) {
    var back = el.closest('.modal-back'); var on = !back.classList.contains('peek');
    back.classList.toggle('peek', on); el.innerHTML = on ? icon('edit', 15) + ' Kembali ke formulir' : icon('phone', 15) + ' Lihat pratinjau';
    mobileTab = on ? 'preview' : 'editor'; renderNavState(); setTimeout(NT.fitPhone, 30);
  });
  NT.act('open-display', function () { mobileTab = 'editor'; NT.go({ section: 'settings', tab: 'display' }); });
  NT.act('show-guide', function () { NT.openOnboarding(); });

  var AU_FIELDS = [
    { key: 'title', label: 'Judul AU', type: 'text', required: true, max: 80, placeholder: 'contoh: Senja di Kampus' },
    { key: 'description', label: 'Deskripsi pendek', type: 'textarea', rows: 3, placeholder: 'Ceritakan sekilas tentang AU ini' }
  ];
  NT.act('new-au', function () {
    NT.openForm({
      title: 'Buat AU Baru', fields: AU_FIELDS.concat([{ key: 'sample', label: 'Mulai dengan contoh isi (tokoh, chat, unggahan) supaya ada gambaran', type: 'checkbox' }]), values: { title: '', description: '', sample: false }, submitText: 'Buat AU',
      onSubmit: function (v) { var a = NT.createAu({ title: v.title.trim(), description: v.description.trim(), sample: v.sample }); if (!a) return false; NT.notify('AU “' + a.title + '” dibuat.'); openAu(a.id); if (!v.sample) setTimeout(function () { NT.toast('Mulai dengan menambah tokoh di menu Tokoh.', 'ok'); NT.go({ section: 'characters' }); }, 400); }
    });
  });
  function editAu(id) {
    var a = NT.aus().find(function (x) { return x.id === id; }); if (!a) return;
    NT.openForm({ title: 'Ubah AU', fields: AU_FIELDS, values: { title: a.title, description: a.description }, submitText: 'Simpan perubahan', onSubmit: function (v) { if (!NT.updateAu(id, { title: v.title.trim(), description: v.description.trim() })) return false; NT.notify('Perubahan AU disimpan.'); NT.au() ? renderWorkspace() : renderDashboard(); } });
  }
  NT.act('edit-au', function (el) { editAu(el.dataset.id); });
  NT.act('edit-au-here', function () { editAu(NT.au().id); });
  NT.act('dup-au', function (el) { var c = NT.duplicateAu(el.dataset.id); if (c) { renderDashboard(); NT.notify('Salinan AU dibuat.'); } });
  function deleteAu(id, fromWorkspace) {
    var a = NT.aus().find(function (x) { return x.id === id; }); if (!a) return;
    NT.confirm({ title: 'Hapus AU?', message: 'Kamu akan menghapus AU <b>“' + esc(a.title) + '”</b> beserta ' + a.data.characters.length + ' tokoh dan ' + NT.countContent(a) + ' konten di dalamnya.<br>Kamu masih bisa mengurungkannya sesaat setelah dihapus.', confirmText: 'Hapus AU', danger: true }).then(function (ok) {
      if (!ok) return; var snap = NT.removeAu(id); if (!snap) return;
      NT.draft = null; renderDashboard();
      NT.toast('AU dihapus.', 'ok', { action: { label: 'Urungkan', fn: function () { if (NT.restoreAu(snap)) { renderDashboard(); NT.toast('AU dikembalikan.'); } } } });
    });
  }
  NT.act('del-au', function (el) { deleteAu(el.dataset.id); });
  NT.act('del-au-here', function () { deleteAu(NT.au().id, true); });

  /* ---------- ekspor, impor ---------- */
  NT.act('export-all', function () { NT.exportAll(); NT.notify('File cadangan semua AU diunduh.'); });
  NT.act('export-au', function () { NT.exportAu(NT.au().id); NT.notify('File cadangan AU ini diunduh.'); });
  NT.act('import-pick', function () { $('import-file').click(); });
  document.addEventListener('change', function (e) {
    if (e.target.id !== 'import-file') return;
    var f = e.target.files[0]; e.target.value = ''; if (!f) return;
    var r = new FileReader();
    r.onload = function () {
      try { var n = NT.importText(String(r.result)); if (n === null) return; NT.notify(n + ' AU berhasil diimpor.'); if (NT.au()) { NT.setActive(null); } renderDashboard(); }
      catch (err) { NT.toast(err.message, 'error'); }
    };
    r.onerror = function () { NT.toast('File tidak bisa dibaca. Coba lagi.', 'error'); };
    r.readAsText(f);
  });

  /* ---------- mulai: akun, tamu, atau layar masuk ---------- */
  function afterLoad() {
    if (NT.au()) renderWorkspace(); else renderDashboard();
    if (!NT.isOnboarded()) setTimeout(NT.openOnboarding, 350);
  }
  NT.afterLoad = afterLoad;
  NT.enterGuest = function () {
    NT.sync.stop(); NT.useStorage(NT.GUEST_KEY);
    var state = NT.load();
    if (state === 'rusak') NT.toast('Data lama tidak bisa dibaca, jadi aplikasi dimulai dari awal. Salinan data lama disimpan di peramban.', 'error');
    if (NT.isMemoryOnly()) NT.toast('Peramban memblokir penyimpanan. Data hanya bertahan selama halaman terbuka, jadi ekspor secara berkala.', 'warn');
    afterLoad();
  };
  NT.leaveGuest = function () { try { localStorage.removeItem('needtalk.guest'); } catch (e) {} };
  NT.enterAccount = function (isNew) {
    var u = NT.api.user; NT.useStorage(NT.GUEST_KEY + '.u' + u.id); NT.loadCache();
    $('app').innerHTML = '<p class="loading">Mengambil datamu…</p>'; document.body.dataset.screen = 'dashboard';
    return NT.api.fetchAus().then(function (remote) {
      NT.mergeRemote(remote); NT.sync.reset(remote);
      var guest = NT.readLocal(NT.GUEST_KEY), guestAus = (guest && guest.aus) || [];
      var needSeed = !NT.aus().length && !guestAus.length;
      var ask = (isNew || !remote.length) && guestAus.length && !NT.aus().length ? NT.confirm({ title: 'Pindahkan data tamu?', message: 'Di peramban ini ada <b>' + guestAus.length + ' AU</b> yang dibuat tanpa akun. Mau dipindahkan ke akunmu?', confirmText: 'Pindahkan', cancelText: 'Mulai kosong' }) : Promise.resolve(false);
      return ask.then(function (yes) {
        if (yes) { NT.importAus(guestAus); NT.clearLocal(NT.GUEST_KEY); }
        else if (needSeed || (isNew && !NT.aus().length)) NT.seedSample();
        NT.sync.flush(); afterLoad();
        if (isNew) NT.toast('Akun dibuat. Datamu akan tersimpan otomatis.');
      });
    }).catch(function (e) {
      NT.toast('Data akun belum bisa diambil: ' + e.message + ' Memakai salinan di peramban.', 'warn');
      NT.sync.reset(NT.aus().filter(function () { return false; })); afterLoad();
    });
  };
  NT.afterSignOut = function () {
    NT.sync.stop(); NT.clearLocal(NT.storageKey()); NT.useStorage(NT.GUEST_KEY);
    NT.renderLanding();
  };
  NT.signOut = function () {
    NT.sync.flush().then(function () {
      if (NT.sync.state === 'error') {
        return NT.confirm({ title: 'Belum semua tersimpan', message: 'Ada perubahan yang belum terkirim ke server. Kalau keluar sekarang, perubahan itu hilang dari perangkat ini.', confirmText: 'Tetap keluar', cancelText: 'Batal', danger: true });
      }
      return true;
    }).then(function (ok) { if (ok) NT.api.logout().then(NT.afterSignOut).catch(function () { NT.toast('Gagal keluar. Coba lagi.', 'error'); }); });
  };
  NT.onSessionLost = function () { NT.toast('Sesimu berakhir. Masuk lagi agar data tersimpan ke akun.', 'warn'); NT.api.user = null; };

  function start() {
    applyTheme();
    NT.api.me().then(function () {
      if (NT.api.user) return NT.enterAccount(false);
      var guest = false; try { guest = localStorage.getItem('needtalk.guest') === '1'; } catch (e) {}
      if (guest) return NT.enterGuest();
      NT.renderLanding();
    });
  }
  window.addEventListener('beforeunload', function () { /* data sudah disimpan setiap perubahan */ });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
