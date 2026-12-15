/* landing.js - halaman beranda needtalk (yang pertama dilihat pengunjung). */
window.NT = window.NT || {};
(function () {
  var NT = window.NT, esc = NT.esc, icon = NT.icon;
  var $ = function (id) { return document.getElementById(id); };

  var SHOW = [
    ['lock', 'Layar kunci', 'Notifikasi chat masuk'],
    ['wa-list', 'WhatsApp', 'Chat, status, saluran, panggilan'],
    ['wa-call', 'Panggilan', 'Video dan suara layar penuh'],
    ['ig-profile', 'Instagram', 'Profil, highlight, DM, Live'],
    ['x-profile', 'X', 'Timeline, postingan, profil'],
    ['tt', 'TikTok', 'Video, story, chat'],
    ['fb', 'Facebook', 'Postingan dan profil'],
    ['dc', 'Discord', 'Server dan kanal'],
    ['notes', 'Notes Cerita', 'Narasi di antara chat']
  ];
  var STEPS = [
    ['x-home', '08:30', 'Postingan X', 'Tokoh mengeluh soal hujan di timeline.'],
    ['wa-chat', '09:12', 'Chat WhatsApp', 'Seseorang membalas lewat chat pribadi.'],
    ['ig-dm', '21:40', 'DM Instagram', 'Percakapan berlanjut diam-diam malam harinya.']
  ];
  var FEATS = [
    ['users', 'Tokoh dan sudut pandang', 'Buat tokoh sekali, pakai di semua aplikasi. Pilih layar ini milik siapa, dan pesan tokoh itu otomatis tampil di sisi kanan.'],
    ['phone', 'Status bar dan detail chat', 'Atur jam, baterai, poni atau Dynamic Island, centang biru, "sedang mengetik…", pesan dihapus, dan jumlah belum dibaca.'],
    ['image', 'Wallpaper dan tema', 'Tema terang atau gelap pekat ala iOS, wallpaper bawaan atau fotomu sendiri, serta warna aksen per AU.'],
    ['download', 'Unduh sebagai gambar', 'Simpan layar iPhone sebagai PNG atau JPG, ukuran layar asli atau vertikal 9:16 untuk story.']
  ];
  var cur = 0;

  function img(n, alt, cls, eager) { return '<img class="' + (cls || '') + '" src="img/' + n + '.webp" alt="' + esc(alt) + '"' + (eager ? '' : ' loading="lazy"') + ' decoding="async">'; }

  NT.renderLanding = function () {
    document.body.dataset.screen = 'landing'; window.scrollTo(0, 0);
    var u = NT.api.user;
    var right = (u ? NT.accountButton() : '<button type="button" class="btn ghost sm" data-act="land-login">' + icon('user', 16) + ' <span>Masuk / Daftar</span></button>') +
      '<button type="button" class="btn primary sm" data-act="land-start">' + (u ? 'Buka studio' : 'Mulai gratis') + '</button>';
    var list = SHOW.map(function (s, i) {
      return '<button type="button" class="ld-it ' + (i === cur ? 'on' : '') + '" data-act="land-show" data-i="' + i + '" aria-pressed="' + (i === cur) + '"><i>' + (i + 1) + '</i><span><b>' + s[1] + '</b><small>' + s[2] + '</small></span></button>';
    }).join('');
    $('app').innerHTML = '<div class="ld" id="ld-top">' +
      '<header class="ld-nav"><button type="button" class="brand brand-btn" data-act="land-top" aria-label="needtalk, ke atas">' + NT.logoHtml() + '<b>needtalk</b></button>' +
      '<nav class="ld-links" aria-label="Menu beranda"><a href="#contoh">Contoh</a><a href="#bab">Satu bab</a><a href="#fitur">Fitur</a><button type="button" data-act="show-guide">Panduan</button></nav>' +
      '<div class="ld-right"><button type="button" class="icon-btn theme-btn" data-act="toggle-theme" aria-label="Ganti tema needtalk"></button>' + right + '</div></header>' +

      '<section class="ld-hero"><div class="ld-copy"><p class="eyebrow">Alat menulis cerita AU</p><h1>Satu iPhone untuk semua chat di AU-mu</h1>' +
      '<p class="sub">Tulis chat WhatsApp, DM Instagram, X, panggilan, sampai notifikasi layar kunci. Susun jadi cerita, lalu unduh sebagai gambar seperti screenshot sungguhan.</p>' +
      '<div class="ld-cta"><button type="button" class="btn primary lg" data-act="land-start">' + icon('plus', 20) + ' ' + (u ? 'Buka studio' : 'Mulai menulis') + '</button><a class="btn ghost lg" href="#contoh">Lihat contoh tampilan</a></div>' +
      '<p class="ld-note">Gratis dipakai. Simpan di peramban, atau daftar agar ceritamu tersimpan di akun.</p></div>' +
      '<div class="ld-phones" aria-hidden="true"><div class="p1">' + img('ig-profile', '', '', 1) + '</div><div class="p2">' + img('wa-list', '', '', 1) + '</div><div class="p3">' + img('lock', '', '', 1) + '</div></div></section>' +

      '<section class="ld-sec" id="contoh"><h2>Satu ponsel, semua aplikasi</h2><p class="ld-lead">Pilih aplikasi di kiri untuk melihat tampilannya. Contohnya dari AU fiktif "Senja di Kampus".</p>' +
      '<div class="ld-show"><div class="ld-list" role="group" aria-label="Pilih simulator">' + list + '</div><div class="ld-stage" id="ld-stage">' + img(SHOW[cur][0], 'Tampilan ' + SHOW[cur][1] + ' di iPhone', 'ld-big', 1) + '</div></div></section>' +

      '<section class="ld-sec ld-alt" id="bab"><h2>Ini satu bab AU di needtalk</h2><p class="ld-lead">Satu bab, tiga aplikasi, satu ponsel.</p><div class="ld-steps">' +
      STEPS.map(function (s, i) { return '<figure class="ld-step"><span class="ld-n">' + (i + 1) + '</span>' + img(s[0], s[2], 'ld-sm') + '<figcaption><b>' + s[2] + '</b><small>' + s[1] + '</small><span>' + s[3] + '</span></figcaption></figure>'; }).join('') + '</div></section>' +

      '<section class="ld-sec" id="fitur"><h2>Detail yang bikin chat terlihat nyata</h2><div class="ld-feats">' +
      FEATS.map(function (f) { return '<article class="ld-f"><span class="ld-fi">' + icon(f[0], 24) + '</span><h3>' + f[1] + '</h3><p>' + f[2] + '</p></article>'; }).join('') + '</div><p class="ld-more">Bersambung…</p></section>' +

      '<section class="ld-final"><h2>Bab berikutnya ada di tanganmu.</h2><p>Mulai gratis tanpa akun, atau daftar supaya semua AU tersimpan dan bisa dibuka dari perangkat mana pun.</p>' +
      '<div class="ld-cta c"><button type="button" class="btn primary lg" data-act="land-start">' + (u ? 'Buka studio' : 'Mulai menulis') + '</button>' + (u ? '' : '<button type="button" class="btn ghost lg" data-act="land-register">Daftar akun</button>') + '</div></section>' +

      '<footer class="ld-foot"><div class="brand">' + NT.logoHtml() + '<b>needtalk</b></div><p>© 2026 needtalk. Alat menulis cerita Alternative Universe.</p>' +
      '<p class="ld-fine">needtalk adalah alat menulis fiksi. Tampilannya hanya terinspirasi aplikasi sosial media, bukan aplikasi resmi, dan tidak terhubung ke akun sungguhan.</p></footer></div>';
    NT.applyTheme();
  };

  NT.act('land-show', function (el) {
    cur = +el.dataset.i;
    [].forEach.call(document.querySelectorAll('.ld-it'), function (b, i) { b.classList.toggle('on', i === cur); b.setAttribute('aria-pressed', i === cur); });
    var st = $('ld-stage'); if (st) st.innerHTML = img(SHOW[cur][0], 'Tampilan ' + SHOW[cur][1] + ' di iPhone', 'ld-big');
  });
  NT.act('land-top', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  NT.act('land-start', function () {
    if (NT.api.user) { NT.afterLoad(); return; }
    try { localStorage.setItem('needtalk.guest', '1'); } catch (e) {}
    NT.enterGuest();
  });
  function needServer() { if (NT.api.available) return false; NT.toast('Server belum aktif, jadi akun belum bisa dipakai. Kamu tetap bisa menulis lewat "Mulai menulis". Lihat README untuk menyalakan server.', 'warn'); return true; }
  NT.act('land-login', function () { if (!needServer()) { NT.leaveGuest(); NT.renderAuth('login'); } });
  NT.act('land-register', function () { if (!needServer()) { NT.leaveGuest(); NT.renderAuth('register'); } });
  NT.act('to-landing', function () { NT.setActive(null); NT.draft = null; NT.stopCall(); NT.renderLanding(); });
})();
