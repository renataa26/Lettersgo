/* export.js - mengunduh layar iPhone sebagai gambar (PNG/JPG) seperti screenshot. */
window.NT = window.NT || {};
(function () {
  var NT = window.NT, esc = NT.esc, icon = NT.icon;

  function fileName(ext) {
    var au = NT.au(), v = NT.view, d = new Date(), p = function (n) { return String(n).padStart(2, '0'); };
    var base = (au ? au.title : 'needtalk').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'needtalk';
    return base + '-' + (v.platform || v.section || 'layar') + '-' + d.getFullYear() + p(d.getMonth() + 1) + p(d.getDate()) + '-' + p(d.getHours()) + p(d.getMinutes()) + '.' + ext;
  }
  function roundRect(g, x, y, w, h, r) { g.beginPath(); g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r); g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath(); }

  // mode: 'iphone' (ukuran layar iPhone) atau 'story' (9:16). fmt: 'png' | 'jpg'
  NT.makeImage = function (mode, fmt) {
    var screen = document.querySelector('#phone-host .screen');
    if (!screen) return Promise.reject(new Error('Pratinjau iPhone belum tampil.'));
    if (!window.htmlToImage) return Promise.reject(new Error('Fitur unduh gambar belum termuat. Muat ulang halaman.'));
    var w = screen.offsetWidth, ratio = 1170 / w;
    return window.htmlToImage.toCanvas(screen, { pixelRatio: ratio, fontEmbedCSS: '', style: { borderRadius: '0', transform: 'none' }, filter: function (n) { return !(n.classList && n.classList.contains('homebar-hide')); } }).then(function (cv) {
      var out = cv;
      if (mode === 'story') {
        out = document.createElement('canvas'); out.width = 1080; out.height = 1920;
        var g = out.getContext('2d'), grad = g.createLinearGradient(0, 0, 1080, 1920);
        grad.addColorStop(0, '#fde8ef'); grad.addColorStop(1, '#f4a8bd'); g.fillStyle = grad; g.fillRect(0, 0, 1080, 1920);
        var h = 1920 * 0.9, k = h / cv.height, ww = cv.width * k, x = (1080 - ww) / 2, y = (1920 - h) / 2;
        g.save(); g.shadowColor = 'rgba(74,47,39,.35)'; g.shadowBlur = 50; g.shadowOffsetY = 20; roundRect(g, x, y, ww, h, 70); g.fillStyle = '#000'; g.fill(); g.restore();
        g.save(); roundRect(g, x, y, ww, h, 70); g.clip(); g.drawImage(cv, x, y, ww, h); g.restore();
      } else if (fmt === 'jpg') {
        out = document.createElement('canvas'); out.width = cv.width; out.height = cv.height;
        var g2 = out.getContext('2d'); g2.fillStyle = '#fff'; g2.fillRect(0, 0, out.width, out.height); g2.drawImage(cv, 0, 0);
      }
      return new Promise(function (res, rej) { out.toBlob(function (b) { b ? res(b) : rej(new Error('Gambar gagal dibuat.')); }, fmt === 'jpg' ? 'image/jpeg' : 'image/png', 0.92); });
    });
  };
  function download(blob, name) {
    var a = document.createElement('a'), url = URL.createObjectURL(blob);
    a.href = url; a.download = name; document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
  }

  NT.act('export-png', function () {
    var m = NT.openModal({
      title: 'Unduh sebagai gambar', size: 'sm',
      body: '<p class="help">Yang diunduh adalah layar iPhone yang sedang tampil, seperti screenshot. Pilih dulu layar yang kamu mau di pratinjau.</p>' +
        '<div class="field"><label class="lbl" for="ex_mode">Ukuran</label><select id="ex_mode"><option value="iphone">Layar iPhone (tanpa bingkai)</option><option value="story">Vertikal 9:16 (untuk story, dengan latar pink)</option></select></div>' +
        '<div class="field"><label class="lbl" for="ex_fmt">Format</label><select id="ex_fmt"><option value="png">PNG (tajam)</option><option value="jpg">JPG (ukuran kecil)</option></select></div>' +
        '<p class="form-error" role="alert" hidden></p>',
      footer: '<button type="button" class="btn ghost" data-cancel>Batal</button><button type="button" class="btn primary" data-go>' + icon('download', 16) + ' Unduh</button>'
    });
    var go = m.el.querySelector('[data-go]'), err = m.el.querySelector('.form-error');
    go.onclick = function () {
      var mode = m.el.querySelector('#ex_mode').value, fmt = m.el.querySelector('#ex_fmt').value;
      go.disabled = true; go.textContent = 'Membuat gambar…'; err.hidden = true;
      m.close();
      NT.makeImage(mode, fmt).then(function (b) { download(b, fileName(fmt)); NT.toast('Gambar diunduh.'); })
        .catch(function (e) { NT.toast(e.message || 'Gambar gagal dibuat. Coba lagi.', 'error'); });
    };
  });
})();
