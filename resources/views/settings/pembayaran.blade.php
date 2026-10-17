<h2>{{ __('Pembayaran dan Langganan') }}</h2><p class="text-muted">{{ __('Riwayat transaksi, paket berlangganan, dan status pembayaran.') }}</p>
@php $ew=config('lettersgo.ewallet'); $price=number_format(config('lettersgo.plus_price'),0,',','.'); @endphp
<div class="lg-card mb-3"><h3>Status langganan</h3>
@if($sub)<span class="lg-pill">Plus aktif</span><p class="mt-2 mb-1">Aktif sampai <b>{{ $sub->ends_at->format('d M Y') }}</b>.</p>
<p class="small text-muted">Pembayaran dilakukan manual tiap bulan. Untuk memperpanjang, kirim bukti pembayaran baru sebelum masa aktif berakhir.</p>
@if($sub->status==='active')<form method="POST" action="{{ route('plus.batal') }}" onsubmit="return confirm('Batalkan perpanjangan? Plus tetap aktif sampai masa berlaku habis.')">@csrf<button class="lg-o">Batalkan langganan</button></form>
@else<small class="text-muted">Perpanjangan dibatalkan. Plus tetap aktif sampai tanggal di atas.</small>@endif
@else<span class="lg-pill" style="background:#eee;color:#333">Free</span>@endif</div>
<div class="lg-grid mb-3"><div class="lg-card"><h3>Free</h3><p>Rp0 per bulan</p><ul class="small mb-0"><li>Baca semua artikel publik</li><li>Menulis dan menerbitkan artikel</li><li>Ikuti penulis, komentar, dan koleksi</li></ul></div>
<div class="lg-card lg-plus"><h3>Plus</h3><p>Rp{{ $price }} per bulan</p><ul class="small mb-0"><li>Baca artikel premium</li><li>70% pembayaran dibagi ke penulis berdasarkan pembaca</li><li>Mendukung penulis favoritmu</li></ul></div></div>
<div class="lg-card mb-3"><h3>Metode pembayaran</h3><p>Transfer lewat e-wallet ke rekening admin Lettersgo, lalu admin memverifikasi pembayarannya secara manual.</p>
<ol class="small"><li>Transfer <b>Rp{{ $price }}</b> lewat <b>{{ implode(', ',$ew['methods']) }}</b> ke nomor <b>{{ $ew['number'] }}</b>
<button type="button" class="btn btn-link btn-sm p-0" onclick="navigator.clipboard&&navigator.clipboard.writeText('{{ $ew['number'] }}');this.textContent='Tersalin'">Salin</button>@if($ew['name']) a.n. <b>{{ $ew['name'] }}</b>@endif.</li>
<li>Simpan tangkapan layar bukti transfer.</li><li>Isi formulir di bawah dan unggah buktinya.</li><li>Plus aktif setelah admin menyetujui.</li></ol>
@if($pending)<div class="alert alert-warning mb-0">Pembayaranmu sedang menunggu verifikasi admin.</div>
@else<form method="POST" action="{{ route('pembayaran.kirim') }}" enctype="multipart/form-data">@csrf
<label>Dompet digital yang dipakai<select class="lg-f" name="method">@foreach($ew['methods'] as $m)<option>{{ $m }}</option>@endforeach</select></label>
<label>Nama atau nomor akun pengirim<input class="lg-f" name="sender" required maxlength="80"></label>
<label>Bukti transfer (gambar, maks 3 MB)<input class="lg-f" type="file" name="proof" accept="image/*" required></label><button class="lg-k">Kirim bukti pembayaran</button></form>@endif</div>
<div class="lg-card"><h3>Riwayat transaksi</h3><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Nominal</th><th>Metode</th><th>Status</th><th>Bukti</th></tr></thead><tbody>
@forelse($payments as $p)<tr><td>{{ $p->created_at->format('d/m/Y') }}</td><td>Langganan Plus 1 bulan</td><td>Rp{{ number_format($p->amount,0,',','.') }}</td><td>{{ $p->method }}</td>
<td>{{ $p->label() }}@if($p->note)<br><small class="text-muted">{{ $p->note }}</small>@endif</td>
<td><a href="{{ route('pembayaran.bukti',$p) }}" target="_blank">Bukti</a>@if($p->status==='approved') · <a href="{{ route('pembayaran.kwitansi',$p) }}" target="_blank">Kwitansi</a>@endif</td></tr>
@empty<tr><td colspan="6">Belum ada transaksi.</td></tr>@endforelse</tbody></table></div></div>
