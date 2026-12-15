@extends('layouts.app')
@section('bodyclass','lg-subscription-page')
@section('main')<h1>{{ __('Langganan dan penghasilan') }}</h1>
<div class="lg-grid my-3"><div class="lg-card"><h2>{{ __('Free') }}</h2><p>{{ __('Rp0 per bulan. Baca artikel publik, tulis, dan ikuti penulis.') }}</p><span class="lg-pill">{{ $sub?'Paket sebelumnya':__('Paket aktif') }}</span></div>
<div class="lg-card lg-plus"><h2>Plus</h2><p>Rp{{ number_format(config('lettersgo.plus_price'),0,',','.') }} {{ __('per bulan. Akses artikel premium dan dukung penulis.') }}</p>
@if($sub)<span class="lg-pill">{{ __('Aktif sampai') }} {{ $sub->ends_at->format('d/m/Y') }}</span><form method="POST" action="{{ route('plus.batal') }}" class="mt-2" onsubmit="return confirm(@json(__('Batalkan langganan sekarang? Akses Plus akan dihentikan saat ini dan pembayaran tidak dikembalikan.')))">@csrf<button class="lg-o">{{ __('Batalkan langganan') }}</button></form>
@else<a class="lg-k" href="{{ route('pengaturan','pembayaran') }}">Berlangganan Plus</a>@endif</div></div>
<div class="lg-card"><h3>{{ __('Pembagian uang langganan') }}</h3><div class="progress" style="height:14px"><div class="progress-bar bg-warning" style="width:{{ config('lettersgo.author_share')*100 }}%"></div></div>
<p class="mb-0"><span class="lg-share-percent">{{ config('lettersgo.author_share')*100 }}%</span>{{ __(' untuk penulis, dibagi menurut jumlah pembaca terdaftar tiap artikel.') }} <span class="lg-share-percent">{{ config('lettersgo.platform_share')*100 }}%</span>{{ __(' biaya platform.') }}</p></div>
<h3 class="mt-4">{{ __('Rincian pendapatan') }}</h3>
<div class="lg-earn"><div class="lg-earn-scroll"><table class="lg-earn-table"><thead><tr><th>{{ __('Bulan') }}</th><th>{{ __('Judul artikel') }}</th><th>{{ __('Total pembaca') }}</th><th>{{ __('Pendapatan') }}</th></tr></thead><tbody>
@forelse($rev['months'] as $m)
 @foreach($m['items'] as $it)<tr><td>{{ $m['label'] }}</td><td><a href="{{ route('artikel',$it['id']) }}">{{ $it['title'] }}</a></td><td>{{ $it['reads'] }}</td><td>Rp{{ number_format($it['amount'],0,',','.') }}</td></tr>@endforeach
 <tr class="lg-earn-total"><td colspan="3">{{ __('Jumlah') }} {{ $m['label'] }}</td><td>Rp{{ number_format($m['amount'],0,',','.') }}</td></tr>
@empty<tr class="lg-earn-empty"><td>–</td><td>{{ __('Belum ada pendapatan.') }}</td><td>–</td><td>–</td></tr>@endforelse</tbody></table></div></div>
@endsection
@section('panel')
<h3>{{ __('Saldo Anda') }}</h3><h1>Rp{{ number_format($rev['balance'],0,',','.') }}</h1><small>{{ __('Total pendapatan Rp') }}{{ number_format($rev['earned'],0,',','.') }}{{ __(', sudah ditarik Rp') }}{{ number_format($rev['paid'],0,',','.') }}</small>
<form method="POST" action="{{ route('tarik') }}" class="mt-3">@csrf
<label>{{ __('Jumlah penarikan') }}<select class="lg-f" name="jumlah" required @disabled($rev['balance'] < config('lettersgo.withdraw_step'))>
 <option value="">{{ __('Pilih nominal') }}</option>
 @foreach(\App\Support\Payouts::options() as $opt)<option value="{{ $opt }}" @selected((int)old('jumlah')===$opt) @disabled($opt > $rev['balance'])>Rp{{ number_format($opt,0,',','.') }}@if($opt > $rev['balance']) ({{ __('saldo belum cukup') }})@endif</option>@endforeach
</select></label>
<label>{{ __('Bank / e-wallet') }}<input class="lg-f" name="bank" value="{{ old('bank') }}" required placeholder="{{ __('mis. BCA, GoPay') }}"></label>
<label>{{ __('Nomor rekening') }}<input class="lg-f" name="rekening" value="{{ old('rekening') }}" required inputmode="numeric"></label><button class="lg-k" @disabled($rev['balance'] < config('lettersgo.withdraw_step'))>{{ __('Tarik saldo') }}</button></form>
<h3 class="mt-4">{{ __('Riwayat penarikan') }}</h3>
@if(config('lettersgo.payout_driver')!=='gateway')@endif
@forelse($payouts as $p)<p class="mb-1">Rp{{ number_format($p->amount,0,',','.') }} · {{ $p->label() }}<br><small class="text-muted">{{ $p->bank_account }} · {{ $p->created_at->format('d/m/Y H:i') }}@if($p->reference) · {{ $p->reference }}@endif @if($p->failure_reason) · {{ $p->failure_reason }}@endif</small></p>@empty<p>{{ __('Belum ada.') }}</p>@endforelse
@endsection
