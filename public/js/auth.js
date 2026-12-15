/* auth.js - layar masuk/daftar dan menu akun. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT, esc = NT.esc, icon = NT.icon;
  var $ = function (id) { return document.getElementById(id); };
  var mode = 'login';

  NT.accountButton = function () {
    var u = NT.api.user;
    if (u) return '<button type="button" class="acct-btn" data-act="account" aria-label="Menu akun ' + esc(u.name) + '"><span class="acct-av">' + esc(u.name.charAt(0).toUpperCase()) + '</span><i class="sync-dot" data-state="' + NT.sync.state + '" title="' + esc(NT.sync.label()) + '"></i></button>';
    return '<button type="button" class="btn soft sm" data-act="account">' + icon('user', 16) + ' <span>Masuk / Daftar</span></button>';
  };

  NT.renderAuth = function (m) {
    mode = m || mode; var reg = mode === 'register';
    document.body.dataset.screen = 'auth';
    $('app').innerHTML = '<div class="auth"><div class="auth-card">' +
      '<div class="auth-logo"><svg width="56" height="56" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="10" fill="#f4a8bd"/><path d="M9 10.5A3.5 3.5 0 0 1 12.5 7h7A3.5 3.5 0 0 1 23 10.5v5a3.5 3.5 0 0 1-3.5 3.5H15l-4 3.5V19a3.5 3.5 0 0 1-2-3z" fill="#fff"/><circle cx="13" cy="13" r="1.2" fill="#6b3f2e"/><circle cx="16" cy="13" r="1.2" fill="#6b3f2e"/><circle cx="19" cy="13" r="1.2" fill="#6b3f2e"/></svg></div>' +
      '<h1>needtalk</h1><p class="auth-sub">Buat screenshot fake chat untuk ceritamu. Masuk agar semua AU tersimpan di akunmu dan bisa dibuka dari perangkat mana pun.</p>' +
      '<div class="seg" role="tablist"><button type="button" role="tab" aria-selected="' + !reg + '" class="seg-b ' + (!reg ? 'on' : '') + '" data-act="auth-mode" data-m="login">Masuk</button><button type="button" role="tab" aria-selected="' + reg + '" class="seg-b ' + (reg ? 'on' : '') + '" data-act="auth-mode" data-m="register">Daftar</button></div>' +
      '<form id="auth-form" novalidate><div class="form-error" role="alert" hidden></div>' +
      (reg ? '<div class="field"><label class="lbl" for="a_name">Nama panggilan</label><input id="a_name" name="name" type="text" autocomplete="nickname" placeholder="contoh: Aya" maxlength="40"></div>' : '') +
      '<div class="field"><label class="lbl" for="a_email">Email</label><input id="a_email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="nama@email.com"></div>' +
      '<div class="field"><label class="lbl" for="a_pass">Kata sandi</label><input id="a_pass" name="password" type="password" autocomplete="' + (reg ? 'new-password' : 'current-password') + '" placeholder="' + (reg ? 'Minimal 8 karakter' : 'Kata sandi') + '">' + (reg ? '<p class="help">Gunakan kata sandi yang belum dipakai di tempat lain.</p>' : '') + '</div>' +
      '<button type="submit" class="btn primary lg block">' + (reg ? 'Buat akun' : 'Masuk') + '</button></form>' +
      '<button type="button" class="btn ghost block" data-act="auth-guest">Coba dulu tanpa akun</button><button type="button" class="btn ghost block" data-act="to-landing">&larr; Kembali ke beranda</button>' +
      '<p class="auth-note">Tanpa akun, data hanya tersimpan di peramban ini. Kami tidak meminta login media sosial apa pun: semua aplikasi di dalam needtalk hanya simulasi.</p></div></div>';
    var f = $('auth-form'); f.addEventListener('submit', submit);
    var first = f.querySelector('input'); if (first) first.focus();
  };
  function submit(e) {
    e.preventDefault();
    var f = e.target, box = f.querySelector('.form-error'), btn = f.querySelector('button[type=submit]');
    var v = { name: (f.name ? f.name.value : '').trim(), email: f.email.value.trim(), password: f.password.value };
    var err = (mode === 'register' && v.name.length < 2) ? 'Isi nama panggilan dulu ya.' : !/^\S+@\S+\.\S+$/.test(v.email) ? 'Alamat email belum benar.' : !v.password ? 'Isi kata sandi dulu ya.' : (mode === 'register' && v.password.length < 8) ? 'Kata sandi minimal 8 karakter.' : '';
    if (err) { box.textContent = err; box.hidden = false; return; }
    box.hidden = true; btn.disabled = true; btn.textContent = 'Memproses…';
    (mode === 'register' ? NT.api.register(v.name, v.email, v.password) : NT.api.login(v.email, v.password))
      .then(function () { try { localStorage.removeItem('needtalk.guest'); } catch (x) {} return NT.enterAccount(mode === 'register'); })
      .catch(function (er) { btn.disabled = false; btn.textContent = mode === 'register' ? 'Buat akun' : 'Masuk'; box.textContent = er.message; box.hidden = false; });
  }
  NT.act('auth-mode', function (el) { NT.renderAuth(el.dataset.m); });
  NT.act('auth-guest', function () { try { localStorage.setItem('needtalk.guest', '1'); } catch (e) {} NT.enterGuest(); });

  /* ---------- menu akun ---------- */
  NT.act('account', function () {
    var u = NT.api.user;
    if (!u) {
      if (!NT.api.available) { NT.toast('Server belum aktif, jadi akun belum bisa dipakai. Lihat README untuk cara menjalankan server.', 'warn'); return; }
      NT.confirm({ title: 'Masuk atau daftar', message: 'Dengan akun, semua AU tersimpan di server dan bisa dibuka dari perangkat lain. Data tamu di peramban ini bisa dipindahkan ke akunmu.', confirmText: 'Lanjut', cancelText: 'Nanti' })
        .then(function (ok) { if (ok) { NT.leaveGuest(); NT.renderAuth('login'); } });
      return;
    }
    var m = NT.openModal({
      title: 'Akunku', size: 'sm',
      body: '<div class="acct-card"><span class="acct-av lg">' + esc(u.name.charAt(0).toUpperCase()) + '</span><div><b>' + esc(u.name) + '</b><small>' + esc(u.email) + '</small></div></div>' +
        '<p class="sync-line"><i class="sync-dot" data-state="' + NT.sync.state + '"></i><span id="sync-label">' + esc(NT.sync.label()) + '</span></p>' +
        '<div class="btn-stack"><button type="button" class="btn soft" data-a="sync">' + icon('upload', 16) + ' Simpan sekarang</button><button type="button" class="btn ghost" data-a="pass">Ubah kata sandi</button><button type="button" class="btn ghost" data-a="out">Keluar</button><button type="button" class="btn ghost danger-txt" data-a="del">Hapus akun dan semua data</button></div>',
      footer: '<button type="button" class="btn ghost" data-cancel>Tutup</button>'
    });
    m.el.addEventListener('click', function (e) {
      var b = e.target.closest('[data-a]'); if (!b) return; var a = b.dataset.a;
      if (a === 'sync') NT.sync.flush().then(function () { NT.toast(NT.sync.state === 'error' ? NT.sync.label() : 'Semua data tersimpan di akunmu.', NT.sync.state === 'error' ? 'error' : 'ok'); });
      if (a === 'out') { m.close(); NT.signOut(); }
      if (a === 'pass') { m.close(); changePassword(); }
      if (a === 'del') { m.close(); deleteAccount(); }
    });
  });
  function changePassword() {
    NT.openForm({
      title: 'Ubah kata sandi', submitText: 'Simpan',
      fields: [{ key: 'current', label: 'Kata sandi lama', type: 'password', required: true }, { key: 'next', label: 'Kata sandi baru', type: 'password', required: true, help: 'Minimal 8 karakter.' }], values: {},
      onSubmit: function (v, api) { return NT.api.call('POST', 'password', { current: v.current, next: v.next }).then(function () { NT.toast('Kata sandi diubah.'); return true; }).catch(function (e) { api.error(e.message); return false; }); }
    });
  }
  function deleteAccount() {
    NT.openForm({
      title: 'Hapus akun', submitText: 'Hapus akun saya',
      fields: [{ type: 'section', label: 'Semua AU di akun ini akan dihapus dari server dan tidak bisa dikembalikan. Salinan di peramban ini ikut dihapus.' }, { key: 'password', label: 'Ketik kata sandi untuk konfirmasi', type: 'password', required: true }], values: {},
      onSubmit: function (v, api) {
        return NT.api.call('DELETE', 'me', { password: v.password }).then(function (j) { NT.api.csrf = j.csrf; NT.api.user = null; NT.afterSignOut(); NT.toast('Akun dihapus.'); return true; }).catch(function (e) { api.error(e.message); return false; });
      }
    });
  }
})();
