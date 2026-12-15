@extends('layouts.app')
@section('main')<h1>Moderasi</h1>
<h2 class="mt-3">{{ __('Laporan terbuka (') }}{{ $reports->count() }})</h2>
@forelse($reports as $r)@php $t=$r->reportable; $k=class_basename($r->reportable_type); @endphp
<div class="lg-card mb-2"><b>{{ $k }}</b> {{ __('dilaporkan oleh') }} {{ $r->reporter->name }}: “{{ $r->reason }}”<br>
@if(!$t)<small>{{ __('Konten sudah dihapus.') }}</small>@elseif($k==='Article')<a href="{{ route('artikel',$t) }}">{{ $t->title }}</a>@elseif($k==='Comment')<em>{{ \Illuminate\Support\Str::limit($t->body,120) }}</em>@elseif($k==='User')<a href="{{ route('profil.show',$t) }}">&#64;{{ $t->username }}</a>@elseif($k==='Community')<a href="{{ route('komunitas.show',$t) }}">{{ $t->name }}</a>@else<em>{{ \Illuminate\Support\Str::limit($t->body??'',120) }}</em>@endif
<div class="lg-row mt-2">
@if($t&&$k==='Article')<form method="POST" action="{{ route('admin.artikel',$t) }}">@csrf<button class="lg-o">{{ $t->hidden_at?'Tampilkan':'Sembunyikan' }}</button></form>@endif
@if($t&&$k==='Comment')<form method="POST" action="{{ route('admin.komentar',$t) }}">@csrf<button class="lg-o">{{ $t->hidden_at?'Tampilkan':'Sembunyikan' }}</button></form>@endif
@if($t&&$k==='User'&&!$t->isAdmin())<form method="POST" action="{{ route('admin.akun',$t) }}">@csrf<button class="lg-o">{{ $t->isBlocked()?'Buka blokir':__('Blokir akun') }}</button></form>@endif
<form method="POST" action="{{ route('admin.laporan',$r) }}">@csrf<button class="lg-k">{{ __('Tandai selesai') }}</button></form></div></div>@empty<p>{{ __('Tidak ada laporan.') }}</p>@endforelse
<h2 class="mt-4">{{ __('Artikel terbaru') }}</h2>
@foreach($articles as $a)<div class="d-flex justify-content-between align-items-center border-bottom py-2"><span><a class="text-reset" href="{{ route('artikel',$a) }}">{{ $a->title }}</a> <small class="text-muted">{{ $a->user->name }} · {{ $a->status }}@if($a->hidden_at) {{ __('· disembunyikan') }} @endif</small></span>
<span class="lg-row"><form method="POST" action="{{ route('admin.pilihan',$a) }}">@csrf<button class="lg-o">{{ $a->featured?'Lepas pilihan':'Pilihan editor' }}</button></form>
<form method="POST" action="{{ route('admin.artikel',$a) }}">@csrf<button class="lg-o">{{ $a->hidden_at?'Tampilkan':'Sembunyikan' }}</button></form></span></div>@endforeach
<h2 class="mt-4">Akun</h2><form class="mb-2"><input class="lg-search" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama, username, email') }}"></form>
@foreach($users as $u)<div class="d-flex justify-content-between align-items-center border-bottom py-2"><span>{{ $u->name }} <small class="text-muted">&#64;{{ $u->username }} · {{ $u->email }}@if($u->isBlocked()) {{ __('· diblokir') }} @endif</small></span>
@unless($u->isAdmin())<form method="POST" action="{{ route('admin.akun',$u) }}">@csrf<button class="lg-o">{{ $u->isBlocked()?'Buka blokir':'Blokir' }}</button></form>@endunless</div>@endforeach
@endsection
@section('panel')<h3>{{ __('Penarikan menunggu (') }}{{ $payouts->count() }})</h3>
@forelse($payouts as $p)<div class="mb-3">Rp{{ number_format($p->amount,0,',','.') }}<br><small>{{ $p->bank_account }}</small>
<form method="POST" action="{{ route('admin.bayar',$p) }}" class="lg-row mt-1">@csrf<button class="lg-k" name="status" value="paid">{{ __('Tandai dibayar') }}</button><button class="lg-o" name="status" value="rejected">{{ __('Tolak') }}</button></form></div>@empty<p>{{ __('Tidak ada.') }}</p>@endforelse
<h3 class="mt-4">{{ __('Pembayaran Plus menunggu (') }}{{ $payments->count() }})</h3>
@forelse($payments as $p)<div class="mb-3 border-bottom pb-2"><b>{{ $p->user->name }}</b> · {{ $p->method }} · Rp{{ number_format($p->amount,0,',','.') }}<br><small>{{ __('Pengirim:') }} {{ $p->sender }} · {{ $p->created_at->format('d/m/Y H:i') }}</small><br>
<a href="{{ route('pembayaran.bukti',$p) }}" target="_blank">{{ __('Lihat bukti transfer') }}</a>
<form method="POST" action="{{ route('admin.pembayaran',$p) }}" class="mt-1">@csrf<input class="lg-f" name="note" placeholder="{{ __('Catatan penolakan (opsional)') }}"><div class="lg-row"><button class="lg-k" name="status" value="approved">{{ __('Setujui') }}</button><button class="lg-o" name="status" value="rejected">{{ __('Tolak') }}</button></div></form></div>@empty<p>{{ __('Tidak ada.') }}</p>@endforelse
<h3 class="mt-4">{{ __('Umpan balik dan dukungan') }}</h3>
@forelse($feedbacks as $f)<div class="mb-3 border-bottom pb-2"><b>#{{ $f->id }} {{ $f->title }}</b> <span class="badge text-bg-secondary">{{ $f->type }}</span><br><small>{{ $f->user?->name??__('Tanpa akun') }} · {{ $f->created_at->format('d/m/Y') }}</small><br>{{ \Illuminate\Support\Str::limit($f->message,200) }}
@if($f->attachment)<br><a href="{{ route('admin.lampiran',$f) }}" target="_blank">{{ __('Lampiran') }}</a>@endif
<form method="POST" action="{{ route('admin.umpan',$f) }}" class="lg-row mt-1">@csrf @foreach(['baru','ditinjau','selesai'] as $st)<button class="lg-o" name="status" value="{{ $st }}" @disabled($f->status===$st)>{{ $st }}</button>@endforeach</form></div>@empty<p>Belum ada.</p>@endforelse
@endsection
