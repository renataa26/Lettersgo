@extends('layouts.app')
@section('main')<h1>Langganan dan penghasilan</h1>
<div class="lg-grid my-3"><div class="lg-card"><h2>Free</h2><p>Rp0 per bulan. Baca artikel publik, tulis, dan ikuti penulis.</p><span class="lg-pill">{{ $sub?'Paket sebelumnya':'Paket aktif' }}</span></div>
<div class="lg-card lg-plus"><h2>Plus</h2><p>Rp{{ number_format(config('lettersgo.plus_price'),0,',','.') }} per bulan. Akses artikel premium dan dukung penulis.</p>
@if($sub)<span class="lg-pill">Aktif sampai {{ $sub->ends_at->format('d/m/Y') }}</span>@if($sub->status==='active')<form method="POST" action="{{ route('plus.batal') }}" class="mt-2">@csrf<button class="lg-o">Batalkan perpanjangan</button></form>@endif
@else<a class="lg-k" href="{{ route('pengaturan','pembayaran') }}">Berlangganan Plus</a>@endif</div></div>
<div class="lg-card"><h3>Pembagian uang langganan</h3><div class="progress" style="height:14px"><div class="progress-bar bg-warning" style="width:{{ config('lettersgo.author_share')*100 }}%"></div></div>
<p class="mb-0">{{ config('lettersgo.author_share')*100 }}% untuk penulis, dibagi menurut jumlah pembaca terdaftar tiap artikel. {{ config('lettersgo.platform_share')*100 }}% biaya platform.</p></div>
<h3 class="mt-4">Rincian bulanan</h3><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Bulan</th><th>Pelanggan</th><th>Dana penulis</th><th>Pembaca kamu</th><th>Total pembaca</th><th>Pendapatan</th></tr></thead><tbody>
@forelse($rev['months'] as $m)<tr><td>{{ $m['label'] }}</td><td>{{ $m['subs'] }}</td><td>Rp{{ number_format($m['pool'],0,',','.') }}</td><td>{{ $m['mine'] }}</td><td>{{ $m['total'] }}</td><td>Rp{{ number_format($m['amount'],0,',','.') }}</td></tr>@empty<tr><td colspan="6">Belum ada data.</td></tr>@endforelse</tbody></table></div>
@endsection
@section('panel')
<h3>Saldo penulis</h3><h1>Rp{{ number_format($rev['balance'],0,',','.') }}</h1><small>Total pendapatan Rp{{ number_format($rev['earned'],0,',','.') }}, sudah diajukan Rp{{ number_format($rev['paid'],0,',','.') }}</small>
<form method="POST" action="{{ route('tarik') }}" class="mt-3">@csrf
<label>Jumlah (min. Rp{{ number_format(config('lettersgo.min_withdraw'),0,',','.') }})<input class="lg-f" type="number" name="jumlah" value="{{ old('jumlah') }}" required></label>
<label>Bank / e-wallet<input class="lg-f" name="bank" value="{{ old('bank') }}" required placeholder="mis. BCA, GoPay"></label>
<label>Nomor rekening<input class="lg-f" name="rekening" value="{{ old('rekening') }}" required inputmode="numeric"></label><button class="lg-k">Tarik saldo</button></form>
<h3 class="mt-4">Riwayat penarikan</h3>@forelse($payouts as $p)<p class="mb-1">Rp{{ number_format($p->amount,0,',','.') }} · {{ $p->status }}<br><small class="text-muted">{{ $p->bank_account }} · {{ $p->created_at->format('d/m/Y') }}</small></p>@empty<p>Belum ada.</p>@endforelse
@endsection
