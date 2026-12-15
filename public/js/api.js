/* api.js - komunikasi dengan server (api.php) dan sinkronisasi data AU ke akun.
   Jika server tidak ada (misalnya index.html dibuka langsung dari folder), aplikasi otomatis berjalan sebagai "tamu":
   data hanya tersimpan di peramban. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT;
  var A = NT.api = { csrf: '', user: null, available: false };

  A.call = function (method, path, body) {
    var opt = { method: method, credentials: 'same-origin', headers: { 'X-CSRF-Token': A.csrf } };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch('api/' + path, opt).then(function (r) {
      return r.text().then(function (t) {
        var j; try { j = JSON.parse(t); } catch (e) { var er = new Error('Server tidak menjawab dengan benar.'); er.code = 'NOAPI'; throw er; }
        if (!r.ok) { var e2 = new Error((j && (j.error || j.message)) || 'Terjadi kesalahan.'); e2.status = r.status; throw e2; }
        return j;
      });
    });
  };
  A.me = function () {
    return A.call('GET', 'me').then(function (j) { A.available = true; A.csrf = j.csrf; A.user = j.user; return j; })
      .catch(function () { A.available = false; A.user = null; return null; });
  };
  function authed(j) { A.csrf = j.csrf; A.user = j.user; return j.user; }
  A.login = function (email, password) { return A.call('POST', 'login', { email: email, password: password }).then(authed); };
  A.register = function (name, email, password) { return A.call('POST', 'register', { name: name, email: email, password: password }).then(authed); };
  A.logout = function () { return A.call('POST', 'logout').then(function (j) { A.csrf = j.csrf; A.user = null; }); };
  A.fetchAus = function () { return A.call('GET', 'aus'); };

  /* ---------- sinkronisasi ---------- */
  var synced = {}, timer = null, retry = null, busy = false, again = false;
  var S = NT.sync = { state: 'idle', message: '' };
  function setState(st, msg) {
    S.state = st; S.message = msg || '';
    [].forEach.call(document.querySelectorAll('.sync-dot'), function (d) { d.dataset.state = st; d.title = S.label(); });
    var l = document.getElementById('sync-label'); if (l) l.textContent = S.label();
  }
  S.label = function () {
    if (!A.user) return NT.api.available ? 'Mode tamu: data hanya di peramban ini' : 'Tanpa server: data hanya di peramban ini';
    return ({ idle: 'Tersimpan di akunmu', saving: 'Menyimpan ke akun…', saved: 'Tersimpan di akunmu', error: S.message || 'Belum tersambung. Akan dicoba lagi.' })[S.state];
  };
  S.reset = function (list) { synced = {}; (list || []).forEach(function (a) { synced[a.id] = a.updatedAt || 0; }); setState('idle'); };
  S.stop = function () { clearTimeout(timer); clearTimeout(retry); synced = {}; };

  NT.syncSoon = function () {
    if (!A.user) return;
    setState('saving'); clearTimeout(timer); timer = setTimeout(S.flush, 700);
  };
  S.flush = function () {
    clearTimeout(timer);
    if (!A.user) return Promise.resolve();
    if (busy) { again = true; return Promise.resolve(); }
    var aus = NT.aus(), ids = {}, jobs = [];
    aus.forEach(function (a) { ids[a.id] = 1; if (synced[a.id] !== (a.updatedAt || 0)) jobs.push({ put: a, at: a.updatedAt || 0 }); });
    Object.keys(synced).forEach(function (id) { if (!ids[id]) jobs.push({ del: id }); });
    if (!jobs.length) { setState('saved'); return Promise.resolve(); }
    busy = true; setState('saving');
    var chain = Promise.resolve();
    jobs.forEach(function (j) {
      chain = chain.then(function () {
        if (j.put) return A.call('PUT', 'aus/' + encodeURIComponent(j.put.id), j.put).then(function () { synced[j.put.id] = j.at; });
        return A.call('DELETE', 'aus/' + encodeURIComponent(j.del)).then(function () { delete synced[j.del]; });
      });
    });
    return chain.then(function () { busy = false; setState('saved'); if (again) { again = false; S.flush(); } })
      .catch(function (e) {
        busy = false; again = false;
        if (e.status === 401) { setState('error', 'Sesi berakhir. Masuk lagi untuk menyimpan ke akun.'); if (NT.onSessionLost) NT.onSessionLost(); return; }
        setState('error', e.status === 413 ? 'Data terlalu besar untuk server. Kurangi foto, lalu coba lagi.' : (e.code === 'NOAPI' || !e.status ? 'Tidak ada koneksi. Data aman di peramban, akan dicoba lagi.' : e.message));
        clearTimeout(retry); retry = setTimeout(S.flush, 12000);
      });
  };
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden' && A.user && S.state === 'saving') S.flush(); });
  window.addEventListener('online', function () { if (A.user) S.flush(); });
})();
