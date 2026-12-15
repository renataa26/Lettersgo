/* ui.js - komponen umum: notifikasi, dialog, konfirmasi, formulir, unggah foto, event global */
window.NT = window.NT || {};
(function () {
  var NT = window.NT;
  var MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  NT.esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return MAP[c]; }); };
  NT.nl2br = function (s) { return NT.esc(s).replace(/\n/g, '<br>'); };
  var esc = NT.esc;

  /* ---------- pendaftaran aksi (data-act="...") ---------- */
  NT.acts = {}; NT.inputs = {};
  NT.act = function (n, f) { NT.acts[n] = f; };
  NT.onInput = function (n, f) { NT.inputs[n] = f; };

  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-act]');
    if (!el || el.disabled) return;
    var f = NT.acts[el.dataset.act];
    if (f) f(el, e);
  });
  ['input', 'change'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      var el = e.target.closest('[data-input]'); if (!el) return;
      // select hanya lewat "change", kolom ketik hanya lewat "input" (supaya tombol lain tidak "hilang" saat diklik)
      if (el.tagName === 'SELECT' ? e.type !== 'change' : e.type !== 'input') return;
      var f = NT.inputs[el.dataset.input]; if (f) f(el, e);
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      var el = e.target.closest('[data-enter]');
      if (el) { e.preventDefault(); var f = NT.acts[el.dataset.enter]; if (f) f(el, e); }
    }
    var m = modals[modals.length - 1];
    if (!m) return;
    if (e.key === 'Escape') { e.preventDefault(); m.requestClose(); }
    if (e.key === 'Tab') { // jaga fokus tetap di dalam dialog
      var f2 = [].slice.call(m.el.querySelectorAll('button,[href],input,select,textarea,[tabindex]:not([tabindex="-1"])')).filter(function (x) { return !x.disabled && x.offsetParent !== null; });
      if (!f2.length) return;
      var first = f2[0], last = f2[f2.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  /* ---------- notifikasi ---------- */
  NT.toast = function (msg, type, opts) {
    opts = opts || {}; type = type || 'ok';
    var root = document.getElementById('toast-root'); if (!root) return;
    var t = document.createElement('div');
    t.className = 'toast ' + type; t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    t.innerHTML = '<span class="toast-ic">' + NT.icon(type === 'ok' ? 'check' : 'alert', 18) + '</span><span class="toast-msg">' + esc(msg) + '</span>' +
      (opts.action ? '<button type="button" class="toast-btn">' + esc(opts.action.label) + '</button>' : '') +
      '<button type="button" class="toast-x" aria-label="Tutup notifikasi">' + NT.icon('x', 16) + '</button>';
    root.appendChild(t);
    var kill = function () { if (t.parentNode) t.remove(); };
    t.querySelector('.toast-x').onclick = kill;
    if (opts.action) t.querySelector('.toast-btn').onclick = function () { kill(); opts.action.fn(); };
    while (root.children.length > 3) root.firstChild.remove();
    setTimeout(kill, opts.action ? 9000 : (type === 'error' ? 8000 : 4000));
  };

  /* ---------- dialog ---------- */
  var modals = [], nModal = 0;
  NT.openModal = function (o) {
    var root = document.getElementById('modal-root'); var id = 'mt' + (++nModal);
    var wrap = document.createElement('div'); wrap.className = 'modal-back ' + (o.side ? 'side' : '');
    wrap.innerHTML = '<div class="modal ' + (o.size || '') + '" role="dialog" aria-modal="true" aria-labelledby="' + id + '">' +
      '<div class="modal-head"><h2 id="' + id + '">' + esc(o.title) + '</h2><button type="button" class="icon-btn" data-modal-x aria-label="Tutup">' + NT.icon('x', 20) + '</button></div>' +
      '<div class="modal-body">' + (o.body || '') + '</div>' + (o.footer ? '<div class="modal-foot">' + o.footer + '</div>' : '') + '</div>';
    var prev = document.activeElement;
    root.appendChild(wrap); document.body.classList.add('modal-open');
    var h = { el: wrap, closed: false };
    h.close = function () {
      if (h.closed) return; h.closed = true;
      modals.splice(modals.indexOf(h), 1); wrap.remove();
      if (!modals.length) document.body.classList.remove('modal-open');
      if (o.onClose) o.onClose();
      if (prev && prev.focus && document.contains(prev)) { try { prev.focus(); } catch (e) {} }
    };
    h.requestClose = function () {
      if (o.beforeClose) { Promise.resolve(o.beforeClose()).then(function (ok) { if (ok) h.close(); }); } else h.close();
    };
    wrap.addEventListener('mousedown', function (e) { if (e.target === wrap && !o.side) h.requestClose(); });
    wrap.addEventListener('click', function (e) { if (e.target.closest('[data-modal-x],[data-cancel]')) h.requestClose(); });
    modals.push(h);
    var first = wrap.querySelector('input:not([type=hidden]),textarea,select,.modal-foot .btn.primary');
    // fokus awal hanya bila pengguna belum sempat mengetik di dalam dialog
    setTimeout(function () { if (first && !wrap.contains(document.activeElement)) first.focus(); }, 30);
    return h;
  };

  NT.confirm = function (o) {
    return new Promise(function (resolve) {
      var done = false;
      var m = NT.openModal({
        title: o.title, size: 'sm',
        body: '<p class="confirm-msg">' + o.message + '</p>',
        footer: '<button type="button" class="btn ghost" data-r="0">' + esc(o.cancelText || 'Batal') + '</button><button type="button" class="btn ' + (o.danger ? 'danger' : 'primary') + '" data-r="1">' + esc(o.confirmText || 'Ya') + '</button>',
        onClose: function () { if (!done) resolve(false); }
      });
      m.el.addEventListener('click', function (e) {
        var b = e.target.closest('[data-r]'); if (!b) return;
        done = true; resolve(b.dataset.r === '1'); m.close();
      });
      var cancelBtn = m.el.querySelector('[data-r="0"]'); if (cancelBtn) cancelBtn.focus();
    });
  };

  /* ---------- foto ---------- */
  NT.readImage = function (file, max) {
    return new Promise(function (resolve, reject) {
      var ok = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
      if (ok.indexOf(file.type) < 0) return reject(new Error('Format foto belum didukung. Pakai JPG, PNG, WEBP, atau GIF ya.'));
      if (file.size > 12 * 1024 * 1024) return reject(new Error('Fotonya terlalu besar (maksimal 12 MB). Coba pilih foto yang lebih kecil.'));
      var url = URL.createObjectURL(file), img = new Image();
      img.onload = function () {
        try {
          var m = max || 900, w = img.naturalWidth, h = img.naturalHeight, k = Math.min(1, m / Math.max(w, h));
          w = Math.max(1, Math.round(w * k)); h = Math.max(1, Math.round(h * k));
          var c = document.createElement('canvas'); c.width = w; c.height = h;
          var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, w, h); g.drawImage(img, 0, 0, w, h);
          resolve(c.toDataURL('image/jpeg', 0.78));
        } catch (e) { reject(new Error('Foto ini tidak bisa diproses. Coba foto lain.')); }
        URL.revokeObjectURL(url);
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Foto tidak bisa dibuka. File mungkin rusak.')); };
      img.src = url;
    });
  };

  /* ---------- formulir ---------- */
  var REL_PLAT = [['ig', 'Instagram'], ['tt', 'TikTok'], ['x', 'X / Twitter'], ['fb', 'Facebook']];
  var REL_OPTS = [['none', 'Belum diikuti'], ['following', 'Mengikuti'], ['unfollowed', 'Berhenti mengikuti (bisa ikuti kembali)']];

  function optsOf(f) { var o = typeof f.options === 'function' ? f.options() : f.options; return o || []; }

  function fieldHtml(f, v) {
    var id = 'f_' + (f.key || 'x' + Math.random().toString(36).slice(2, 5)), val = v[f.key];
    var showAttr = f.showIf ? ' data-sk="' + esc(f.showIf.key) + '" data-sv="' + esc(f.showIf.in.join(',')) + '"' : '';
    if (f.type === 'section') return '<h3 class="form-sec"' + showAttr + '>' + esc(f.label) + '</h3>';
    var help = f.help ? '<p class="help" id="h_' + f.key + '">' + esc(f.help) + '</p>' : '';
    var desc = f.help ? ' aria-describedby="h_' + f.key + '"' : '';
    var req = f.required ? ' <span class="req" aria-hidden="true">*</span>' : '';
    var input = '';
    switch (f.type) {
      case 'textarea':
        input = '<textarea id="' + id + '" name="' + f.key + '" rows="' + (f.rows || 4) + '" placeholder="' + esc(f.placeholder || '') + '"' + desc + '>' + esc(val) + '</textarea>'; break;
      case 'select':
        input = '<select id="' + id + '" name="' + f.key + '"' + desc + '>' + optsOf(f).map(function (o) { return '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(val == null ? '' : val) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'; break;
      case 'range':
        return '<div class="field"' + showAttr + '><label class="lbl" for="' + id + '">' + esc(f.label) + '</label><div class="range-row"><input id="' + id + '" name="' + f.key + '" type="range" min="' + (f.min || 0) + '" max="' + (f.max || 100) + '" step="' + (f.step || 1) + '" value="' + esc(val == null ? 0 : val) + '"><output data-unit="' + esc(f.unit || '') + '">' + esc(val == null ? 0 : val) + esc(f.unit || '') + '</output></div>' + help + '</div>';
      case 'checkbox':
        return '<div class="field"' + showAttr + '><label class="check"><input type="checkbox" id="' + id + '" name="' + f.key + '"' + (val ? ' checked' : '') + '><span>' + esc(f.label) + '</span></label>' + help + '</div>';
      case 'chars': {
        var os = optsOf(f), sel = val || [];
        input = os.length ? '<div class="chk-grid" role="group" aria-labelledby="l_' + f.key + '">' + os.map(function (o) { return '<label class="check chip"><input type="checkbox" name="' + f.key + '" value="' + esc(o[0]) + '"' + (sel.indexOf(o[0]) >= 0 ? ' checked' : '') + '><span>' + esc(o[1]) + '</span></label>'; }).join('') + '</div>' : '<p class="help">Belum ada tokoh. Buat tokoh dulu di menu Tokoh.</p>';
        return '<div class="field"' + showAttr + '><span class="lbl" id="l_' + f.key + '">' + esc(f.label) + req + '</span>' + input + help + '</div>';
      }
      case 'image':
        return '<div class="field"' + showAttr + '><span class="lbl">' + esc(f.label) + req + '</span><div class="img-field" data-imgkey="' + f.key + '" data-max="' + (f.max || 900) + '"><div class="img-prev"></div><div class="img-btns"><button type="button" class="btn soft sm" data-pick>' + NT.icon('upload', 16) + ' <span data-picklabel>Pilih foto</span></button><button type="button" class="btn ghost sm" data-imgrm>Hapus foto</button><input type="file" accept="image/*" class="sr-only" tabindex="-1" aria-label="' + esc(f.label) + '"></div><p class="help err" data-imgerr hidden></p></div>' + help + '</div>';
      case 'rel': {
        var rv = val || {};
        input = '<div class="rel-grid">' + REL_PLAT.map(function (p) { return '<label class="rel-row"><span>' + p[1] + '</span><select name="rel_' + p[0] + '">' + REL_OPTS.map(function (o) { return '<option value="' + o[0] + '"' + ((rv[p[0]] || 'none') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></label>'; }).join('') + '</div>';
        return '<div class="field"' + showAttr + '><span class="lbl">' + esc(f.label) + '</span>' + input + help + '</div>';
      }
      default:
        input = '<input id="' + id + '" name="' + f.key + '" type="' + (f.type || 'text') + '" value="' + esc(val == null ? '' : val) + '"' + (f.type === 'number' ? ' min="0" inputmode="numeric"' : '') + (f.max && f.type === 'text' ? ' maxlength="' + f.max + '"' : '') + ' placeholder="' + esc(f.placeholder || '') + '"' + desc + '>';
    }
    return '<div class="field"' + showAttr + '><label class="lbl" for="' + id + '">' + esc(f.label) + req + '</label>' + input + help + '</div>';
  }

  /* cfg: title, fields, values, onSubmit(values, api), onChange(values), onClose(), submitText, side */
  NT.openForm = function (cfg) {
    var vals = Object.assign({}, cfg.values || {}), imgs = {}, dirty = false, fid = 'form' + (++nModal);
    var fields = cfg.fields;
    var html = '<div class="form-error" role="alert" hidden></div><form id="' + fid + '" novalidate>' + fields.map(function (f) { return fieldHtml(f, vals); }).join('') + '</form>';
    var m = NT.openModal({
      title: cfg.title, body: html, side: cfg.side, size: 'form',
      footer: (cfg.side ? '<button type="button" class="btn soft peek-btn" data-act="peek">' + NT.icon('phone', 15) + ' Lihat pratinjau</button>' : '') + '<button type="button" class="btn ghost" data-cancel>Batal</button><button type="submit" form="' + fid + '" class="btn primary">' + esc(cfg.submitText || 'Simpan') + '</button>',
      beforeClose: function () {
        if (!dirty) return true;
        return NT.confirm({ title: 'Buang perubahan?', message: 'Isi formulir ini belum disimpan dan akan hilang kalau ditutup.', confirmText: 'Buang', cancelText: 'Lanjut mengisi', danger: true });
      },
      onClose: cfg.onClose
    });
    var form = m.el.querySelector('form'), errBox = m.el.querySelector('.form-error');
    var q = function (k) { return form.querySelector('[name="' + k + '"]'); };

    function collect() {
      var out = {};
      fields.forEach(function (f) {
        if (f.type === 'section') return; var k = f.key, el = q(k);
        if (f.type === 'checkbox') out[k] = el.checked;
        else if (f.type === 'range') out[k] = Number(el.value);
        else if (f.type === 'number') out[k] = el.value === '' ? 0 : Math.max(0, Number(el.value));
        else if (f.type === 'image') out[k] = imgs[k] || '';
        else if (f.type === 'chars') out[k] = [].slice.call(form.querySelectorAll('input[name="' + k + '"]:checked')).map(function (x) { return x.value; });
        else if (f.type === 'rel') { out[k] = {}; REL_PLAT.forEach(function (p) { out[k][p[0]] = form.querySelector('[name="rel_' + p[0] + '"]').value; }); }
        else out[k] = el ? el.value : '';
      });
      return out;
    }
    function cur(k) { var el = q(k); return el ? el.value : ''; }
    function visibility() {
      [].forEach.call(form.querySelectorAll('[data-sk]'), function (w) { w.hidden = w.dataset.sv.split(',').indexOf(cur(w.dataset.sk)) < 0; });
    }
    function isHidden(f) { return f.showIf && f.showIf.in.indexOf(cur(f.showIf.key)) < 0; }
    var timer;
    function changed() {
      dirty = true; visibility();
      if (cfg.onChange) { clearTimeout(timer); timer = setTimeout(function () { cfg.onChange(collect()); }, 120); }
    }
    form.addEventListener('input', function (e) {
      if (e.target.type === 'range') { var o = e.target.nextElementSibling; if (o) o.textContent = e.target.value + (o.dataset.unit || ''); }
    });
    form.addEventListener('input', changed); form.addEventListener('change', changed);

    // unggah foto
    [].forEach.call(form.querySelectorAll('.img-field'), function (box) {
      var key = box.dataset.imgkey, file = box.querySelector('input[type=file]'), prev = box.querySelector('.img-prev');
      var err = box.querySelector('[data-imgerr]'), rm = box.querySelector('[data-imgrm]'), lbl = box.querySelector('[data-picklabel]');
      imgs[key] = vals[key] || '';
      function draw() {
        prev.innerHTML = imgs[key] ? '<img src="' + esc(imgs[key]) + '" alt="Pratinjau foto">' : NT.icon('image', 28) + '<span>Belum ada foto</span>';
        rm.hidden = !imgs[key]; lbl.textContent = imgs[key] ? 'Ganti foto' : 'Pilih foto';
      }
      draw();
      box.querySelector('[data-pick]').onclick = function () { file.click(); };
      rm.onclick = function () { imgs[key] = ''; err.hidden = true; draw(); changed(); };
      file.onchange = function () {
        var f = file.files[0]; file.value = ''; if (!f) return;
        NT.readImage(f, +box.dataset.max).then(function (d) { imgs[key] = d; err.hidden = true; draw(); changed(); })
          .catch(function (e) { err.textContent = e.message; err.hidden = false; });
      };
    });
    visibility();

    var api = { error: function (msg) { errBox.textContent = msg; errBox.hidden = !msg; if (msg) errBox.scrollIntoView({ block: 'nearest' }); } };
    form.addEventListener('submit', function (e) {
      e.preventDefault(); api.error('');
      var bad = null;
      [].forEach.call(form.querySelectorAll('.invalid'), function (x) { x.classList.remove('invalid'); x.removeAttribute('aria-invalid'); });
      [].forEach.call(form.querySelectorAll('.help.req-err'), function (x) { x.remove(); });
      var v = collect();
      fields.forEach(function (f) {
        if (!f.required || f.type === 'section' || isHidden(f)) return;
        var x = v[f.key], empty = Array.isArray(x) ? !x.length : !String(x == null ? '' : x).trim();
        if (!empty) return;
        var wrap = (q(f.key) || form.querySelector('[data-imgkey="' + f.key + '"]') || form).closest('.field');
        var inp = q(f.key); if (inp) { inp.classList.add('invalid'); inp.setAttribute('aria-invalid', 'true'); }
        if (wrap) wrap.insertAdjacentHTML('beforeend', '<p class="help err req-err">Bagian ini wajib diisi.</p>');
        if (!bad) bad = inp || wrap;
      });
      if (bad) { api.error('Formulir belum lengkap. Lengkapi bagian yang ditandai ya.'); if (bad.focus) bad.focus(); return; }
      Promise.resolve(cfg.onSubmit(v, api)).then(function (ok) { if (ok !== false) { dirty = false; m.close(); } });
    });
    return m;
  };

  /* ---------- panduan awal (onboarding) ---------- */
  NT.openOnboarding = function () {
    var steps = [
      { ic: 'spark', t: 'Selamat datang di needtalk', d: 'Tempat menyusun cerita Alternative Universe (AU) lewat simulasi chat dan media sosial di dalam sebuah iPhone. Semua fiktif: tidak ada akun sungguhan yang dihubungkan.' },
      { ic: 'users', t: '1. Buat AU lalu tokohnya', d: 'Mulai dari tombol “Buat AU Baru”. Di dalam AU, tambahkan tokoh lebih dulu: nama, nama pengguna, foto, dan bio. Tokoh dipakai sebagai pengirim pesan dan pemilik unggahan.' },
      { ic: 'chat', t: '2. Isi chat dan unggahan', d: 'Buka menu Media Sosial, pilih WhatsApp, Instagram, TikTok, X, Facebook, atau Discord. Tekan tombol “Buat …” lalu isi formulir sederhananya. Ada juga Notes Cerita untuk narasi.' },
      { ic: 'phone', t: '3. Lihat hasilnya di iPhone', d: 'Layar iPhone di sebelah editor selalu menampilkan konten yang sedang dipilih atau diedit. Di ponsel, pindah lewat tab Editor / Pratinjau. Data tersimpan otomatis di peramban ini.' }
    ];
    var i = 0, m;
    function body() {
      var s = steps[i];
      return '<div class="onb"><div class="onb-ic">' + NT.icon(s.ic, 34) + '</div><h3>' + esc(s.t) + '</h3><p>' + esc(s.d) + '</p><div class="dots" aria-hidden="true">' + steps.map(function (_, k) { return '<i class="' + (k === i ? 'on' : '') + '"></i>'; }).join('') + '</div></div>';
    }
    function foot() {
      return (i > 0 ? '<button type="button" class="btn ghost" data-ob="back">Kembali</button>' : '<button type="button" class="btn ghost" data-ob="skip">Lewati</button>') +
        '<button type="button" class="btn primary" data-ob="next">' + (i === steps.length - 1 ? 'Mulai menulis' : 'Lanjut') + '</button>';
    }
    m = NT.openModal({ title: 'Panduan singkat', size: 'sm', body: body(), footer: foot(), onClose: function () { NT.setOnboarded(); } });
    m.el.addEventListener('click', function (e) {
      var b = e.target.closest('[data-ob]'); if (!b) return;
      if (b.dataset.ob === 'skip') return m.close();
      if (b.dataset.ob === 'back') i--;
      if (b.dataset.ob === 'next') { if (i === steps.length - 1) return m.close(); i++; }
      m.el.querySelector('.modal-body').innerHTML = body(); m.el.querySelector('.modal-foot').innerHTML = foot();
      var nb = m.el.querySelector('[data-ob="next"]'); if (nb) nb.focus();
    });
  };
})();
