/* editors.js - panel editor (kiri): daftar, detail, formulir CRUD untuk semua jenis konten.
   Satu "skema" per jenis konten (SCHEMA) dipakai bersama oleh tombol Buat / Ubah / Salin / Hapus. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT, esc = NT.esc, icon = NT.icon;
  var V = function () { return NT.view; };
  var PLAT = NT.PLAT, TABS = NT.TABS;
  var ch = function (id) { return NT.get('characters', id); };
  var chName = function (id) { var c = ch(id); return c ? c.name : 'Tokoh terhapus'; };
  var charOpts = function () { return NT.col('characters').map(function (c) { return [c.id, c.name]; }); };
  var snip = function (s, n) { s = String(s || '').replace(/\s+/g, ' ').trim(); return s.length > n ? s.slice(0, n) + '…' : s; };
  var STYLE_OPTS = [['normal', 'Biasa'], ['penting', 'Ditandai penting'], ['dihapus', 'Pesan dihapus'], ['sistem', 'Pemberitahuan (tengah layar)']];
  var firstCharId = function () { var c = NT.col('characters')[0]; return c ? c.id : ''; };

  /* ====================== SKEMA FORMULIR ====================== */
  var SCHEMA = {
    characters: {
      one: 'tokoh', needsChars: false, titleOf: function (i) { return i.name; },
      defaults: function () { return { name: '', username: '', avatar: '', pronouns: '', bio: '', info: '', isPrivate: false, followers: 0, following: 0, banner: '', verified: false, location: '', website: '', joined: '', rel: { ig: 'none', tt: 'none', x: 'none', fb: 'none' }, dstatus: 'online', cstatus: '' }; },
      fields: function () {
        return [
          { key: 'name', label: 'Nama tokoh', type: 'text', required: true, placeholder: 'contoh: Raya Senja' },
          { key: 'username', label: 'Nama pengguna', type: 'text', required: true, placeholder: 'contoh: raya.senja', help: 'Tanpa tanda @. Dipakai di semua media sosial.' },
          { key: 'avatar', label: 'Foto profil', type: 'image', max: 400 },
          { key: 'pronouns', label: 'Kata ganti (boleh dikosongkan)', type: 'text', placeholder: 'contoh: dia/ia' },
          { key: 'bio', label: 'Bio', type: 'textarea', rows: 3, placeholder: 'Bio singkat yang tampil di profil' },
          { key: 'info', label: 'Informasi singkat', type: 'textarea', rows: 3, placeholder: 'Catatan untukmu: umur, sifat, latar belakang…' },
          { type: 'section', label: 'Profil gaya X / Instagram' },
          { key: 'banner', label: 'Banner profil (X)', type: 'image', max: 900 },
          { key: 'verified', label: 'Tampilkan centang verifikasi (hanya hiasan cerita)', type: 'checkbox' },
          { key: 'location', label: 'Lokasi', type: 'text', placeholder: 'contoh: Bandung' },
          { key: 'website', label: 'Tautan di profil', type: 'text', placeholder: 'contoh: linktr.ee/raya' },
          { key: 'joined', label: 'Tanggal bergabung', type: 'text', placeholder: 'contoh: Maret 2021' },
          { type: 'section', label: 'Angka dan privasi profil' },
          { key: 'followers', label: 'Jumlah pengikut', type: 'number' },
          { key: 'following', label: 'Jumlah mengikuti', type: 'number' },
          { key: 'isPrivate', label: 'Profil privat (unggahan baru terlihat setelah diikuti)', type: 'checkbox' },
          { key: 'rel', label: 'Status ikuti di tiap media', type: 'rel', help: 'Dipakai tombol Ikuti / Mengikuti / Ikuti Kembali di pratinjau.' },
          { type: 'section', label: 'Khusus Discord' },
          { key: 'dstatus', label: 'Status', type: 'select', options: [['online', 'Online'], ['idle', 'Away'], ['dnd', 'Jangan ganggu'], ['offline', 'Offline']] },
          { key: 'cstatus', label: 'Status kustom', type: 'text', placeholder: 'contoh: Lagi belajar' }
        ];
      },
      prepare: function (v) { v.username = String(v.username).trim().replace(/^@+/, '').replace(/\s+/g, ''); v.name = v.name.trim(); },
      validate: function (v, item) {
        if (!v.username) return 'Nama pengguna belum diisi.';
        var dupe = NT.col('characters').some(function (c) { return c.id !== (item ? item.id : '__new__') && c.id !== '__new__' && c.username.toLowerCase() === v.username.toLowerCase(); });
        return dupe ? 'Nama pengguna ini sudah dipakai tokoh lain di AU ini.' : null;
      }
    },
    chats: {
      one: 'chat', needsChars: true, titleOf: function (i) { return NT.chatName(i); },
      defaults: function (ctx) { var cs = NT.col('characters').slice(0, 2).map(function (c) { return c.id; }); return { platform: ctx.platform, title: '', memberIds: cs, viewerId: cs[0] || '', wallpaperId: '', unread: 0, streak: 0, theme: '', pinned: false, archived: false, typing: false }; },
      fields: function (it) {
        var f = [
          { key: 'title', label: 'Nama grup (boleh dikosongkan)', type: 'text', placeholder: 'contoh: Kelompok Tugas', help: 'Kosongkan untuk chat berdua. Nama otomatis diambil dari lawan bicara.' },
          { key: 'memberIds', label: 'Tokoh yang terlibat', type: 'chars', options: charOpts, required: true, help: 'Pilih dua tokoh atau lebih.' },
          { key: 'viewerId', label: 'Layar ini milik siapa?', type: 'select', options: charOpts, help: 'Pesan dari tokoh ini tampil di kanan sebagai pesan terkirim.' },
          { key: 'unread', label: 'Jumlah pesan belum dibaca', type: 'number' },
          { key: 'pinned', label: 'Sematkan chat di bagian atas daftar', type: 'checkbox' },
          { key: 'archived', label: 'Masukkan ke Diarsipkan', type: 'checkbox' },
          { key: 'typing', label: 'Tampilkan “sedang mengetik…” di atas chat', type: 'checkbox' },
          { key: 'theme', label: 'Tema layar chat ini', type: 'select', options: [['', 'Ikuti pengaturan Tampilan AU'], ['light', 'Terang'], ['dark', 'Gelap']] }
        ];
        if (it.platform === 'tt') f.push({ key: 'streak', label: 'Streak (angka api 🔥)', type: 'number', help: 'Bebas diubah untuk kebutuhan cerita.' });
        if (it.platform === 'wa' || it.platform === 'ig') f.push({ key: 'wallpaperId', label: 'Wallpaper chat', type: 'select', options: function () { return [['', 'Bawaan (polos)']].concat(NT.col('wallpapers').map(function (w) { return [w.id, w.name]; })); }, help: 'Kelola wallpaper di Pengaturan atau lewat tombol Wallpaper di dalam chat.' });
        return f;
      },
      prepare: function (v) { if (v.memberIds.indexOf(v.viewerId) < 0) v.viewerId = v.memberIds[0] || ''; },
      validate: function (v) { return v.memberIds.length < 2 ? 'Pilih minimal dua tokoh untuk sebuah chat.' : null; }
    },
    messages: {
      one: 'pesan', needsChars: true, titleOf: function (i) { return snip(i.text, 40) || (i.image ? 'Foto' : 'Pesan'); },
      defaults: function (ctx) { var t = NT.nextStamp(ctx.chatId), c = NT.get('chats', ctx.chatId); return { chatId: ctx.chatId, senderId: (c && c.viewerId) || firstCharId(), text: '', image: '', date: t.date, time: t.time, style: 'normal', status: 'read' }; },
      fields: function (it) {
        var chat = NT.get('chats', it.chatId), mem = chat && chat.memberIds && chat.memberIds.length ? chat.memberIds.map(function (i) { return [i, chName(i)]; }) : charOpts();
        var f = [
          { key: 'senderId', label: 'Pengirim', type: 'select', options: mem, required: true },
          { key: 'text', label: 'Isi pesan', type: 'textarea', rows: 3, placeholder: 'Tulis pesan…' },
          { key: 'image', label: 'Foto (boleh dikosongkan)', type: 'image' },
          { key: 'date', label: 'Tanggal', type: 'date' },
          { key: 'time', label: 'Jam', type: 'time' },
          { key: 'style', label: 'Gaya pesan', type: 'select', options: STYLE_OPTS }
        ];
        if (chat && chat.platform === 'wa') f.push({ key: 'status', label: 'Tanda terkirim', type: 'select', options: [['sent', 'Terkirim ✓'], ['delivered', 'Sampai ✓✓'], ['read', 'Dibaca ✓✓ (berwarna)']] });
        return f;
      },
      validate: function (v) { return (v.style !== 'dihapus' && !String(v.text).trim() && !v.image) ? 'Tulis isi pesan atau pilih foto dulu.' : null; }
    },
    posts: {
      one: 'unggahan', needsChars: true, titleOf: function (i) { return snip(i.text, 40) || 'Unggahan foto'; },
      defaults: function (ctx) { var t = NT.today(); return { platform: ctx.platform, ownerId: firstCharId(), text: '', image: '', date: t.date, time: t.time, likes: 0, liked: false, reposts: 0, reposted: false, hearts: 0, reacted: '', privacy: 'publik', extraComments: 0 }; },
      fields: function (it) {
        var pf = it.platform, cap = pf === 'ig' || pf === 'tt' ? 'Caption' : 'Isi postingan';
        var f = [
          { key: 'ownerId', label: 'Pemilik unggahan', type: 'select', options: charOpts, required: true },
          { key: 'text', label: cap, type: 'textarea', rows: 4, placeholder: pf === 'x' ? 'Apa yang sedang terjadi?' : 'Tulis ' + cap.toLowerCase() + '…' },
          { key: 'image', label: pf === 'tt' ? 'Gambar sampul video' : 'Foto (boleh dikosongkan)', type: 'image', help: pf === 'tt' ? 'Video diganti kartu bergambar sampul. Tidak ada video yang diputar.' : '' },
          { key: 'date', label: 'Tanggal', type: 'date' }, { key: 'time', label: 'Jam', type: 'time' },
          { type: 'section', label: 'Angka yang tampil' },
          { key: 'likes', label: pf === 'fb' ? 'Jumlah reaksi suka' : 'Jumlah suka', type: 'number' }
        ];
        if (pf === 'fb') { f.push({ key: 'hearts', label: 'Jumlah reaksi hati', type: 'number' }); f.push({ key: 'privacy', label: 'Siapa yang bisa melihat?', type: 'select', options: [['publik', 'Publik'], ['teman', 'Teman'], ['privat', 'Hanya saya']] }); }
        if (pf === 'x') f.push({ key: 'reposts', label: 'Jumlah repost', type: 'number' });
        f.push({ key: 'extraComments', label: pf === 'x' ? 'Tambahan angka balasan' : 'Tambahan angka komentar', type: 'number', help: 'Ditambahkan ke komentar yang kamu tulis sendiri. Contoh: isi 1200 agar terlihat ramai.' });
        return f;
      },
      validate: function (v) { return (!String(v.text).trim() && !v.image) ? 'Tulis teks atau pilih foto dulu.' : null; }
    },
    comments: {
      one: 'komentar', needsChars: true, titleOf: function (i) { return snip(i.text, 40); },
      defaults: function (ctx) { return { postId: ctx.postId, authorId: firstCharId(), text: '', likes: 0 }; },
      fields: function () { return [{ key: 'authorId', label: 'Penulis komentar', type: 'select', options: charOpts, required: true }, { key: 'text', label: 'Isi komentar', type: 'textarea', rows: 3, required: true, placeholder: 'Tulis komentar…' }, { key: 'likes', label: 'Jumlah suka komentar', type: 'number' }]; }
    },
    stories: {
      one: 'story', needsChars: true, titleOf: function (i) { return snip(i.text, 40) || 'Story foto'; },
      defaults: function (ctx) { var t = NT.today(); return { platform: ctx.platform, ownerId: firstCharId(), text: '', image: '', bg: '#f4a8bd', date: t.date, time: t.time }; },
      fields: function (it) {
        return [
          { key: 'ownerId', label: 'Pemilik ' + (it.platform === 'wa' ? 'status' : 'story'), type: 'select', options: charOpts, required: true },
          { key: 'text', label: 'Teks', type: 'textarea', rows: 3, placeholder: 'Tulis teks…' },
          { key: 'image', label: 'Foto (boleh dikosongkan)', type: 'image', help: 'Jika ada foto, teks menjadi keterangan foto.' },
          { key: 'bg', label: 'Warna latar (untuk teks tanpa foto)', type: 'color' },
          { key: 'date', label: 'Tanggal unggah', type: 'date' }, { key: 'time', label: 'Jam unggah', type: 'time' }
        ];
      },
      validate: function (v) { return (!String(v.text).trim() && !v.image) ? 'Tulis teks atau pilih foto dulu.' : null; }
    },
    notes: {
      one: 'Notes', needsChars: false, titleOf: function (i) { return i.title || 'Tanpa judul'; },
      defaults: function (ctx) { return { title: '', template: ctx.template || 'narasi', povId: firstCharId(), place: '', whenText: '', body: '' }; },
      fields: function () {
        return [
          { key: 'title', label: 'Judul', type: 'text', required: true, placeholder: 'contoh: Hujan di halte' },
          { key: 'template', label: 'Model penulisan', type: 'select', options: NT.TEMPLATES },
          { key: 'povId', label: 'Sudut pandang siapa?', type: 'select', options: function () { return [['', 'Pilih tokoh']].concat(charOpts()); }, showIf: { key: 'template', in: ['pov'] } },
          { key: 'place', label: 'Tempat', type: 'text', placeholder: 'contoh: Halte depan kampus', showIf: { key: 'template', in: ['pembuka', 'waktu'] } },
          { key: 'whenText', label: 'Waktu', type: 'text', placeholder: 'contoh: Senin pagi, 07.10', showIf: { key: 'template', in: ['pembuka', 'waktu'] } },
          { key: 'body', label: 'Isi tulisan', type: 'textarea', rows: 10, placeholder: 'Tulis ceritamu di sini…', help: 'Model Percakapan: tulis satu baris per ucapan, contoh “Raya: Halo.”' }
        ];
      }
    },
    igNotes: {
      one: 'Notes Instagram', needsChars: true, titleOf: function (i) { return snip(i.text, 40) || 'Notes'; },
      defaults: function () { return { ownerId: firstCharId(), text: '', song: '', singer: '' }; },
      fields: function () { return [{ key: 'ownerId', label: 'Pemilik Notes', type: 'select', options: charOpts, required: true }, { key: 'text', label: 'Teks Notes', type: 'text', max: 60, required: true, placeholder: 'contoh: Lagi dengerin ini terus', help: 'Maksimal 60 huruf.' }, { key: 'song', label: 'Judul lagu (boleh dikosongkan)', type: 'text', placeholder: 'Isi sendiri, lagu fiktif juga boleh' }, { key: 'singer', label: 'Nama penyanyi', type: 'text' }]; }
    },
    servers: {
      one: 'server', needsChars: false, titleOf: function (i) { return i.name; },
      defaults: function () { return { name: '', emoji: '📖', color: '#f4a8bd', icon: '', desc: '' }; },
      fields: function () { return [{ key: 'name', label: 'Nama server', type: 'text', required: true, placeholder: 'contoh: Klub Bahasa' }, { key: 'icon', label: 'Ikon (foto)', type: 'image', max: 300 }, { key: 'emoji', label: 'Atau emoji pengganti ikon', type: 'text', max: 4, placeholder: '📖' }, { key: 'color', label: 'Warna ikon', type: 'color' }, { key: 'desc', label: 'Deskripsi singkat', type: 'textarea', rows: 2 }]; }
    },
    channels: {
      one: 'kanal', needsChars: false, titleOf: function (i) { return i.name; },
      defaults: function (ctx) { return { serverId: ctx.serverId, name: '', kind: ctx.kind || 'text', topic: '' }; },
      fields: function () { return [{ key: 'name', label: 'Nama kanal', type: 'text', required: true, placeholder: 'contoh: umum' }, { key: 'kind', label: 'Jenis kanal', type: 'select', options: [['text', 'Kanal teks (#)'], ['voice', 'Kanal suara']] }, { key: 'topic', label: 'Topik (boleh dikosongkan)', type: 'text' }]; },
      prepare: function (v) { v.name = v.name.trim().replace(/^#/, ''); }
    },
    wchannels: {
      one: 'saluran', needsChars: false, titleOf: function (i) { return i.name; },
      defaults: function () { return { name: '', avatar: '', desc: '' }; },
      fields: function () { return [{ key: 'name', label: 'Nama saluran', type: 'text', required: true, placeholder: 'contoh: Kabar Kampus' }, { key: 'avatar', label: 'Foto saluran', type: 'image', max: 400 }, { key: 'desc', label: 'Deskripsi', type: 'textarea', rows: 2 }]; }
    },
    wcposts: {
      one: 'postingan saluran', needsChars: false, titleOf: function (i) { return snip(i.text, 40) || 'Postingan foto'; },
      defaults: function (ctx) { var t = NT.today(); return { channelId: ctx.channelId, text: '', image: '', date: t.date, time: t.time, r1: 0, r2: 0, r3: 0 }; },
      fields: function () { return [{ key: 'text', label: 'Isi postingan', type: 'textarea', rows: 4 }, { key: 'image', label: 'Foto (boleh dikosongkan)', type: 'image' }, { key: 'date', label: 'Tanggal', type: 'date' }, { key: 'time', label: 'Jam', type: 'time' }, { type: 'section', label: 'Reaksi' }, { key: 'r1', label: '👍 Jumlah', type: 'number' }, { key: 'r2', label: '❤️ Jumlah', type: 'number' }, { key: 'r3', label: '😂 Jumlah', type: 'number' }]; },
      validate: function (v) { return (!String(v.text).trim() && !v.image) ? 'Tulis teks atau pilih foto dulu.' : null; }
    },
    calls: {
      one: 'riwayat panggilan', needsChars: true, titleOf: function (i) { return chName(i.charId); },
      defaults: function (ctx) { var t = NT.today(); return { platform: ctx.platform || 'wa', charId: firstCharId(), kind: 'voice', dir: 'out', date: t.date, time: t.time, duration: '', bgImage: '', selfImage: '', timerText: '00:42', emoji: '' }; },
      fields: function () { return [{ key: 'charId', label: 'Dengan siapa?', type: 'select', options: charOpts, required: true }, { key: 'kind', label: 'Jenis', type: 'select', options: [['voice', 'Panggilan suara'], ['video', 'Panggilan video']] }, { key: 'dir', label: 'Arah', type: 'select', options: [['out', 'Keluar'], ['in', 'Masuk'], ['missed', 'Tak terjawab']] }, { key: 'date', label: 'Tanggal', type: 'date' }, { key: 'time', label: 'Jam', type: 'time' }, { key: 'duration', label: 'Durasi (boleh dikosongkan)', type: 'text', placeholder: 'contoh: 12:05' }, { type: 'section', label: 'Layar panggilan (saat ikon di iPhone ditekan)' }, { key: 'timerText', label: 'Angka timer di layar', type: 'text', placeholder: 'contoh: 01:34:06' }, { key: 'emoji', label: 'Emoji di bawah timer (panggilan suara)', type: 'text', max: 4, placeholder: '💗' }, { key: 'bgImage', label: 'Foto lawan bicara (layar penuh, panggilan video)', type: 'image', max: 900 }, { key: 'selfImage', label: 'Foto kamu (kotak kecil, panggilan video)', type: 'image', max: 500 }]; }
    },
    highlights: {
      one: 'highlight', needsChars: true, titleOf: function (i) { return i.title || 'Highlight'; },
      defaults: function () { return { ownerId: firstCharId(), title: '', image: '', emoji: '' }; },
      fields: function () { return [{ key: 'ownerId', label: 'Pemilik profil', type: 'select', options: charOpts, required: true }, { key: 'title', label: 'Judul (pendek)', type: 'text', max: 14, required: true, placeholder: 'contoh: Kampus' }, { key: 'image', label: 'Gambar sampul', type: 'image', max: 300 }, { key: 'emoji', label: 'Atau emoji pengganti sampul', type: 'text', max: 4, placeholder: '🌸' }]; }
    },
    lives: {
      one: 'Live Instagram', needsChars: true, titleOf: function (i) { return chName(i.ownerId) + ' (Live)'; },
      defaults: function () { return { ownerId: firstCharId(), viewers: 1280, image: '' }; },
      fields: function () { return [{ key: 'ownerId', label: 'Siapa yang Live?', type: 'select', options: charOpts, required: true }, { key: 'viewers', label: 'Jumlah penonton', type: 'number' }, { key: 'image', label: 'Latar Live (foto, boleh dikosongkan)', type: 'image', max: 900 }]; }
    },
    livecomments: {
      one: 'komentar Live', needsChars: true, titleOf: function (i) { return snip(i.text, 40); },
      defaults: function (ctx) { return { liveId: ctx.liveId, authorId: firstCharId(), text: '' }; },
      fields: function () { return [{ key: 'authorId', label: 'Penulis komentar', type: 'select', options: charOpts, required: true }, { key: 'text', label: 'Komentar', type: 'text', required: true, max: 120 }]; }
    },
    wallpapers: {
      one: 'wallpaper', needsChars: false, titleOf: function (i) { return i.name; },
      defaults: function () { return { name: '', type: 'color', color: '#fde8ef', pattern: 'dots', image: '', overlay: 'none', overlayAmt: 30 }; },
      fields: function () {
        return [
          { key: 'name', label: 'Nama wallpaper', type: 'text', required: true, placeholder: 'contoh: Pink Lembut' },
          { key: 'type', label: 'Jenis', type: 'select', options: [['color', 'Warna polos'], ['pattern', 'Pola sederhana'], ['image', 'Foto dari perangkat']] },
          { key: 'color', label: 'Warna', type: 'color', showIf: { key: 'type', in: ['color', 'pattern'] } },
          { key: 'pattern', label: 'Pola', type: 'select', options: NT.PATTERNS, showIf: { key: 'type', in: ['pattern'] } },
          { key: 'image', label: 'Foto wallpaper', type: 'image', max: 1000, showIf: { key: 'type', in: ['image'] } },
          { key: 'overlay', label: 'Lapisan agar teks terbaca', type: 'select', options: [['none', 'Tanpa lapisan'], ['dark', 'Gelapkan (untuk teks putih)'], ['light', 'Terangkan (untuk teks gelap)']], help: 'Berguna untuk foto yang ramai atau terlalu terang.' },
          { key: 'overlayAmt', label: 'Kekuatan lapisan', type: 'range', min: 0, max: 80, step: 5, unit: '%', showIf: { key: 'overlay', in: ['dark', 'light'] } }
        ];
      },
      validate: function (v) { return (v.type === 'image' && !v.image) ? 'Pilih foto untuk wallpaper ini, atau ganti jenisnya.' : null; }
    }
  };
  NT.SCHEMA = SCHEMA;

  // item mana yang dipilih di pratinjau untuk tiap jenis konten
  var SEL = {
    characters: function (i) { return { sel: i.id }; }, chats: function (i) { return { sel: i.id }; }, posts: function (i) { return { sel: i.id }; },
    stories: function (i) { return { sel: i.id }; }, notes: function (i) { return { sel: i.id }; }, igNotes: function (i) { return { sel: i.id }; },
    servers: function (i) { return { sel: i.id, sel2: null }; }, channels: function (i) { return { sel: i.serverId, sel2: i.id }; },
    wchannels: function (i) { return { sel: i.id }; }, highlights: function (i) { return { tab: 'profile', sel: i.ownerId }; }, lives: function (i) { return { tab: 'live', sel: i.id }; }, livecomments: function (i) { return { tab: 'live', sel: i.liveId, msg: i.id }; }, calls: function (i) { return { sel: i.id }; },
    wallpapers: function (i) { return V().tab === 'wallpaper' ? { sel: i.id } : {}; },
    messages: function (i) { return { msg: i.id }; }, comments: function (i) { return { msg: i.id }; }, wcposts: function (i) { return { msg: i.id }; }
  };
  function selectItem(col, item) { var p = SEL[col] ? SEL[col](item) : {}; if (Object.keys(p).length) NT.go(p); }

  /* ====================== FORMULIR ====================== */
  function ctxOf(el) { try { return JSON.parse(el.dataset.ctx || '{}'); } catch (e) { return {}; } }
  function needChars() {
    NT.confirm({ title: 'Buat tokoh dulu', message: 'Konten ini butuh tokoh sebagai pengirim atau pemilik. Buat tokoh pertamamu dulu, ya.', confirmText: 'Buat tokoh', cancelText: 'Nanti' }).then(function (ok) {
      if (ok) { NT.go({ section: 'characters' }); openItemForm('characters', null, {}); }
    });
  }
  function openItemForm(col, item, ctx, opts) {
    var S = SCHEMA[col]; ctx = ctx || {}; opts = opts || {};
    if (S.needsChars && !NT.col('characters').length) return needChars();
    var base = item ? Object.assign({}, item) : Object.assign(S.defaults(ctx), ctx);
    var prevView = Object.assign({}, V()), saved = false, id = item ? item.id : '__new__';
    NT.draft = { col: col, id: id, values: Object.assign({}, base) };
    // Item baru belum ada di daftar: hanya pratinjau yang berpindah, daftar editor tetap seperti semula
    if (item) selectItem(col, item);
    else { var pv = SEL[col] ? SEL[col](Object.assign({}, base, { id: id })) : {}; Object.assign(V(), pv); NT.refreshPreview(); }
    NT.openForm({
      title: (item ? 'Ubah ' : 'Buat ') + S.one, fields: S.fields(base), values: base, side: true, submitText: item ? 'Simpan perubahan' : 'Simpan',
      onChange: function (vals) { if (NT.draft) { NT.draft.values = Object.assign({}, base, vals); NT.refreshPreview(); } },
      onSubmit: function (vals, api) {
        var v = Object.assign({}, base, vals); if (S.prepare) S.prepare(v);
        var err = S.validate && S.validate(v, item); if (err) { api.error(err); return false; }
        var draft = NT.draft; NT.draft = null;
        var res = item ? NT.update(col, item.id, v) : NT.add(col, v);
        if (!res) { NT.draft = draft; api.error('Belum bisa menyimpan. Coba foto yang lebih kecil atau ekspor datamu dulu.'); return false; }
        saved = true; selectItem(col, res);
        if (opts.afterSave) opts.afterSave(res);
        NT.notify((item ? 'Perubahan ' : '') + cap(S.one) + (item ? ' disimpan.' : ' berhasil dibuat.'));
        return true;
      },
      onClose: function () { NT.draft = null; if (!saved && !item) Object.assign(V(), prevView); NT.refresh(); }
    });
  }
  function cap(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
  NT.openItemForm = openItemForm;

  /* ====================== AKSI UMUM ====================== */
  function sibPred(col, item) {
    var keys = { messages: 'chatId', comments: 'postId', posts: 'platform', chats: 'platform', stories: 'platform', calls: 'platform', channels: 'serverId', wcposts: 'channelId', livecomments: 'liveId' }, k = keys[col];
    return k ? function (x) { return x[k] === item[k]; } : null;
  }
  NT.act('add', function (el) { openItemForm(el.dataset.col, null, ctxOf(el)); });
  NT.act('edit', function (el) { var it = NT.get(el.dataset.col, el.dataset.id); if (it) openItemForm(el.dataset.col, it); });
  NT.act('sel', function (el) { var it = NT.get(el.dataset.col, el.dataset.id); if (it) selectItem(el.dataset.col, it); });
  NT.act('dup', function (el) {
    var col = el.dataset.col, c = NT.duplicate(col, el.dataset.id); if (!c) return;
    selectItem(col, c); NT.notify('Salinan ' + SCHEMA[col].one + ' dibuat.');
  });
  NT.act('up', function (el) { var it = NT.get(el.dataset.col, el.dataset.id); if (it && NT.move(el.dataset.col, it.id, -1, sibPred(el.dataset.col, it))) NT.refresh(); });
  NT.act('down', function (el) { var it = NT.get(el.dataset.col, el.dataset.id); if (it && NT.move(el.dataset.col, it.id, 1, sibPred(el.dataset.col, it))) NT.refresh(); });
  NT.act('del', function (el) {
    var col = el.dataset.col, id = el.dataset.id, it = NT.get(col, id), S = SCHEMA[col]; if (!it) return;
    var kids = NT.childInfo(col, id);
    var note = col === 'characters' ? '<br><small>Pesan dan unggahan tokoh ini tetap ada dan akan tampil sebagai “Tokoh terhapus”.</small>' : '';
    NT.confirm({ title: 'Hapus ' + S.one + '?', message: 'Kamu akan menghapus ' + S.one + ' <b>“' + esc(snip(S.titleOf(it), 50)) + '”</b>' + (kids ? ' beserta <b>' + esc(kids) + '</b>' : '') + '.' + note + '<br>Kamu masih bisa mengurungkannya sesaat setelah dihapus.', confirmText: 'Hapus', danger: true }).then(function (ok) {
      if (!ok) return;
      var snapshot = NT.remove(col, id); if (!snapshot) return;
      var v = V(), p = { msg: null }; if (v.sel === id) p.sel = null; if (v.sel2 === id) p.sel2 = null; NT.go(p);
      NT.toast(cap(S.one) + ' dihapus.', 'ok', { action: { label: 'Urungkan', fn: function () { if (NT.restore(snapshot)) { NT.refresh(); NT.toast(cap(S.one) + ' dikembalikan.'); } } } });
    });
  });
  NT.act('back', function () { var v = V(); if (v.sel2) NT.go({ sel2: null, msg: null }); else NT.go({ sel: null, msg: null }); });
  NT.act('plat', function (el) { NT.go({ platform: el.dataset.p }); });
  NT.act('subtab', function (el) { NT.go({ tab: el.dataset.tab }); });
  NT.act('allapps', function () { NT.go({ platform: null, tab: null }); });
  NT.onInput('q', function (el) { V().q = el.value; NT.refresh(); });
  NT.onInput('sort', function (el) { V().sort = el.value; NT.refresh(); });
  NT.onInput('owner', function (el) { V().owner = el.value; NT.refresh(); });
  NT.act('quickadd', function (el) {
    var kind = el.dataset.kind, parent = el.dataset.parent, sender = document.getElementById('qs'), text = document.getElementById('qt');
    if (!text || !sender) return;
    if (!text.value.trim()) { NT.toast('Tulis isinya dulu, baru tekan Tambah.', 'warn'); text.focus(); return; }
    var res;
    V().lastSender = sender.value;
    if (kind === 'msg') { var t = NT.nextStamp(parent); res = NT.add('messages', { chatId: parent, senderId: sender.value, text: text.value.trim(), image: '', date: t.date, time: t.time, style: 'normal', status: 'read' }); }
    else res = NT.add('comments', { postId: parent, authorId: sender.value, text: text.value.trim(), likes: 0 });
    if (!res) return;
    NT.focusKey = 'qt'; NT.go({ msg: res.id });
  });
  NT.act('wppick', function (el) {
    var chat = NT.get('chats', el.dataset.id); if (!chat) return;
    var thumbs = NT.col('wallpapers').map(function (w) { return '<button type="button" class="wp-opt ' + (chat.wallpaperId === w.id ? 'on' : '') + '" data-wp="' + w.id + '"><span class="wp-thumb" style="' + esc(NT.wpCss(w)) + '"></span><small>' + esc(w.name) + '</small></button>'; }).join('');
    var m = NT.openModal({
      title: 'Wallpaper chat', size: 'sm',
      body: '<div class="wp-grid"><button type="button" class="wp-opt ' + (!chat.wallpaperId ? 'on' : '') + '" data-wp=""><span class="wp-thumb" style="background:#fff7f9"></span><small>Bawaan</small></button>' + thumbs + '</div><p class="help">Belum cocok? Buat yang baru: warna, pola, atau foto dari perangkatmu.</p>',
      footer: '<button type="button" class="btn ghost" data-cancel>Tutup</button><button type="button" class="btn soft" data-newwp>' + icon('plus', 16) + ' Wallpaper baru</button>'
    });
    m.el.addEventListener('click', function (e) {
      var b = e.target.closest('[data-wp]');
      if (b) { NT.update('chats', chat.id, { wallpaperId: b.dataset.wp }); m.close(); NT.refresh(); NT.notify('Wallpaper chat diganti.'); }
      else if (e.target.closest('[data-newwp]')) { m.close(); openItemForm('wallpapers', null, {}, { afterSave: function (it) { NT.update('chats', chat.id, { wallpaperId: it.id }); NT.refresh(); } }); }
    });
  });

  /* ====================== KOMPONEN DAFTAR ====================== */
  function addBtn(col, label, ctx, cls) { return '<button type="button" class="btn ' + (cls || 'primary') + '" data-act="add" data-col="' + col + '" data-ctx="' + esc(JSON.stringify(ctx || {})) + '">' + icon('plus', 18) + ' ' + esc(label) + '</button>'; }
  function empty(ic, title, text, btn) { return '<div class="empty">' + icon(ic, 42) + '<h3>' + esc(title) + '</h3><p>' + text + '</p>' + (btn || '') + '</div>'; }
  function noResult() { return '<div class="empty small">' + icon('search', 30) + '<p>Tidak ada yang cocok dengan pencarianmu.</p></div>'; }
  function actions(col, id, name, o) {
    o = o || {};
    var b = function (act, ic, label) { return '<button type="button" class="icon-btn sm" data-act="' + act + '" data-col="' + col + '" data-id="' + id + '" aria-label="' + label + ' ' + esc(snip(name, 30)) + '" title="' + label + '">' + icon(ic, 16) + '</button>'; };
    return '<div class="row-actions">' + (o.move ? b('up', 'up', 'Naikkan') + b('down', 'down', 'Turunkan') : '') + b('edit', 'edit', 'Ubah') + (o.noDup ? '' : b('dup', 'copy', 'Buat salinan')) + b('del', 'trash', 'Hapus') + '</div>';
  }
  function row(col, it, o) {
    return '<div class="row ' + (o.sel ? 'sel' : '') + '"><button type="button" class="row-main" data-act="' + (o.act || 'sel') + '" data-col="' + col + '" data-id="' + it.id + '">' + (o.thumb || '') + '<span class="row-txt"><b>' + esc(o.title) + '</b><small>' + esc(o.sub || '') + '</small></span>' + (o.badge || '') + '</button>' + actions(col, it.id, o.title, o) + '</div>';
  }
  function listTop(o) {
    var v = V(), h = '<div class="list-top"><div class="list-title"><h2>' + esc(o.title) + '</h2><span class="count">' + o.count + '</span></div>' + (o.add ? addBtn(o.col, o.add, o.ctx) : '') + '</div>';
    if (o.search || o.sort || o.owner) {
      h += '<div class="filters">' + (o.search ? '<label class="search">' + icon('search', 16) + '<input type="search" data-input="q" data-keep="q-e" value="' + esc(v.q) + '" placeholder="' + esc(o.search) + '" aria-label="' + esc(o.search) + '"></label>' : '');
      if (o.sort) h += '<select data-input="sort" aria-label="Urutkan daftar"><option value="manual"' + (v.sort === 'manual' ? ' selected' : '') + '>Urutan manual</option><option value="name"' + (v.sort === 'name' ? ' selected' : '') + '>Nama A–Z</option><option value="recent"' + (v.sort === 'recent' ? ' selected' : '') + '>Pesan terbaru</option></select>';
      if (o.owner) h += '<select data-input="owner" aria-label="Tampilkan tokoh tertentu"><option value="">Semua tokoh</option>' + charOpts().map(function (c) { return '<option value="' + c[0] + '"' + (v.owner === c[0] ? ' selected' : '') + '>' + esc(c[1]) + '</option>'; }).join('') + '</select>';
      h += '</div>';
    }
    return h;
  }
  function backHead(title, sub, btns) {
    return '<div class="detail-head"><button type="button" class="btn ghost sm" data-act="back">' + icon('left', 16) + ' Kembali</button><div class="dh-t"><h2>' + esc(title) + '</h2><small>' + esc(sub || '') + '</small></div></div>' + (btns ? '<div class="dh-btns">' + btns + '</div>' : '');
  }
  function smallBtn(act, col, id, ic, label, extra) { return '<button type="button" class="btn soft sm" data-act="' + act + '" data-col="' + (col || '') + '" data-id="' + id + '"' + (extra || '') + '>' + icon(ic, 15) + ' ' + label + '</button>'; }
  function thumbOf(c) { return c ? NT.avatar(c, 38) : NT.avatar({ id: 'x', name: '?' }, 38); }
  function tip(t) { return '<p class="tip">' + icon('info', 15) + '<span>' + t + '</span></p>'; }
  function quick(kind, parentId, members) {
    var opts = (members && members.length ? members : NT.col('characters').map(function (c) { return c.id; })).map(function (id) { return '<option value="' + id + '"' + (V().lastSender === id ? ' selected' : '') + '>' + esc(chName(id)) + '</option>'; }).join('');
    var d = 'data-kind="' + kind + '" data-parent="' + parentId + '"';
    return '<div class="quick"><label class="lbl" for="qs">Tambah cepat: pilih pengirim lalu tulis</label><select id="qs" data-keep="qs">' + opts + '</select><div class="quick-row"><input id="qt" type="text" data-keep="qt" data-enter="quickadd" ' + d + ' placeholder="' + (kind === 'msg' ? 'Tulis pesan, tekan Enter' : 'Tulis komentar, tekan Enter') + '" autocomplete="off"><button type="button" class="btn primary" data-act="quickadd" ' + d + '>Tambah</button></div></div>';
  }

  /* ====================== TOKOH ====================== */
  function charactersView() {
    var v = V(), all = NT.col('characters'), q = (v.q || '').toLowerCase();
    var list = all.filter(function (c) { return !q || c.name.toLowerCase().indexOf(q) >= 0 || c.username.toLowerCase().indexOf(q) >= 0; });
    var h = listTop({ title: 'Tokoh', col: 'characters', add: 'Tambah Tokoh', count: all.length, search: all.length > 4 ? 'Cari tokoh…' : '' });
    if (!all.length) return h + empty('users', 'Belum ada tokoh', 'Tokoh adalah pemeran ceritamu. Buat tokoh pertama, lalu pakai mereka di chat dan unggahan.', addBtn('characters', 'Buat tokoh pertama'));
    return h + (list.length ? list.map(function (c) { return row('characters', c, { thumb: NT.avatar(c, 40), title: c.name, sub: '@' + c.username + (c.isPrivate ? ' · privat' : ''), sel: v.sel === c.id }); }).join('') : noResult()) + tip('Klik tokoh untuk melihat kartunya di iPhone. Tokoh yang dihapus tidak menghapus pesan atau unggahannya.');
  }

  /* ====================== MEDIA SOSIAL ====================== */
  function platformGrid() {
    var cards = Object.keys(PLAT).map(function (k) {
      var n = NT.col('chats').filter(function (x) { return x.platform === k; }).length + NT.col('posts').filter(function (x) { return x.platform === k; }).length + NT.col('stories').filter(function (x) { return x.platform === k; }).length + (k === 'dc' ? NT.col('servers').length : 0) + (k === 'wa' ? NT.col('wchannels').length : 0);
      return '<button type="button" class="plat-card" data-act="plat" data-p="' + k + '"><span class="pe">' + PLAT[k].emoji + '</span><b>' + PLAT[k].name + '</b><small>' + PLAT[k].desc + '</small><em>' + n + ' konten</em></button>';
    }).join('');
    return '<div class="list-top"><div class="list-title"><h2>Media Sosial</h2></div></div><p class="lead">Pilih aplikasi yang ingin kamu isi. Tampilannya langsung muncul di iPhone.</p><div class="plat-grid">' + cards + '</div>' + tip('Ini hanya simulasi untuk cerita. Tidak ada akun sungguhan yang dihubungkan.');
  }
  function platBar() {
    var v = V();
    return '<div class="plat-bar"><button type="button" class="btn ghost sm" data-act="allapps">' + icon('grid', 15) + ' Semua aplikasi</button></div><div class="pills" role="tablist" aria-label="Pilih media sosial">' + Object.keys(PLAT).map(function (k) { return '<button type="button" role="tab" aria-selected="' + (v.platform === k) + '" class="pill ' + (v.platform === k ? 'on' : '') + '" data-act="plat" data-p="' + k + '">' + PLAT[k].emoji + ' ' + PLAT[k].name.split(' ')[0] + '</button>'; }).join('') + '</div>' +
      '<div class="subtabs" role="tablist" aria-label="Bagian ' + PLAT[v.platform].name + '">' + TABS[v.platform].map(function (t) { return '<button type="button" role="tab" aria-selected="' + (v.tab === t.id) + '" class="subtab ' + (v.tab === t.id ? 'on' : '') + '" data-act="subtab" data-tab="' + t.id + '">' + icon(t.icon, 16) + ' ' + t.label + '</button>'; }).join('') + '</div>';
  }
  function socialView() {
    var v = V(); if (!v.platform) return platformGrid();
    var pf = v.platform, tab = v.tab, body = '';
    if (pf === 'wa') body = tab === 'chat' ? chatsView('wa') : tab === 'status' ? storiesView('wa') : tab === 'channel' ? wchannelsView() : tab === 'calls' ? callsView() : wallpapersView();
    else if (pf === 'ig') body = tab === 'home' ? postsView('ig') : tab === 'dm' ? chatsView('ig') : tab === 'notes' ? igNotesView() : tab === 'live' ? livesView() : profilesView('ig') + highlightsView();
    else if (pf === 'tt') body = tab === 'home' ? postsView('tt') : tab === 'story' ? storiesView('tt') : tab === 'chat' ? chatsView('tt') : profilesView('tt');
    else if (pf === 'x' || pf === 'fb') body = tab === 'home' ? postsView(pf) : profilesView(pf);
    else body = tab === 'home' ? serversView() : profilesView('dc');
    return platBar() + '<div class="tab-body">' + body + '</div>';
  }

  /* ---- chat (WhatsApp, DM Instagram, chat TikTok) ---- */
  function chatsView(pf) {
    var v = V(), c = NT.get('chats', v.sel);
    if (c && c.platform === pf) return chatDetail(c, pf);
    var list = NT.filteredChats(pf), total = NT.col('chats').filter(function (x) { return x.platform === pf; }).length;
    var label = pf === 'ig' ? 'DM baru' : 'Chat baru', h = listTop({ title: pf === 'ig' ? 'Percakapan DM' : 'Chat', col: 'chats', add: label, ctx: { platform: pf }, count: total, search: 'Cari nama atau isi pesan…', sort: true });
    if (!total) return h + empty('chat', 'Belum ada chat', 'Belum ada chat. Buat chat pertama, pilih tokoh yang terlibat, lalu tulis percakapannya.', addBtn('chats', label, { platform: pf }));
    var manual = v.sort === 'manual' && !v.q;
    return h + (list.length ? list.map(function (x) {
      var n = NT.col('messages').filter(function (m) { return m.chatId === x.id; }).length;
      return row('chats', x, { thumb: NT.avatar({ id: x.id, name: NT.chatName(x) }, 38), title: NT.chatName(x), sub: n + ' pesan' + (pf === 'tt' && x.streak ? ' · 🔥' + x.streak : ''), sel: v.sel === x.id, move: manual });
    }).join('') : noResult()) + tip('Klik chat untuk membuka dan menulis pesannya.');
  }
  function chatDetail(c, pf) {
    var v = V(), msgs = NT.col('messages').filter(function (m) { return m.chatId === c.id; });
    var viewer = chName(c.viewerId), btns = smallBtn('edit', 'chats', c.id, 'edit', 'Ubah chat') + (pf !== 'tt' ? '<button type="button" class="btn soft sm" data-act="wppick" data-id="' + c.id + '">' + icon('image', 15) + ' Wallpaper</button>' : '') + smallBtn('dup', 'chats', c.id, 'copy', 'Buat salinan') + smallBtn('del', 'chats', c.id, 'trash', 'Hapus');
    var h = backHead(NT.chatName(c), (c.memberIds || []).length + ' tokoh · layar milik ' + viewer, btns) + quick('msg', c.id, c.memberIds);
    h += '<div class="list-top mini"><div class="list-title"><h3>Pesan</h3><span class="count">' + msgs.length + '</span></div>' + addBtn('messages', 'Pesan lengkap', { chatId: c.id }, 'soft sm') + '</div>';
    if (!msgs.length) return h + empty('chat', 'Belum ada pesan', 'Belum ada pesan di chat ini. Tulis pesan pertama di kotak “Tambah cepat” di atas.');
    return h + msgs.map(function (m) { return row('messages', m, { thumb: thumbOf(ch(m.senderId)), title: snip(m.text, 60) || (m.image ? '📷 Foto' : 'Pesan'), sub: chName(m.senderId) + ' · ' + (m.time || '') + (m.style !== 'normal' ? ' · ' + m.style : ''), sel: v.msg === m.id, move: true }); }).join('');
  }

  /* ---- postingan (IG, TikTok, X, Facebook) ---- */
  function postsView(pf) {
    var v = V(), p = NT.get('posts', v.sel);
    if (p && p.platform === pf) return postDetail(p, pf);
    var total = NT.col('posts').filter(function (x) { return x.platform === pf; }).length, list = NT.filteredPosts(pf);
    var names = { ig: 'Unggahan Instagram', tt: 'Video TikTok', x: 'Postingan', fb: 'Postingan' }, add = pf === 'tt' ? 'Buat video' : pf === 'ig' ? 'Buat unggahan' : 'Buat postingan';
    var h = listTop({ title: names[pf], col: 'posts', add: add, ctx: { platform: pf }, count: total, search: 'Cari isi atau tokoh…', owner: true });
    if (!total) return h + empty(pf === 'tt' ? 'play' : 'image', 'Belum ada ' + (pf === 'tt' ? 'video' : 'unggahan'), pf === 'tt' ? 'Belum ada video. Buat kartu video dengan mengunggah gambar sampul.' : 'Belum ada unggahan. Buat unggahan pertama dan pilih pemiliknya.', addBtn('posts', add, { platform: pf }));
    var manual = !v.q && !v.owner;
    return h + (list.length ? list.map(function (x) {
      var thumb = x.image ? '<span class="thumb"><img src="' + esc(x.image) + '" alt=""></span>' : thumbOf(ch(x.ownerId));
      return row('posts', x, { thumb: thumb, title: snip(x.text, 56) || 'Unggahan foto', sub: chName(x.ownerId) + ' · ' + NT.fmtDate(x.date) + ' · ' + NT.fmtCount(x.likes) + ' suka', sel: v.sel === x.id, move: manual });
    }).join('') : noResult()) + tip('Klik unggahan untuk melihat komentarnya dan menambah komentar baru.');
  }
  function postDetail(p, pf) {
    var v = V(), cs = NT.col('comments').filter(function (c) { return c.postId === p.id; }), o = ch(p.ownerId);
    var h = backHead(snip(p.text, 40) || 'Unggahan foto', chName(p.ownerId) + ' · ' + NT.fmtDate(p.date) + ' · ' + NT.fmtCount(p.likes) + ' suka', smallBtn('edit', 'posts', p.id, 'edit', 'Ubah') + smallBtn('dup', 'posts', p.id, 'copy', 'Buat salinan') + smallBtn('del', 'posts', p.id, 'trash', 'Hapus'));
    h += '<p class="tip">' + icon('info', 15) + '<span>Suka dan komentar juga bisa dicoba langsung di iPhone. Angkanya ikut tersimpan.</span></p>';
    h += quick('cmt', p.id) + '<div class="list-top mini"><div class="list-title"><h3>' + (pf === 'x' ? 'Balasan' : 'Komentar') + '</h3><span class="count">' + cs.length + '</span></div>' + addBtn('comments', 'Komentar lengkap', { postId: p.id }, 'soft sm') + '</div>';
    if (!cs.length) return h + empty('chat', 'Belum ada komentar', 'Belum ada komentar. Tulis komentar pertama di kotak “Tambah cepat”.');
    return h + cs.map(function (c) { return row('comments', c, { thumb: thumbOf(ch(c.authorId)), title: snip(c.text, 60), sub: chName(c.authorId), sel: v.msg === c.id, move: true }); }).join('');
  }

  /* ---- profil ---- */
  function profilesView(pf) {
    var v = V(), all = NT.col('characters');
    var h = listTop({ title: 'Profil di ' + PLAT[pf].name.split(' ')[0], col: 'characters', add: 'Tambah tokoh', count: all.length });
    if (!all.length) return h + empty('user', 'Belum ada profil', 'Profil diambil dari tokoh. Buat tokoh pertama dulu.', addBtn('characters', 'Buat tokoh pertama'));
    var prof = pf === 'dc' ? '' : '';
    return h + all.map(function (c) {
      var r = (c.rel || {})[pf];
      return row('characters', c, { thumb: NT.avatar(c, 40), title: c.name, sub: '@' + c.username + (pf === 'dc' ? '' : ' · ' + NT.fmtCount(c.followers) + ' pengikut') + (c.isPrivate ? ' · privat' : ' · publik') + (r === 'following' ? ' · diikuti' : ''), sel: (v.sel || firstCharId()) === c.id });
    }).join('') + tip('Klik tokoh untuk melihat profilnya. Tekan ikon pensil untuk mengubah profil, nama, foto, bio, publik atau privat. Ikon tempat sampah menghapus tokoh dari AU ini. Tombol Ikuti bisa dicoba langsung di iPhone.');
  }

  /* ---- story / status ---- */
  function storiesView(pf) {
    var v = V(), label = pf === 'wa' ? 'Status' : 'Story', list = NT.col('stories').filter(function (s) { return s.platform === pf; });
    var h = listTop({ title: label, col: 'stories', add: 'Buat ' + label.toLowerCase(), ctx: { platform: pf }, count: list.length });
    if (!list.length) return h + empty('ring', 'Belum ada ' + label.toLowerCase(), 'Belum ada ' + label.toLowerCase() + '. Buat yang pertama, bisa berisi teks atau foto.', addBtn('stories', 'Buat ' + label.toLowerCase(), { platform: pf }));
    return h + list.map(function (s) { var o = ch(s.ownerId); return row('stories', s, { thumb: thumbOf(o), title: snip(s.text, 50) || '📷 Foto', sub: chName(s.ownerId) + ' · ' + NT.fmtDate(s.date) + ' ' + (s.time || ''), sel: v.sel === s.id, move: true }); }).join('') + tip('Klik ' + label.toLowerCase() + ' untuk membukanya seperti di aplikasi.');
  }

  /* ---- saluran WhatsApp ---- */
  function wchannelsView() {
    var v = V(), w = NT.get('wchannels', v.sel);
    if (w) {
      var ps = NT.col('wcposts').filter(function (p) { return p.channelId === w.id; });
      var h = backHead(w.name, ps.length + ' postingan', smallBtn('edit', 'wchannels', w.id, 'edit', 'Ubah saluran') + smallBtn('dup', 'wchannels', w.id, 'copy', 'Buat salinan') + smallBtn('del', 'wchannels', w.id, 'trash', 'Hapus')) + '<div class="list-top mini"><div class="list-title"><h3>Postingan</h3><span class="count">' + ps.length + '</span></div>' + addBtn('wcposts', 'Buat postingan', { channelId: w.id }, 'primary sm') + '</div>';
      if (!ps.length) return h + empty('hash', 'Belum ada postingan', 'Belum ada postingan di saluran ini. Buat postingan teks atau foto.');
      return h + ps.map(function (p) { return row('wcposts', p, { thumb: p.image ? '<span class="thumb"><img src="' + esc(p.image) + '" alt=""></span>' : '<span class="thumb ph">' + icon('hash', 18) + '</span>', title: snip(p.text, 60) || '📷 Foto', sub: NT.fmtDate(p.date) + ' ' + (p.time || '') + ' · 👍' + p.r1 + ' ❤️' + p.r2, sel: v.msg === p.id, move: true }); }).join('');
    }
    var list = NT.col('wchannels'), hh = listTop({ title: 'Saluran', col: 'wchannels', add: 'Buat saluran', count: list.length });
    if (!list.length) return hh + empty('hash', 'Belum ada saluran', 'Belum ada saluran. Buat saluran fiktif dengan nama dan foto, lalu isi postingannya.', addBtn('wchannels', 'Buat saluran'));
    return hh + list.map(function (x) { return row('wchannels', x, { thumb: NT.avatar({ id: x.id, name: x.name, avatar: x.avatar }, 38), title: x.name, sub: NT.col('wcposts').filter(function (p) { return p.channelId === x.id; }).length + ' postingan', sel: v.sel === x.id, move: true }); }).join('');
  }

  /* ---- panggilan ---- */
  function callsView() {
    var v = V(), list = NT.col('calls').filter(function (c) { return c.platform === 'wa'; });
    var h = listTop({ title: 'Riwayat panggilan', col: 'calls', add: 'Tambah riwayat', ctx: { platform: 'wa' }, count: list.length });
    if (!list.length) return h + empty('phone', 'Belum ada riwayat', 'Belum ada riwayat panggilan. Tambahkan panggilan fiktif untuk ceritamu.', addBtn('calls', 'Tambah riwayat', { platform: 'wa' }));
    var D = { out: 'Keluar', in: 'Masuk', missed: 'Tak terjawab' };
    return h + list.map(function (c) { return row('calls', c, { thumb: thumbOf(ch(c.charId)), title: chName(c.charId), sub: (c.kind === 'video' ? 'Video' : 'Suara') + ' · ' + D[c.dir] + ' · ' + NT.fmtDate(c.date) + ' ' + (c.time || ''), sel: v.sel === c.id, move: true }); }).join('') + tip('Di iPhone, tekan ikon telepon di riwayat atau di dalam chat untuk mencoba layar panggilan simulasi.');
  }

  /* ---- notes instagram ---- */
  function igNotesView() {
    var v = V(), list = NT.col('igNotes');
    var h = listTop({ title: 'Notes Instagram', col: 'igNotes', add: 'Buat Notes', count: list.length });
    if (!list.length) return h + empty('music', 'Belum ada Notes', 'Belum ada Notes. Notes singkat bisa membawa judul lagu dan penyanyi karanganmu sendiri.', addBtn('igNotes', 'Buat Notes'));
    return h + list.map(function (n) { return row('igNotes', n, { thumb: thumbOf(ch(n.ownerId)), title: snip(n.text, 50), sub: chName(n.ownerId) + (n.song ? ' · ♪ ' + n.song : ''), sel: v.sel === n.id, move: true }); }).join('') + tip('Lagu hanya penanda cerita, bukan pemutar musik sungguhan.');
  }

  /* ---- highlight dan Live Instagram ---- */
  function highlightsView() {
    var v = V(), owner = v.sel || firstCharId(), list = NT.col('highlights').filter(function (h) { return h.ownerId === owner; });
    var h = listTop({ title: 'Highlight profil ini', col: 'highlights', add: 'Tambah highlight', ctx: { ownerId: owner }, count: list.length });
    return '<div class="sub-sec">' + h + (list.length ? list.map(function (x) { return row('highlights', x, { thumb: x.image ? '<img class="thumb" src="' + esc(x.image) + '" alt="">' : '<span class="thumb-emoji">' + esc(x.emoji || '✨') + '</span>', title: x.title, sub: chName(x.ownerId) }); }).join('') : '<p class="help">Belum ada highlight untuk profil ini.</p>') + '</div>';
  }
  function livesView() {
    var v = V(), live = NT.get('lives', v.sel);
    if (live) {
      var cs = NT.col('livecomments').filter(function (c) { return c.liveId === live.id; });
      var h = backHead(chName(live.ownerId) + ' sedang Live', NT.fmtCount(live.viewers) + ' penonton · ' + cs.length + ' komentar', smallBtn('edit', 'lives', live.id, 'edit', 'Ubah Live') + smallBtn('dup', 'lives', live.id, 'copy', 'Buat salinan') + smallBtn('del', 'lives', live.id, 'trash', 'Hapus'));
      return h + listTop({ title: 'Komentar', col: 'livecomments', add: 'Tambah komentar', ctx: { liveId: live.id }, count: cs.length }) + (cs.length ? cs.map(function (c) { return row('livecomments', c, { thumb: thumbOf(ch(c.authorId)), title: snip(c.text, 50), sub: chName(c.authorId), sel: v.msg === c.id, move: true }); }).join('') : '<p class="help">Belum ada komentar. Tambahkan komentar supaya layar Live terlihat ramai.</p>');
    }
    var list = NT.col('lives');
    var top = listTop({ title: 'Instagram Live', col: 'lives', add: 'Buat Live', count: list.length });
    if (!list.length) return top + empty('video', 'Belum ada Live', 'Belum ada Live. Buat satu, lalu tambahkan komentar penonton.', addBtn('lives', 'Buat Live'));
    return top + list.map(function (x) { return row('lives', x, { thumb: thumbOf(ch(x.ownerId)), title: chName(x.ownerId), sub: NT.fmtCount(x.viewers) + ' penonton', sel: v.sel === x.id }); }).join('') + tip('Klik Live untuk membuka layarnya di iPhone dan mengelola komentar.');
  }

  /* ---- server Discord ---- */
  function serversView() {
    var v = V(), s = NT.get('servers', v.sel);
    if (s) {
      var chs = NT.col('channels').filter(function (c) { return c.serverId === s.id; }), cur = NT.get('channels', v.sel2);
      if (cur && cur.serverId === s.id) {
        var ms = NT.col('messages').filter(function (m) { return m.chatId === cur.id; });
        var h = backHead((cur.kind === 'voice' ? '🔊 ' : '# ') + cur.name, s.name + ' · ' + (cur.kind === 'voice' ? 'kanal suara' : ms.length + ' pesan'), smallBtn('edit', 'channels', cur.id, 'edit', 'Ubah kanal') + smallBtn('dup', 'channels', cur.id, 'copy', 'Buat salinan') + smallBtn('del', 'channels', cur.id, 'trash', 'Hapus'));
        if (cur.kind === 'voice') return h + empty('volume', 'Kanal suara', 'Ini kanal suara fiktif. Di iPhone, tekan “Mulai Streaming” untuk mencoba tampilan simulasinya. Tidak ada mikrofon atau kamera yang dipakai.');
        h += quick('msg', cur.id) + '<div class="list-top mini"><div class="list-title"><h3>Pesan</h3><span class="count">' + ms.length + '</span></div>' + addBtn('messages', 'Pesan lengkap', { chatId: cur.id }, 'soft sm') + '</div>';
        if (!ms.length) return h + empty('chat', 'Belum ada pesan', 'Belum ada pesan di kanal ini. Tulis yang pertama di kotak “Tambah cepat”.');
        return h + ms.map(function (m) { return row('messages', m, { thumb: thumbOf(ch(m.senderId)), title: snip(m.text, 60) || '📷 Foto', sub: chName(m.senderId) + ' · ' + (m.time || ''), sel: v.msg === m.id, move: true }); }).join('');
      }
      var h2 = backHead(s.name, chs.length + ' kanal', smallBtn('edit', 'servers', s.id, 'edit', 'Ubah server') + smallBtn('dup', 'servers', s.id, 'copy', 'Buat salinan') + smallBtn('del', 'servers', s.id, 'trash', 'Hapus')) +
        '<div class="list-top mini"><div class="list-title"><h3>Kanal</h3><span class="count">' + chs.length + '</span></div><div class="btn-row">' + addBtn('channels', 'Kanal teks', { serverId: s.id, kind: 'text' }, 'primary sm') + addBtn('channels', 'Kanal suara', { serverId: s.id, kind: 'voice' }, 'soft sm') + '</div></div>';
      if (!chs.length) return h2 + empty('hash', 'Belum ada kanal', 'Belum ada kanal. Buat kanal teks atau kanal suara pertama.');
      return h2 + chs.map(function (c) { return row('channels', c, { thumb: '<span class="thumb ph">' + icon(c.kind === 'voice' ? 'volume' : 'hash', 18) + '</span>', title: c.name, sub: c.kind === 'voice' ? 'Kanal suara' : NT.col('messages').filter(function (m) { return m.chatId === c.id; }).length + ' pesan', sel: v.sel2 === c.id, move: true }); }).join('');
    }
    var list = NT.col('servers'), hh = listTop({ title: 'Server', col: 'servers', add: 'Buat server', count: list.length });
    if (!list.length) return hh + empty('hash', 'Belum ada server', 'Belum ada server. Buat server fiktif, lalu isi kanal teks dan kanal suaranya.', addBtn('servers', 'Buat server'));
    return hh + list.map(function (x) { return row('servers', x, { thumb: '<span class="thumb ph" style="background:' + esc(x.color || '#f4a8bd') + '">' + (x.icon ? '<img src="' + esc(x.icon) + '" alt="">' : esc(x.emoji || x.name.charAt(0))) + '</span>', title: x.name, sub: NT.col('channels').filter(function (c) { return c.serverId === x.id; }).length + ' kanal', sel: v.sel === x.id, move: true }); }).join('');
  }

  /* ---- wallpaper ---- */
  function wallpapersView() {
    var v = V(), list = NT.col('wallpapers');
    var h = listTop({ title: 'Wallpaper chat', col: 'wallpapers', add: 'Buat wallpaper', count: list.length });
    if (!list.length) return h + empty('image', 'Belum ada wallpaper', 'Belum ada wallpaper. Buat dari warna, pola, atau foto dari perangkatmu.', addBtn('wallpapers', 'Buat wallpaper'));
    return h + list.map(function (w) {
      var used = NT.col('chats').filter(function (c) { return c.wallpaperId === w.id; }).length;
      return row('wallpapers', w, { thumb: '<span class="wp-thumb" style="' + esc(NT.wpCss(w)) + '"></span>', title: w.name, sub: ({ color: 'Warna polos', pattern: 'Pola', image: 'Foto' })[w.type] + ' · dipakai ' + used + ' chat', sel: v.sel === w.id, move: true });
    }).join('') + tip('Pasang wallpaper ke chat lewat tombol “Wallpaper” di dalam chat. Untuk layar utama dan layar kunci, pilih di tab Tampilan.');
  }

  /* ====================== NOTES CERITA ====================== */
  function notesView() {
    var v = V(), list = NT.col('notes'), q = (v.q || '').toLowerCase();
    var f = list.filter(function (n) { return !q || (n.title || '').toLowerCase().indexOf(q) >= 0 || (n.body || '').toLowerCase().indexOf(q) >= 0; });
    var h = listTop({ title: 'Notes Cerita', col: 'notes', add: 'Buat Notes', count: list.length, search: list.length > 4 ? 'Cari judul atau isi…' : '' });
    h += '<div class="model-row"><span class="lbl">Mulai dari model:</span>' + NT.TEMPLATES.map(function (t) { return '<button type="button" class="chip-btn" data-act="add" data-col="notes" data-ctx="' + esc(JSON.stringify({ template: t[0] })) + '">' + t[1] + '</button>'; }).join('') + '</div>';
    if (!list.length) return h + empty('file', 'Belum ada Notes', 'Belum ada Notes cerita. Pilih salah satu model di atas untuk mulai menulis narasi atau adegan.', '');
    var tn = {}; NT.TEMPLATES.forEach(function (t) { tn[t[0]] = t[1]; });
    return h + (f.length ? f.map(function (n) { return row('notes', n, { thumb: '<span class="thumb ph">' + icon('file', 18) + '</span>', title: n.title || 'Tanpa judul', sub: (tn[n.template] || 'Catatan') + ' · ' + snip(n.body, 40), sel: v.sel === n.id, move: !q }); }).join('') : noResult()) + tip('Urutan di daftar ini adalah urutan di aplikasi Notes iPhone. Pakai tombol panah untuk mengatur ulang.');
  }

  /* ====================== PENGATURAN ====================== */
  function settingsView() {
    var v = V(), au = NT.au(), tab = v.tab || 'display';
    var tabs = [['display', 'Tampilan', 'spark'], ['wallpaper', 'Wallpaper', 'image'], ['info', 'Info AU', 'book'], ['data', 'Data', 'download']];
    var bar = '<div class="subtabs" role="tablist">' + tabs.map(function (t) { return '<button type="button" role="tab" aria-selected="' + (tab === t[0]) + '" class="subtab ' + (tab === t[0] ? 'on' : '') + '" data-act="subtab" data-tab="' + t[0] + '">' + icon(t[2], 16) + ' ' + t[1] + '</button>'; }).join('') + '</div>';
    if (tab === 'display') return bar + '<div class="tab-body">' + displayView() + '</div>';
    if (tab === 'wallpaper') return bar + '<div class="tab-body">' + wallpapersView() + '</div>';
    if (tab === 'data') {
      var kb = Math.round(NT.usage() / 1024), pct = Math.min(100, Math.round(NT.usage() / (5 * 1024 * 1024) * 100));
      return bar + '<div class="tab-body"><div class="card"><h3>Penyimpanan di peramban ini</h3><p>Data needtalk disimpan di peramban (localStorage) di perangkat ini, belum di server. Kira-kira terpakai <b>' + (kb > 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB') + '</b> dari sekitar 5 MB.</p><div class="meter" role="img" aria-label="Penyimpanan terpakai ' + pct + ' persen"><i style="width:' + Math.max(2, pct) + '%"></i></div>' + (NT.isMemoryOnly() ? '<p class="warn">Peramban ini memblokir penyimpanan. Data hanya bertahan selama halaman terbuka. Segera ekspor datamu.</p>' : '') + '</div>' +
        '<div class="card"><h3>Cadangkan dan pindahkan</h3><p>Ekspor membuat file .json yang bisa kamu simpan atau buka di perangkat lain.</p><div class="btn-row"><button type="button" class="btn soft" data-act="export-au">' + icon('download', 16) + ' Ekspor AU ini</button><button type="button" class="btn soft" data-act="export-all">' + icon('download', 16) + ' Ekspor semua AU</button><button type="button" class="btn soft" data-act="import-pick">' + icon('upload', 16) + ' Impor file</button></div></div>' +
        '<div class="card danger-zone"><h3>Hapus AU ini</h3><p>Semua tokoh, chat, unggahan, dan foto di AU ini akan dihapus. Kamu bisa mengurungkannya sesaat setelahnya.</p><button type="button" class="btn danger" data-act="del-au-here">' + icon('trash', 16) + ' Hapus AU ini</button></div></div>';
    }
    return bar + '<div class="tab-body"><div class="card"><h3>' + esc(au.title) + '</h3><p>' + esc(au.description || 'Belum ada deskripsi.') + '</p><button type="button" class="btn soft" data-act="edit-au-here">' + icon('edit', 16) + ' Ubah judul dan deskripsi</button></div>' +
      '<div class="card"><h3>Isi AU ini</h3><p>' + NT.countContent(au) + ' konten · ' + NT.col('characters').length + ' tokoh · ' + NT.col('wallpapers').length + ' wallpaper.</p><button type="button" class="btn ghost" data-act="show-guide">' + icon('book', 16) + ' Lihat panduan singkat</button></div></div>';
  }

  /* ====================== PANEL TAMPILAN ====================== */
  // Setiap perubahan langsung tersimpan di AU yang aktif dan langsung terlihat di iPhone.
  function displayView() {
    var d = NT.display(), wps = NT.col('wallpapers'), au = NT.au();
    var seg = function (k, opts, cur, label) {
      return '<div class="seg" role="radiogroup" aria-label="' + esc(label) + '">' + opts.map(function (o) { return '<button type="button" role="radio" aria-checked="' + (cur === o[0]) + '" class="seg-b ' + (cur === o[0] ? 'on' : '') + '" data-act="disp" data-k="' + k + '" data-v="' + o[0] + '">' + o[1] + '</button>'; }).join('') + '</div>';
    };
    var sel = function (k, label, opts, cur, help) {
      return '<label class="lbl" for="d_' + k + '">' + label + '</label><select id="d_' + k + '" data-input="dispsel" data-k="' + k + '">' + opts.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (String(cur) === String(o[0]) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>' + (help ? '<p class="help">' + help + '</p>' : '');
    };
    var rng = function (k, label, min, max, step, cur, unit) {
      return '<label class="lbl" for="d_' + k + '">' + label + '</label><div class="range-row"><input id="d_' + k + '" type="range" min="' + min + '" max="' + max + '" step="' + step + '" value="' + cur + '" data-input="disprng" data-k="' + k + '" data-unit="' + unit + '"><output id="rv_' + k + '">' + cur + unit + '</output></div>';
    };
    var wpOpts = [['', 'Bawaan needtalk']].concat(wps.map(function (w) { return [w.id, w.name]; }));
    var sw = Object.keys(NT.ACCENTS).map(function (k) { return '<button type="button" class="swatch ' + (d.accent === k ? 'on' : '') + '" style="background:' + NT.ACCENTS[k][1] + ';--ring:' + NT.ACCENTS[k][0] + '" data-act="disp" data-k="accent" data-v="' + k + '" aria-label="Warna ' + k + '" aria-pressed="' + (d.accent === k) + '">' + (d.accent === k ? icon('check', 16) : '') + '</button>'; }).join('');
    return '<div class="list-top"><div class="list-title"><h2>Tampilan</h2></div></div><p class="lead">Atur tampilan iPhone untuk AU ini. Perubahan langsung terlihat di iPhone dan tersimpan otomatis.</p>' +
      '<div class="card"><h3>Tema layar iPhone</h3>' + seg('theme', [['light', 'Terang'], ['dark', 'Gelap'], ['auto', 'Ikuti tema needtalk']], d.theme, 'Tema layar iPhone') + '<p class="help">“Ikuti tema needtalk” mengikuti tombol bulan/matahari di bagian atas aplikasi. Tiap chat juga bisa diberi tema sendiri lewat menu Ubah chat.</p></div>' +
      '<div class="card"><h3>Wallpaper</h3>' + sel('homeWp', 'Wallpaper layar utama', wpOpts, d.homeWp) + sel('lockWp', 'Wallpaper layar kunci', wpOpts, d.lockWp, 'Wallpaper chat diatur per percakapan lewat tombol Wallpaper di dalam chat.') +
      '<div class="btn-row"><button type="button" class="btn soft sm" data-act="add" data-col="wallpapers">' + icon('plus', 15) + ' Buat wallpaper baru</button><button type="button" class="btn ghost sm" data-act="subtab" data-tab="wallpaper">Kelola wallpaper</button></div><p class="help">Di formulir wallpaper ada pengaturan <b>lapisan gelap/terang</b> supaya ikon dan teks tetap terbaca.</p></div>' +
      '<div class="card"><h3>Warna aksen</h3><div class="swatches">' + sw + '</div></div>' +
      '<div class="card"><h3>Status bar</h3>' + sel('statusbar', 'Tampilan status bar', [['normal', 'Lengkap (jam, sinyal, Wi-Fi, baterai)'], ['minimal', 'Ringkas (jam dan baterai)'], ['sembunyi', 'Sembunyikan']], d.statusbar) +
      '<label class="lbl" for="d_clock">Jam di status bar</label><input id="d_clock" type="time" value="' + esc((au.settings && au.settings.clock) || '09:41') + '" data-input="clock" style="max-width:160px">' + rng('battery', 'Isi baterai', 5, 100, 1, d.battery, '%') + sel('camera', 'Bentuk kamera depan', [['notch', 'Poni (seperti iPhone 13 Pro)'], ['island', 'Dynamic Island']], d.camera) + '</div>' +
      '<div class="card"><h3>Avatar dan teks</h3>' + sel('avatarShape', 'Bentuk avatar', [['bulat', 'Bulat'], ['membulat', 'Kotak membulat'], ['kotak', 'Kotak']], d.avatarShape) + rng('avatarScale', 'Ukuran avatar', 80, 130, 5, d.avatarScale, '%') + rng('textScale', 'Ukuran teks di dalam aplikasi', 85, 130, 5, d.textScale, '%') + '</div>' +
      '<div class="card"><h3>Layar penuh dan atur ulang</h3><div class="btn-row"><button type="button" class="btn soft" data-act="fs">' + icon('maximize', 16) + ' Pratinjau layar penuh</button><button type="button" class="btn ghost" data-act="disp-reset">' + icon('undo', 16) + ' Kembalikan ke awal</button></div></div>';
  }
  NT.act('disp', function (el) { NT.setDisplay((function (o) { o[el.dataset.k] = el.dataset.v; return o; })({})); NT.refresh(); });
  NT.onInput('dispsel', function (el) { var o = {}; o[el.dataset.k] = el.value; NT.setDisplay(o); NT.refreshPreview(); });
  NT.onInput('disprng', function (el) {
    var o = {}; o[el.dataset.k] = Number(el.value); NT.setDisplay(o, true);
    var out = document.getElementById('rv_' + el.dataset.k); if (out) out.textContent = el.value + el.dataset.unit;
    NT.refreshPreview();
  });
  NT.act('disp-reset', function () {
    NT.confirm({ title: 'Kembalikan tampilan ke awal?', message: 'Tema, wallpaper layar utama dan kunci, warna aksen, status bar, avatar, dan ukuran teks untuk AU ini akan kembali ke bawaan. Isi ceritamu tidak berubah.', confirmText: 'Kembalikan', danger: true }).then(function (ok) {
      if (ok && NT.resetDisplay()) { NT.refresh(); NT.notify('Tampilan dikembalikan ke awal.'); }
    });
  });
  NT.onInput('clock', function (el) { if (!el.value) return; var au = NT.au(); NT.updateAu(au.id, { settings: Object.assign({}, au.settings, { clock: el.value }) }); NT.refreshPreview(); });

  NT.renderEditor = function () {
    var v = V();
    switch (v.section) {
      case 'characters': return charactersView();
      case 'social': return socialView();
      case 'notes': return notesView();
      default: return settingsView();
    }
  };
})();
