/* sample.js - contoh AU supaya pemula langsung punya gambaran. Semua bisa diubah atau dihapus. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT;

  // Membuat gambar contoh (gradasi + emoji) tanpa file luar
  NT.svgPhoto = function (a, b, emoji) {
    var s = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' + a + '"/><stop offset="1" stop-color="' + b + '"/></linearGradient></defs><rect width="600" height="600" fill="url(#g)"/><text x="300" y="370" font-size="220" text-anchor="middle">' + emoji + '</text></svg>';
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(s);
  };

  NT.makeSampleAu = function () {
    var D = NT.today().date, uid = NT.uid, ph = NT.svgPhoto, t = Date.now();
    var raya = uid('ct'), dimas = uid('ct'), nala = uid('ct');
    var wp1 = uid('wp'), wp2 = uid('wp'), wp3 = uid('wp');
    var chWA = uid('ch'), chGrup = uid('ch'), chIG = uid('ch'), chTT = uid('ch');
    var post1 = uid('po'), post2 = uid('po'), post3 = uid('po');
    var srv = uid('sv'), cUmum = uid('cn'), cTugas = uid('cn'), cSuara = uid('cn');
    var wch = uid('wc');
    var rel = function (o) { return Object.assign({ ig: 'none', tt: 'none', x: 'none', fb: 'none' }, o || {}); };
    var msg = function (chatId, senderId, text, time, extra) {
      return Object.assign({ id: uid('ms'), chatId: chatId, senderId: senderId, text: text, image: '', date: D, time: time, style: 'normal', status: 'read' }, extra || {});
    };
    var post = function (o) {
      return Object.assign({ id: uid('po'), platform: 'ig', ownerId: raya, text: '', image: '', date: D, time: '08:00', likes: 0, liked: false, reposts: 0, reposted: false, hearts: 0, reacted: '', privacy: 'publik', extraComments: 0 }, o);
    };

    var characters = [
      { id: raya, name: 'Raya Senja', username: 'raya.senja', avatar: ph('#fbd0dd', '#f4a8bd', '🌸'), pronouns: 'dia/ia', bio: 'Mahasiswi sastra. Suka hujan dan kopi susu ☕', info: 'Semester 5, tinggal di kos dekat kampus. Pendiam tapi suka menulis.', isPrivate: false, followers: 1280, following: 310, rel: rel({ ig: 'following', x: 'following', fb: 'following' }), dstatus: 'online', cstatus: 'Lagi menulis cerpen' },
      { id: dimas, name: 'Dimas Aksara', username: 'dimasaksara', avatar: ph('#e8cdb9', '#c9a38d', '🎧'), pronouns: 'dia/ia', bio: 'Anak teknik yang diam-diam suka puisi.', info: 'Teman sekelas Raya. Selalu bawa earphone.', isPrivate: true, followers: 420, following: 198, rel: rel({ tt: 'following', x: 'none' }), dstatus: 'idle', cstatus: '' },
      { id: nala, name: 'Nala Prameswari', username: 'nalanala', avatar: ph('#f7dfe6', '#e9b7c7', '🐱'), pronouns: 'dia/ia', bio: 'Ketua klub bahasa. Tukang foto jajanan.', info: 'Sahabat Raya sejak SMA.', isPrivate: false, followers: 5400, following: 640, rel: rel({ ig: 'following', tt: 'following', x: 'following', fb: 'none' }), dstatus: 'dnd', cstatus: 'Jangan ganggu, lagi rapat' }
    ];
    characters[0].banner = ph('#f9c6d6', '#e2859f', '🌷'); characters[0].verified = true; characters[0].location = 'Bandung'; characters[0].website = 'linktr.ee/raya.senja'; characters[0].joined = 'Maret 2021';
    characters[1].banner = ph('#d9cbc5', '#a98b7d', '🎧'); characters[1].location = 'Bandung'; characters[1].joined = 'Agustus 2020';
    characters[2].banner = ph('#f7dfe6', '#e9b7c7', '📸'); characters[2].verified = true; characters[2].location = 'Jakarta'; characters[2].website = 'klubbahasa.id'; characters[2].joined = 'Januari 2019';
    var hl = function (o, title, emoji) { return { id: uid('hl'), ownerId: o, title: title, image: '', emoji: emoji }; };
    var highlights = [hl(raya, 'Kampus', '🎓'), hl(raya, 'Kopi', '☕'), hl(raya, 'Hujan', '🌧️'), hl(raya, 'Buku', '📚'), hl(nala, 'Jajan', '🍡')];
    var liveId = uid('lv'), lc = function (a, t) { return { id: uid('lc'), liveId: liveId, authorId: a, text: t }; };
    var lives = [{ id: liveId, ownerId: nala, viewers: 1280, image: '' }];
    var livecomments = [lc(raya, 'Halo kak Nala! 👋'), lc(dimas, 'Suaranya jelas banget'), lc(raya, 'Jajan apa hari ini?'), lc(dimas, 'Lanjut dong 🔥')];
    var wallpapers = [
      { id: wp1, name: 'Pink Lembut', type: 'color', color: '#fde8ef', pattern: 'dots', image: '' },
      { id: wp2, name: 'Titik Hangat', type: 'pattern', color: '#fff5f8', pattern: 'dots', image: '' },
      { id: wp3, name: 'Hati Kecil', type: 'pattern', color: '#fdeee9', pattern: 'hearts', image: '' }
    ];
    var chats = [
      { id: chWA, platform: 'wa', title: '', memberIds: [raya, dimas], viewerId: raya, wallpaperId: wp2, unread: 2, streak: 0, pinned: true },
      { id: chGrup, platform: 'wa', title: 'Kelompok Tugas 📚', memberIds: [raya, dimas, nala], viewerId: raya, wallpaperId: wp3, unread: 0, streak: 0 },
      { id: chIG, platform: 'ig', title: '', memberIds: [raya, nala], viewerId: raya, wallpaperId: wp1, unread: 1, streak: 0 },
      { id: chTT, platform: 'tt', title: '', memberIds: [dimas, nala], viewerId: dimas, wallpaperId: '', unread: 0, streak: 12 }
    ];
    var messages = [
      msg(chWA, dimas, 'Raya, kamu sudah sampai kampus?', '07:12'),
      msg(chWA, raya, 'Belum, masih hujan di jalan 🌧️', '07:14', { status: 'read' }),
      msg(chWA, dimas, 'Nih, aku foto langitnya dari lantai 3. Bagus banget.', '07:15', { image: ph('#cfd8e6', '#f4c7d3', '🌧️') }),
      msg(chWA, raya, 'Cantik. Tunggu aku ya, bawa payung kok.', '07:16', { status: 'delivered' }),
      msg(chWA, dimas, 'Oke. Aku tunggu di tangga depan.', '07:17'),
      msg(chWA, dimas, 'Jangan lari, nanti jatuh.', '07:17', { style: 'penting' }),
      msg(chGrup, nala, 'Teman-teman, tugas kelompok dikumpul Jumat ya!', '19:02'),
      msg(chGrup, dimas, 'Siap. Bagianku sudah 80%.', '19:05'),
      msg(chGrup, raya, 'Aku kirim draf pembukanya malam ini 🙏', '19:08', { status: 'sent' }),
      msg(chIG, nala, 'Ray, postinganmu keren banget! Itu di mana?', '20:30'),
      msg(chIG, raya, 'Di taman belakang kampus. Besok aku ajak kamu.', '20:33'),
      msg(chTT, nala, 'Streak kita sudah 12 hari lho 🔥', '21:00'),
      msg(chTT, dimas, 'Jangan sampai putus ya.', '21:02'),
      msg(cUmum, nala, 'Selamat datang di Klub Bahasa! 🎉', '10:00'),
      msg(cUmum, raya, 'Halo semuanya, senang bergabung.', '10:03'),
      msg(cTugas, dimas, 'Pengumpulan tugas puisi paling lambat Minggu malam.', '11:20')
    ];
    var posts = [
      post({ id: post1, platform: 'ig', ownerId: raya, text: 'Hujan pertama bulan ini. Kopi hangat, buku, dan kamu yang diam di seberang meja.', image: ph('#fbd0dd', '#e9b7c7', '☕'), time: '08:30', likes: 342, extraComments: 18 }),
      post({ id: post2, platform: 'ig', ownerId: nala, text: 'Jajan sore bareng anak klub 🍡', image: ph('#f9dfc4', '#f4a8bd', '🍡'), time: '16:10', likes: 1200, liked: true }),
      post({ id: post3, platform: 'tt', ownerId: dimas, text: 'Cover lagu buat seseorang yang tidak mau kusebut namanya 🎸', image: ph('#d9bfb0', '#a67c6d', '🎸'), time: '22:15', likes: 8800, extraComments: 120 }),
      post({ platform: 'x', ownerId: raya, text: 'Hari ini hujan lagi. Kopi, buku, dan playlist yang itu-itu saja ☕', time: '07:20', likes: 212, reposts: 8, extraComments: 3 }),
      post({ platform: 'x', ownerId: nala, text: 'Kenapa hujan selalu bikin orang jadi puitis? Aku cuma jadi ngantuk.', time: '09:00', likes: 540, reposts: 32, extraComments: 4 }),
      post({ platform: 'x', ownerId: dimas, text: 'Dosen: "Kumpul Jumat." Aku: *sudah menulis 3 kata*', time: '13:45', likes: 98, reposts: 5 }),
      post({ platform: 'fb', ownerId: raya, text: 'Akhirnya ikut lomba cerpen kampus. Doakan ya!', image: ph('#fde8ef', '#f4a8bd', '📝'), time: '12:00', likes: 64, hearts: 21, reacted: 'suka', privacy: 'teman' })
    ];
    var comments = [
      { id: uid('cm'), postId: post1, authorId: nala, text: 'Fix ini harus jadi cerpen!', likes: 12 },
      { id: uid('cm'), postId: post1, authorId: dimas, text: 'Siapa yang diam di seberang meja? 👀', likes: 30 },
      { id: uid('cm'), postId: post2, authorId: raya, text: 'Ajak aku lain kali!', likes: 3 },
      { id: uid('cm'), postId: post3, authorId: nala, text: 'Suaranya bagus banget, Dim.', likes: 41 }
    ];
    var stories = [
      { id: uid('st'), platform: 'wa', ownerId: nala, text: 'Rapat klub sampai malam 😮‍💨', image: '', bg: '#f4a8bd', date: D, time: '18:20' },
      { id: uid('st'), platform: 'wa', ownerId: dimas, text: 'Langit sore tadi', image: ph('#f7c9b6', '#e59a9a', '🌇'), bg: '#f4a8bd', date: D, time: '17:05' },
      { id: uid('st'), platform: 'tt', ownerId: nala, text: 'Latihan debat dulu~', image: '', bg: '#e9c9b8', date: D, time: '15:30' }
    ];
    var notes = [
      { id: uid('nt'), title: 'Pembuka: Hujan Pertama', template: 'pembuka', povId: '', place: 'Halte depan kampus', whenText: 'Senin pagi, 07.10', body: 'Hujan turun tanpa aba-aba. Raya berdiri di bawah atap halte, memeluk buku catatannya erat-erat. Dari seberang jalan, seseorang melambai dengan payung terlalu kecil untuk dua orang.' },
      { id: uid('nt'), title: 'Yang tidak Raya katakan', template: 'monolog', povId: raya, place: '', whenText: '', body: 'Kenapa aku selalu menunggu dia duluan yang bicara?\nPadahal aku tahu, kalau aku diam terus, hujan ini hanya akan jadi hujan biasa.' },
      { id: uid('nt'), title: 'Di tangga depan', template: 'percakapan', povId: '', place: '', whenText: '', body: 'Dimas: Kamu telat lima menit.\nRaya: Hujannya yang telat berhenti.\nDimas: Alasan.\nRaya: Alasan yang bagus, kan?' }
    ];
    var igNotes = [
      { id: uid('in'), ownerId: raya, text: 'Lagi dengerin ini terus 🌧️', song: 'Hujan di Bulan Desember', singer: 'Penyanyi Fiktif' },
      { id: uid('in'), ownerId: nala, text: 'Siapa mau jajan?', song: '', singer: '' }
    ];
    var servers = [{ id: srv, name: 'Klub Bahasa', emoji: '📖', color: '#f4a8bd', icon: '', desc: 'Tempat anak klub bahasa ngobrol.' }];
    var channels = [
      { id: cUmum, serverId: srv, name: 'umum', kind: 'text', topic: 'Ngobrol santai' },
      { id: cTugas, serverId: srv, name: 'tugas-puisi', kind: 'text', topic: 'Info tugas dan lomba' },
      { id: cSuara, serverId: srv, name: 'Ruang Belajar', kind: 'voice', topic: '' }
    ];
    var wchannels = [{ id: wch, name: 'Kabar Kampus', avatar: ph('#fbd0dd', '#e2859f', '📢'), desc: 'Info resmi dan tidak resmi seputar kampus.' }];
    var wcposts = [
      { id: uid('wp'), channelId: wch, text: 'Pendaftaran lomba cerpen dibuka sampai Jumat!', image: '', date: D, time: '07:00', r1: 124, r2: 40, r3: 3 },
      { id: uid('wp'), channelId: wch, text: 'Perpustakaan buka sampai jam 9 malam selama minggu ujian.', image: ph('#f5e1d5', '#e9b7c7', '📚'), date: D, time: '12:30', r1: 88, r2: 12, r3: 1 }
    ];
    var calls = [
      { id: uid('ca'), platform: 'wa', charId: dimas, kind: 'voice', dir: 'in', date: D, time: '21:40', duration: '12:05' },
      { id: uid('ca'), platform: 'wa', charId: nala, kind: 'video', dir: 'out', date: D, time: '19:15', duration: '45:10' },
      { id: uid('ca'), platform: 'wa', charId: dimas, kind: 'voice', dir: 'missed', date: D, time: '06:50', duration: '' }
    ];

    return {
      id: uid('au'), title: 'Senja di Kampus', description: 'Contoh AU: kisah Raya, Dimas, dan Nala di sebuah kampus yang sering hujan. Ubah atau hapus sesukamu!',
      createdAt: t, updatedAt: t, settings: { clock: '09:41' },
      data: { highlights: highlights, lives: lives, livecomments: livecomments, characters: characters, chats: chats, messages: messages, posts: posts, comments: comments, stories: stories, notes: notes, igNotes: igNotes, servers: servers, channels: channels, wchannels: wchannels, wcposts: wcposts, calls: calls, wallpapers: wallpapers }
    };
  };
})();
