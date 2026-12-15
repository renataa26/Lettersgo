@extends('layouts.app')
@section('bodyclass','lg-activity-page')
@section('main')<h1>Aktivitas</h1>
<ul class="nav nav-pills my-3">@foreach(['Notifikasi',__('Disukai'),'Komentar','Disimpan',__('Mengikuti')] as $i=>$t)<li class="nav-item"><button class="nav-link {{ $i?'':'active' }}" data-bs-toggle="pill" data-bs-target="#a{{ $i }}">{{ $t }}</button></li>@endforeach</ul>
<div class="tab-content">
<div class="tab-pane show active" id="a0">@forelse($notifs as $n)<div class="lg-card mb-2 {{ $n->read_at?'':'border-warning' }}"><a class="text-reset text-decoration-none" href="{{ $n->url() }}">{{ $n->text() }}</a><br><small class="text-muted">{{ $n->created_at->diffForHumans() }}</small></div>@empty<p>{{ __('Belum ada notifikasi.') }}</p>@endforelse</div>
<div class="tab-pane" id="a1">
@if($likes->isEmpty()&&$likedComments->isEmpty()&&$likedPosts->isEmpty())<p>{{ __('Belum ada konten yang disukai.') }}</p>@else
@if($likes->isNotEmpty())<h2 class="h5 mb-2">{{ __('Artikel yang disukai') }}</h2>@foreach($likes as $a)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('artikel',$a) }}">{{ $a->title }}</a><br><small class="text-muted">{{ __('Disukai') }} {{ $a->pivot->created_at?->diffForHumans() }}</small></div>@endforeach @endif
@if($likedComments->isNotEmpty())<h2 class="h5 mt-3 mb-2">{{ __('Komentar yang disukai') }}</h2>@foreach($likedComments as $c)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('komentar.halaman',$c->article) }}#c{{ $c->id }}">{{ \Illuminate\Support\Str::limit(strip_tags($c->body),180) }}</a><br><small class="text-muted">{{ __('di') }} {{ $c->article->title }} · {{ __('Disukai') }} {{ \Carbon\Carbon::parse($c->liked_at)->diffForHumans() }}</small></div>@endforeach @endif
@if($likedPosts->isNotEmpty())<h2 class="h5 mt-3 mb-2">{{ __('Postingan komunitas yang disukai') }}</h2>@foreach($likedPosts as $p)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('komunitas.show',$p->community) }}#p{{ $p->id }}">{{ \Illuminate\Support\Str::limit(strip_tags($p->body),180) }}</a><br><small class="text-muted">{{ $p->community->name }} · {{ __('Disukai') }} {{ \Carbon\Carbon::parse($p->liked_at)->diffForHumans() }}</small></div>@endforeach @endif
@endif
</div>
<div class="tab-pane" id="a2">@forelse($comments as $c)<div class="lg-card mb-2">{{ $c->body }}<br><small class="text-muted">di <a href="{{ route('artikel',$c->article) }}">{{ $c->article->title }}</a> · {{ $c->created_at->diffForHumans() }}</small></div>@empty<p>{{ __('Belum ada komentar.') }}</p>@endforelse</div>
<div class="tab-pane" id="a3">@forelse($saves as $a)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('artikel',$a) }}">{{ $a->title }}</a></div>@empty<p>{{ __('Belum ada artikel tersimpan.') }}</p>@endforelse</div>
<div class="tab-pane" id="a4">@forelse($follows as $p)<div class="lg-card mb-2"><a class="text-reset" href="{{ route('profil.show',$p) }}">{{ $p->name }}</a> <small class="text-muted">{{ __('diikuti') }} {{ $p->pivot->created_at?->diffForHumans() }}</small></div>@empty<p>{{ __('Belum mengikuti siapa pun.') }}</p>@endforelse</div>
</div>@endsection
